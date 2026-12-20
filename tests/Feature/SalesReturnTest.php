<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\CycleCashBox;
use App\Models\Product;
use App\Models\SalesReturn;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SalesReturnTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{admin: User, distributor: User, otherDistributor: User, customer: Customer, category: Category, cycle: SettlementCycle}
     */
    private function seedActors(): array
    {
        $this->seed(DatabaseSeeder::class);

        /** @var User $admin */
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $distributors = User::query()->where('role', 'distributor')->orderBy('id')->get();
        /** @var User $distributor */
        $distributor = $distributors->firstOrFail();
        /** @var User $otherDistributor */
        $otherDistributor = $distributors->count() > 1 ? $distributors->get(1) : $distributor;

        /** @var SettlementCycle|null $cycle */
        $cycle = SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->first();

        if ($cycle === null) {
            $cycle = SettlementCycle::query()->create([
                'distributor_id' => $distributor->id,
                'opened_by' => $admin->id,
                'status' => 'open',
                'opened_at' => now('Asia/Aden'),
            ]);
        }

        /** @var Customer $customer */
        $customer = Customer::query()->forDistributorRoute($distributor)->firstOrFail();

        /** @var Category $category */
        $category = Category::query()->firstOrFail();

        return compact('admin', 'distributor', 'otherDistributor', 'customer', 'category', 'cycle');
    }

    private function actAs(User $user): void
    {
        Auth::forgetGuards();
        Sanctum::actingAs($user);
    }

    private function createProduct(Category $category, array $overrides = []): Product
    {
        return Product::query()->create(array_merge([
            'category_id' => $category->id,
            'sku' => 'RET-'.Str::upper(Str::random(6)),
            'name' => 'صنف اختبار مرتجع',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'باكت',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'carton_price' => '120.00',
            'small_unit_price' => '10.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ], $overrides));
    }

    public function test_full_credit_return_restocks_van_reduces_customer_debt_and_leaves_expected_cash_unchanged(): void
    {
        ['distributor' => $distributor, 'customer' => $customer, 'category' => $category, 'cycle' => $cycle] = $this->seedActors();

        $product = $this->createProduct($category, [
            'carton_price' => '120.00',
            'small_unit_price' => '10.00',
            'units_per_carton' => 12,
            'currency_code' => 'SAR',
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 60]
        );

        $sarAccount = $customer->accountFor('SAR') ?? $customer->openCurrencyAccount('SAR', 0.0);
        $initialDebt = (float) $sarAccount->current_balance;
        $initialExpectedCash = (float) $cycle->expected_cash;

        $this->actAs($distributor);

        // Issue a credit invoice for 2 cartons = 240.00 SAR (24 base units)
        $invoiceRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'SAR',
            'paid_amount' => 0,
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 2,
                    'small_units_qty' => 0,
                ],
            ],
        ])->assertCreated();

        $invoiceId = (int) $invoiceRes->json('data.id');
        $invoiceItemId = (int) $invoiceRes->json('data.items.0.id');

        $this->assertSame(36, (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $product->id)->value('quantity_base_units'));
        $this->assertEqualsWithDelta($initialDebt + 240.0, (float) $sarAccount->fresh()->current_balance, 0.01);

        // Full credit return
        $returnUuid = (string) Str::uuid();
        $returnRes = $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => $returnUuid,
            'invoice_id' => $invoiceId,
            'settlement_type' => 'credit',
            'notes' => 'إرجاع كامل بسبب انتهاء موسم',
            'items' => [
                [
                    'invoice_item_id' => $invoiceItemId,
                    'cartons_qty' => 2,
                    'small_units_qty' => 0,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.settlement_type', 'credit')
            ->assertJsonPath('data.currency_code', 'SAR')
            ->assertJsonPath('data.total_amount', '240.00')
            ->assertJsonPath('data.invoice_id', $invoiceId)
            ->assertJsonPath('data.cycle_id', $cycle->id);

        $returnId = (int) $returnRes->json('data.id');
        $returnNumber = (string) $returnRes->json('data.return_number');
        $this->assertStringStartsWith('RET-', $returnNumber);

        // Van stock restored to 60 base units + return_in stock movement created
        $this->assertSame(60, (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $product->id)->value('quantity_base_units'));
        $this->assertDatabaseHas('stock_movements', [
            'distributor_id' => $distributor->id,
            'product_id' => $product->id,
            'settlement_cycle_id' => $cycle->id,
            'movement_type' => 'return_in',
            'reference_type' => 'sales_return',
            'reference_id' => $returnId,
            'quantity_change' => 24,
            'balance_after' => 60,
        ]);

        // Customer SAR debt restored to initial; expected_cash unchanged
        $this->assertEqualsWithDelta($initialDebt, (float) $sarAccount->fresh()->current_balance, 0.01);
        $this->assertEqualsWithDelta($initialExpectedCash, (float) $cycle->fresh()->expected_cash, 0.01);

        // Ledger entry created with entry_type = 'return'
        $this->assertDatabaseHas('customer_ledger_entries', [
            'customer_id' => $customer->id,
            'customer_account_id' => $sarAccount->id,
            'entry_type' => 'return',
            'reference_id' => $returnId,
            'currency_code' => 'SAR',
            'debit' => '0.00',
            'credit' => '240.00',
        ]);

        // Customer statement filters & hydrates 'return' entry cleanly
        $stmtRes = $this->getJson("/api/v1/distributor/customers/{$customer->id}/statement?type=return&currency_code=SAR")
            ->assertOk();
        $stmtEntry = collect($stmtRes->json('data.entries'))->firstWhere('reference_id', $returnId);
        $this->assertNotNull($stmtEntry);
        $this->assertSame('return', $stmtEntry['entry_type']);
        $this->assertSame('مرتجع مبيعات', $stmtEntry['type_label']);
        $this->assertSame($returnNumber, $stmtEntry['reference_number']);
        $this->assertSame($returnNumber, $stmtEntry['sales_return']['return_number']);

        // Bootstrap includes sales_returns and open cycle returns_summary
        $bootRes = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $this->assertNotNull(collect($bootRes->json('data.sales_returns'))->firstWhere('id', $returnId));
        $this->assertEqualsWithDelta(240.0, (float) $bootRes->json('data.settlement_cycle.returns_summary.credit_returns_by_currency.SAR'), 0.01);
        $this->assertSame(1, (int) $bootRes->json('data.settlement_cycle.returns_summary.returns_count'));

        // GET /returns and GET /returns/{id}
        $this->getJson('/api/v1/distributor/returns')->assertOk()
            ->assertJsonFragment(['return_number' => $returnNumber]);
        $this->getJson("/api/v1/distributor/returns/{$returnId}")->assertOk()
            ->assertJsonPath('data.return_number', $returnNumber);
    }

    public function test_partial_cash_return_of_clearance_invoice_uses_locked_prices_ignores_tampering_and_reduces_cash_box(): void
    {
        ['admin' => $admin, 'distributor' => $distributor, 'customer' => $customer, 'category' => $category, 'cycle' => $cycle] = $this->seedActors();

        $product = $this->createProduct($category, [
            'carton_price' => '240.00',
            'small_unit_price' => '22.00',
            'units_per_carton' => 12,
            'currency_code' => 'SAR',
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 48]
        );

        // Admin grants clearance: 180 SAR/carton, 15 SAR/packet (max 30 base units = 2 cartons + 6 packets)
        $this->actAs($admin);
        $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $product->id,
            'clearance_price' => 180.00,
            'clearance_unit_price' => 15.00,
            'max_base_units' => 30,
            'reason' => 'تصفية قرب انتهاء',
        ])->assertCreated();

        $sarAccount = $customer->accountFor('SAR') ?? $customer->openCurrencyAccount('SAR', 0.0);
        $debtBefore = (float) $sarAccount->current_balance;

        $this->actAs($distributor);

        // Sell 2 cartons + 4 packets on clearance, paid in cash: (2 * 180) + (4 * 15) = 420.00 SAR
        $invoiceRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'SAR',
            'paid_amount' => 420.00,
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 2,
                    'small_units_qty' => 4,
                    'apply_clearance' => true,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.grand_total_original', '420.00');

        $invoiceId = (int) $invoiceRes->json('data.id');
        $invoiceItemId = (int) $invoiceRes->json('data.items.0.id');

        $cashBoxBefore = (float) CycleCashBox::query()
            ->where('settlement_cycle_id', $cycle->id)
            ->where('currency_code', 'SAR')
            ->value('expected_amount');
        $expectedCashBefore = (float) $cycle->fresh()->expected_cash;

        // Return 1 carton + 2 packets in CASH, trying to tamper with regular/inflated prices
        $returnRes = $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceId,
            'settlement_type' => 'cash',
            'items' => [
                [
                    'invoice_item_id' => $invoiceItemId,
                    'cartons_qty' => 1,
                    'small_units_qty' => 2,
                    'effective_carton_price' => 9999.00,
                    'effective_small_unit_price' => 999.00,
                    'line_total' => 99999.00,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.settlement_type', 'cash')
            ->assertJsonPath('data.total_amount', '210.00')
            ->assertJsonPath('data.items.0.effective_carton_price', '180.00')
            ->assertJsonPath('data.items.0.effective_small_unit_price', '15.00')
            ->assertJsonPath('data.items.0.line_total', '210.00');

        // Van stock: 48 - 28 + 14 = 34 base units
        $this->assertSame(34, (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $product->id)->value('quantity_base_units'));

        // Customer SAR debt untouched
        $this->assertEqualsWithDelta($debtBefore, (float) $sarAccount->fresh()->current_balance, 0.01);

        // Cash box reduced by 210 SAR; cycle expected_cash reduced by total_amount_base
        $cashBoxAfter = (float) CycleCashBox::query()
            ->where('settlement_cycle_id', $cycle->id)
            ->where('currency_code', 'SAR')
            ->value('expected_amount');
        $this->assertEqualsWithDelta($cashBoxBefore - 210.0, $cashBoxAfter, 0.01);

        $expectedCashDelta = (float) $returnRes->json('data.total_amount_base');
        $this->assertEqualsWithDelta($expectedCashBefore - $expectedCashDelta, (float) $cycle->fresh()->expected_cash, 0.01);

        // Remaining returnable = 14 base units (1 carton + 2 packets)
        $returnableRes = $this->getJson("/api/v1/distributor/customers/{$customer->id}/returnable-invoices")
            ->assertOk();
        $invRow = collect($returnableRes->json('data'))->firstWhere('id', $invoiceId);
        $this->assertNotNull($invRow);
        $this->assertTrue((bool) $invRow['has_returnable_items']);
        $this->assertSame(14, (int) $invRow['items'][0]['returned_base_units']);
        $this->assertSame(14, (int) $invRow['items'][0]['remaining_returnable_base_units']);
        $this->assertSame(1, (int) $invRow['items'][0]['remaining_cartons_part']);
        $this->assertSame(2, (int) $invRow['items'][0]['remaining_units_part']);
        $this->assertSame('180.00', $invRow['items'][0]['effective_carton_price']);
        $this->assertSame('15.00', $invRow['items'][0]['effective_small_unit_price']);
    }

    public function test_over_return_is_rejected_across_consecutive_partial_returns(): void
    {
        ['distributor' => $distributor, 'customer' => $customer, 'category' => $category] = $this->seedActors();

        $product = $this->createProduct($category, [
            'carton_price' => '100.00',
            'small_unit_price' => '10.00',
            'units_per_carton' => 10,
            'currency_code' => 'SAR',
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 30]
        );

        $this->actAs($distributor);

        $invoiceRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'SAR',
            'paid_amount' => 0,
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 1,
                    'small_units_qty' => 5,
                ],
            ],
        ])->assertCreated();

        $invoiceId = (int) $invoiceRes->json('data.id');
        $invoiceItemId = (int) $invoiceRes->json('data.items.0.id');

        // First partial return: 1 carton (10 base units; 5 remain)
        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceId,
            'settlement_type' => 'credit',
            'items' => [
                [
                    'invoice_item_id' => $invoiceItemId,
                    'cartons_qty' => 1,
                    'small_units_qty' => 0,
                ],
            ],
        ])->assertCreated();

        // Second attempt exceeds remaining 5 packets -> 422
        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceId,
            'settlement_type' => 'credit',
            'items' => [
                [
                    'invoice_item_id' => $invoiceItemId,
                    'cartons_qty' => 0,
                    'small_units_qty' => 6,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Exact remaining 5 packets -> succeeds
        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceId,
            'settlement_type' => 'credit',
            'items' => [
                [
                    'invoice_item_id' => $invoiceItemId,
                    'cartons_qty' => 0,
                    'small_units_qty' => 5,
                ],
            ],
        ])->assertCreated();

        // Any further return -> 422
        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceId,
            'settlement_type' => 'credit',
            'items' => [
                [
                    'invoice_item_id' => $invoiceItemId,
                    'cartons_qty' => 0,
                    'small_units_qty' => 1,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_returning_invoice_from_previous_closed_cycle_restocks_current_open_cycle(): void
    {
        ['admin' => $admin, 'distributor' => $distributor, 'customer' => $customer, 'category' => $category, 'cycle' => $cycle1] = $this->seedActors();

        $product = $this->createProduct($category, [
            'carton_price' => '150.00',
            'small_unit_price' => '15.00',
            'units_per_carton' => 10,
            'currency_code' => 'SAR',
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 10]
        );

        $this->actAs($distributor);
        $oldInvoiceRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'SAR',
            'paid_amount' => 150.00,
            'device_created_at' => now('Asia/Aden')->subDays(2)->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 1,
                    'small_units_qty' => 0,
                ],
            ],
        ])->assertCreated();

        $oldInvoiceId = (int) $oldInvoiceRes->json('data.id');
        $oldInvoiceItemId = (int) $oldInvoiceRes->json('data.items.0.id');

        // Admin closes cycle 1 and opens cycle 2
        $this->actAs($admin);
        $this->postJson("/api/v1/admin/cycles/{$cycle1->id}/close", [
            'delivered_cash_boxes' => [
                ['currency_code' => 'SAR', 'delivered_amount' => 150.00],
            ],
            'remaining_stock_action' => 'return_to_warehouse',
        ])->assertOk();

        $cycle2Res = $this->postJson('/api/v1/admin/cycles/open', [
            'distributor_id' => $distributor->id,
            'notes' => 'دورة جديدة',
        ])->assertCreated();
        $cycle2Id = (int) $cycle2Res->json('data.id');

        $this->assertSame(0, (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $product->id)->value('quantity_base_units'));

        // Distributor attempts cash return on closed cycle1's invoice while cycle2 has 0 SAR cash -> strictly rejected (422)
        $this->actAs($distributor);
        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $oldInvoiceId,
            'settlement_type' => 'cash',
            'items' => [
                [
                    'invoice_item_id' => $oldInvoiceItemId,
                    'cartons_qty' => 1,
                    'small_units_qty' => 0,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Once cycle 2 collects 150.00 SAR cash, the cash refund is allowed and consumes the box cleanly to 0.00 SAR
        $this->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 150.00,
            'currency_code' => 'SAR',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
        ])->assertCreated();

        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $oldInvoiceId,
            'settlement_type' => 'cash',
            'items' => [
                [
                    'invoice_item_id' => $oldInvoiceItemId,
                    'cartons_qty' => 1,
                    'small_units_qty' => 0,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.cycle_id', $cycle2Id)
            ->assertJsonPath('data.invoice_id', $oldInvoiceId)
            ->assertJsonPath('data.total_amount', '150.00');

        // Current van stock restored to 10 base units
        $this->assertSame(10, (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $product->id)->value('quantity_base_units'));

        // Cycle 2 cash box stands at exactly 0.00 SAR (never pushed negative)
        $box = CycleCashBox::query()->where('settlement_cycle_id', $cycle2Id)->where('currency_code', 'SAR')->first();
        $this->assertNotNull($box);
        $this->assertEqualsWithDelta(0.0, (float) $box->expected_amount, 0.01);

        // Bootstrap exposes 0.00 expected cash box cleanly
        $bootRes = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $this->assertEqualsWithDelta(0.0, (float) ($bootRes->json('data.settlement_cycle.expected_cash_by_currency.SAR') ?? 0.0), 0.01);
    }

    public function test_carton_only_product_rejects_small_units_return(): void
    {
        ['distributor' => $distributor, 'customer' => $customer, 'category' => $category] = $this->seedActors();

        $product = $this->createProduct($category, [
            'name' => 'زيت طبخ جملة',
            'is_carton_only' => true,
            'units_per_carton' => 1,
            'small_unit_name' => 'كرتون',
            'carton_price' => '95.00',
            'small_unit_price' => '95.00',
            'currency_code' => 'SAR',
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 10]
        );

        $this->actAs($distributor);
        $invoiceRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'SAR',
            'paid_amount' => 0,
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 3,
                    'small_units_qty' => 0,
                ],
            ],
        ])->assertCreated();

        $invoiceId = (int) $invoiceRes->json('data.id');
        $invoiceItemId = (int) $invoiceRes->json('data.items.0.id');

        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceId,
            'settlement_type' => 'credit',
            'items' => [
                [
                    'invoice_item_id' => $invoiceItemId,
                    'cartons_qty' => 0,
                    'small_units_qty' => 1,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['items.0.small_units_qty']]);
    }

    public function test_offline_sync_returns_batch_is_strictly_idempotent_on_duplicate_client_uuid(): void
    {
        ['distributor' => $distributor, 'customer' => $customer, 'category' => $category] = $this->seedActors();

        $product = $this->createProduct($category, [
            'carton_price' => '100.00',
            'small_unit_price' => '10.00',
            'units_per_carton' => 10,
            'currency_code' => 'YER',
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 20]
        );

        $yerAccount = $customer->accountFor('YER') ?? $customer->openCurrencyAccount('YER', 0.0);
        $initialYerDebt = (float) $yerAccount->current_balance;

        $this->actAs($distributor);
        $invoiceUuid = (string) Str::uuid();
        $invoiceRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => $invoiceUuid,
            'customer_id' => $customer->id,
            'currency_code' => 'YER',
            'paid_amount' => 0,
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 1,
                    'small_units_qty' => 2,
                ],
            ],
        ])->assertCreated();

        $invoiceItemId = (int) $invoiceRes->json('data.items.0.id');
        $returnUuid = (string) Str::uuid();

        $syncPayload = [
            'batch_uuid' => (string) Str::uuid(),
            'include_bootstrap' => false,
            'returns' => [
                [
                    'client_uuid' => $returnUuid,
                    'invoice_client_uuid' => $invoiceUuid,
                    'settlement_type' => 'credit',
                    'notes' => 'مرتجع أوفلاين',
                    'items' => [
                        [
                            'invoice_item_id' => $invoiceItemId,
                            'cartons_qty' => 1,
                            'small_units_qty' => 2,
                        ],
                    ],
                ],
            ],
        ];

        // First sync creates return
        $firstSync = $this->postJson('/api/v1/distributor/sync', $syncPayload)
            ->assertOk()
            ->assertJsonPath('data.summary.synced', 1)
            ->assertJsonPath('data.summary.duplicate', 0)
            ->assertJsonPath('data.summary.failed', 0)
            ->assertJsonPath('data.results.returns.0.status', 'synced')
            ->assertJsonPath('data.results.returns.0.currency_code', 'YER')
            ->assertJsonPath('data.results.returns.0.total_amount', '120.00');

        $serverId = (int) $firstSync->json('data.results.returns.0.server_id');

        // Re-sending same batch/client_uuid is marked duplicate and does NOT double restock or double credit
        $syncPayload['batch_uuid'] = (string) Str::uuid();
        $this->postJson('/api/v1/distributor/sync', $syncPayload)
            ->assertOk()
            ->assertJsonPath('data.summary.synced', 0)
            ->assertJsonPath('data.summary.duplicate', 1)
            ->assertJsonPath('data.summary.failed', 0)
            ->assertJsonPath('data.results.returns.0.status', 'duplicate')
            ->assertJsonPath('data.results.returns.0.server_id', $serverId);

        $this->assertSame(1, SalesReturn::query()->where('client_uuid', $returnUuid)->count());
        $this->assertSame(20, (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $product->id)->value('quantity_base_units'));
        $this->assertEqualsWithDelta($initialYerDebt, (float) $yerAccount->fresh()->current_balance, 0.01);
        $this->assertSame(1, StockMovement::query()->where('reference_type', 'sales_return')->where('reference_id', $serverId)->count());
        $this->assertSame(1, CustomerLedgerEntry::query()->where('entry_type', 'return')->where('reference_id', $serverId)->count());
    }

    public function test_admin_cycle_details_close_cycle_statement_profile_and_dashboard_reflect_per_currency_returns(): void
    {
        ['admin' => $admin, 'distributor' => $distributor, 'otherDistributor' => $otherDistributor, 'customer' => $customer, 'category' => $category, 'cycle' => $cycle] = $this->seedActors();

        $sarProduct = $this->createProduct($category, [
            'carton_price' => '100.00',
            'small_unit_price' => '10.00',
            'units_per_carton' => 10,
            'currency_code' => 'SAR',
        ]);
        $yerProduct = $this->createProduct($category, [
            'carton_price' => '5000.00',
            'small_unit_price' => '500.00',
            'units_per_carton' => 10,
            'currency_code' => 'YER',
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $sarProduct->id],
            ['quantity_base_units' => 20]
        );
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $yerProduct->id],
            ['quantity_base_units' => 20]
        );

        $this->actAs($distributor);

        // SAR cash invoice: 200 SAR paid cash
        $sarInv = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'SAR',
            'paid_amount' => 200.00,
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [['product_id' => $sarProduct->id, 'cartons_qty' => 2, 'small_units_qty' => 0]],
        ])->assertCreated();

        // YER credit invoice: 5000 YER credit
        $yerInv = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'YER',
            'paid_amount' => 0,
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [['product_id' => $yerProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
        ])->assertCreated();

        // Cash return: 100 SAR
        $cashRetRes = $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => (int) $sarInv->json('data.id'),
            'settlement_type' => 'cash',
            'items' => [['invoice_item_id' => (int) $sarInv->json('data.items.0.id'), 'cartons_qty' => 1, 'small_units_qty' => 0]],
        ])->assertCreated();
        $cashRetId = (int) $cashRetRes->json('data.id');

        // Credit return: 5000 YER
        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => (int) $yerInv->json('data.id'),
            'settlement_type' => 'credit',
            'items' => [['invoice_item_id' => (int) $yerInv->json('data.items.0.id'), 'cartons_qty' => 1, 'small_units_qty' => 0]],
        ])->assertCreated();

        // Distributor isolation: another distributor cannot inspect this return
        if ((int) $otherDistributor->id !== (int) $distributor->id) {
            $this->actAs($otherDistributor);
            $this->getJson("/api/v1/distributor/returns/{$cashRetId}")->assertStatus(403);
        }

        $this->actAs($admin);

        // 1. Admin cycle detail reflects both cash & credit returns per currency and deducts cash return from expected_cash
        $cycleDetail = $this->getJson("/api/v1/admin/cycles/{$cycle->id}")->assertOk();
        $this->assertSame(2, (int) $cycleDetail->json('data.returns_count'));
        $this->assertEqualsWithDelta(100.0, (float) $cycleDetail->json('data.cash_returns_by_currency.SAR'), 0.01);
        $this->assertEqualsWithDelta(5000.0, (float) $cycleDetail->json('data.credit_returns_by_currency.YER'), 0.01);
        $this->assertEqualsWithDelta(100.0, (float) $cycleDetail->json('data.total_returns_by_currency.SAR'), 0.01);
        $this->assertEqualsWithDelta(5000.0, (float) $cycleDetail->json('data.total_returns_by_currency.YER'), 0.01);
        $this->assertEqualsWithDelta(100.0, (float) $cycleDetail->json('data.expected_cash_by_currency.SAR'), 0.01);
        $this->assertCount(2, $cycleDetail->json('data.sales_returns'));

        // 2. Admin customer statement includes sales_returns, per-currency breakdowns, and type=return filter
        $stmtRes = $this->getJson("/api/v1/admin/customers/{$customer->id}/statement?type=return")->assertOk();
        $this->assertSame(2, (int) $stmtRes->json('data.summary.returns_count'));
        $this->assertEqualsWithDelta(100.0, (float) $stmtRes->json('data.summary.cash_returns_by_currency.SAR'), 0.01);
        $this->assertEqualsWithDelta(5000.0, (float) $stmtRes->json('data.summary.credit_returns_by_currency.YER'), 0.01);
        $this->assertCount(1, $stmtRes->json('data.ledger'));
        $this->assertSame('return', $stmtRes->json('data.ledger.0.entry_type'));
        $this->assertSame('مرتجع مبيعات', $stmtRes->json('data.ledger.0.type_label'));

        // 3. Admin distributor profile exposes recent_sales_returns and current-cycle return breakdown
        $profRes = $this->getJson("/api/v1/admin/distributors/{$distributor->id}/profile")->assertOk();
        $this->assertSame(2, (int) $profRes->json('data.stats.current_cycle.returns_count'));
        $this->assertEqualsWithDelta(100.0, (float) $profRes->json('data.cash_returns_by_currency.SAR'), 0.01);
        $this->assertEqualsWithDelta(5000.0, (float) $profRes->json('data.credit_returns_by_currency.YER'), 0.01);
        $this->assertCount(2, $profRes->json('data.recent_sales_returns'));

        // 4. Admin dashboard exposes returns & net_sales_by_currency
        $dashRes = $this->getJson('/api/v1/admin/dashboard')->assertOk();
        $this->assertEqualsWithDelta(100.0, (float) $dashRes->json('data.cash_returns_by_currency.SAR'), 0.01);
        $this->assertEqualsWithDelta(5000.0, (float) $dashRes->json('data.credit_returns_by_currency.YER'), 0.01);
        $this->assertEqualsWithDelta(
            (float) $dashRes->json('data.sales_by_currency.SAR') - 100.0,
            (float) $dashRes->json('data.net_sales_by_currency.SAR'),
            0.01
        );

        // 5. Closing cycle preserves cash-return-adjusted expected_cash (100 SAR expected, NOT 200 SAR)
        $closeRes = $this->postJson("/api/v1/admin/cycles/{$cycle->id}/close", [
            'delivered_cash_boxes' => [
                ['currency_code' => 'SAR', 'delivered_amount' => 100.00],
            ],
            'remaining_stock_action' => 'return_to_warehouse',
        ])->assertOk();

        $sarBox = collect($closeRes->json('data.cash_boxes'))->firstWhere('currency_code', 'SAR');
        $this->assertNotNull($sarBox);
        $this->assertEqualsWithDelta(100.0, (float) $sarBox['expected_amount'], 0.01);
        $this->assertEqualsWithDelta(100.0, (float) $sarBox['delivered_amount'], 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $sarBox['variance'], 0.01);
    }

    public function test_returnable_invoices_endpoint_supports_search_filters_and_pagination(): void
    {
        ['distributor' => $distributor, 'customer' => $customer, 'category' => $category] = $this->seedActors();

        // Ensure customer has active YER account alongside SAR
        $customer->accounts()->firstOrCreate(
            ['currency_code' => 'YER'],
            ['opening_balance' => '0.00', 'current_balance' => '0.00', 'is_active' => true]
        );

        $productBiscuit = $this->createProduct($category, [
            'name' => 'بسكويت سعودي خاص',
            'carton_price' => '100.00',
            'small_unit_price' => '10.00',
            'units_per_carton' => 10,
            'currency_code' => 'SAR',
        ]);

        $productJuice = $this->createProduct($category, [
            'name' => 'عصير مانجو فاخر',
            'carton_price' => '5000.00',
            'small_unit_price' => '500.00',
            'units_per_carton' => 10,
            'currency_code' => 'YER',
        ]);

        $productTea = $this->createProduct($category, [
            'name' => 'شاي عدني ممتاز',
            'carton_price' => '200.00',
            'small_unit_price' => '20.00',
            'units_per_carton' => 10,
            'currency_code' => 'SAR',
        ]);

        foreach ([$productBiscuit, $productJuice, $productTea] as $prod) {
            VanStock::query()->updateOrCreate(
                ['distributor_id' => $distributor->id, 'product_id' => $prod->id],
                ['quantity_base_units' => 30]
            );
        }

        $this->actAs($distributor);

        // Invoice 1: SAR, 2 days ago, returnable
        $inv1Res = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'SAR',
            'paid_amount' => 0,
            'device_created_at' => now('Asia/Aden')->subDays(2)->toIso8601String(),
            'items' => [
                ['product_id' => $productBiscuit->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
        ])->assertCreated();
        $inv1Id = (int) $inv1Res->json('data.id');
        $inv1Number = (string) $inv1Res->json('data.invoice_number');

        // Invoice 2: YER, 10 days ago, returnable
        $inv2Res = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'YER',
            'paid_amount' => 0,
            'device_created_at' => now('Asia/Aden')->subDays(10)->toIso8601String(),
            'items' => [
                ['product_id' => $productJuice->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
        ])->assertCreated();
        $inv2Id = (int) $inv2Res->json('data.id');

        // Invoice 3: SAR, 45 days ago, FULLY returned
        $inv3Res = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'SAR',
            'paid_amount' => 0,
            'device_created_at' => now('Asia/Aden')->subDays(45)->toIso8601String(),
            'items' => [
                ['product_id' => $productTea->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
        ])->assertCreated();
        $inv3Id = (int) $inv3Res->json('data.id');
        $inv3ItemId = (int) $inv3Res->json('data.items.0.id');

        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $inv3Id,
            'settlement_type' => 'credit',
            'items' => [
                ['invoice_item_id' => $inv3ItemId, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
        ])->assertCreated();

        $baseUrl = "/api/v1/distributor/customers/{$customer->id}/returnable-invoices";

        // 1. Default (backward-compatible) includes all 3 invoices with item product_name & remaining qty
        $allRes = $this->getJson($baseUrl)->assertOk();
        $allIds = collect($allRes->json('data'))->pluck('id')->all();
        $this->assertContains($inv1Id, $allIds);
        $this->assertContains($inv2Id, $allIds);
        $this->assertContains($inv3Id, $allIds);
        $firstItem = $allRes->json('data.0.items.0');
        $this->assertNotEmpty($firstItem['product_name'] ?? null);
        $this->assertArrayHasKey('remaining_returnable_base_units', $firstItem);

        // 2. Search by product name ("مانجو")
        $byProduct = $this->getJson($baseUrl.'?q='.urlencode('مانجو'))->assertOk();
        $this->assertSame([$inv2Id], collect($byProduct->json('data'))->pluck('id')->all());
        $this->assertSame('عصير مانجو فاخر', $byProduct->json('data.0.items.0.product_name'));

        // 3. Search by invoice number
        $byNumber = $this->getJson($baseUrl.'?q='.urlencode($inv1Number))->assertOk();
        $this->assertSame([$inv1Id], collect($byNumber->json('data'))->pluck('id')->all());

        // 4. Filter only_returnable=1 excludes fully returned invoice 3
        $onlyRet = $this->getJson($baseUrl.'?only_returnable=1')->assertOk();
        $onlyRetIds = collect($onlyRet->json('data'))->pluck('id')->all();
        $this->assertContains($inv1Id, $onlyRetIds);
        $this->assertContains($inv2Id, $onlyRetIds);
        $this->assertNotContains($inv3Id, $onlyRetIds);

        // 5. Filter by currency=YER
        $yerOnly = $this->getJson($baseUrl.'?currency=YER')->assertOk();
        $yerRows = collect($yerOnly->json('data'));
        $yerIds = $yerRows->pluck('id')->all();
        $this->assertContains($inv2Id, $yerIds);
        $this->assertNotContains($inv1Id, $yerIds);
        $this->assertNotContains($inv3Id, $yerIds);
        $this->assertTrue($yerRows->every(static fn (array $row): bool => ($row['currency_code'] ?? '') === 'YER'));

        // 6. Filter by days=7 and days=30
        $days7 = $this->getJson($baseUrl.'?days=7')->assertOk();
        $days7Ids = collect($days7->json('data'))->pluck('id')->all();
        $this->assertContains($inv1Id, $days7Ids);
        $this->assertNotContains($inv2Id, $days7Ids);
        $this->assertNotContains($inv3Id, $days7Ids);

        $days30 = $this->getJson($baseUrl.'?days=30')->assertOk();
        $days30Ids = collect($days30->json('data'))->pluck('id')->all();
        $this->assertContains($inv1Id, $days30Ids);
        $this->assertContains($inv2Id, $days30Ids);
        $this->assertNotContains($inv3Id, $days30Ids);

        // 7. Pagination metadata & has_more
        $page1 = $this->getJson($baseUrl.'?per_page=1&page=1')->assertOk();
        $totalCount = (int) $page1->json('meta.total');
        $this->assertGreaterThanOrEqual(3, $totalCount);
        $this->assertCount(1, $page1->json('data'));
        $this->assertSame(1, (int) $page1->json('meta.current_page'));
        $this->assertSame($totalCount, (int) $page1->json('meta.last_page'));
        $this->assertSame(1, (int) $page1->json('meta.per_page'));
        $this->assertTrue((bool) $page1->json('meta.has_more'));

        $lastPage = $this->getJson($baseUrl."?per_page=1&page={$totalCount}")->assertOk();
        $this->assertSame($totalCount, (int) $lastPage->json('meta.current_page'));
        $this->assertFalse((bool) $lastPage->json('meta.has_more'));
    }

    public function test_clearance_carton_only_products_return_full_carton_with_upc_1_and_upc_12(): void
    {
        $ctx = $this->seedActors();
        $distributor = $ctx['distributor'];
        $customer = $ctx['customer'];
        $category = $ctx['category'];

        // Product A: is_carton_only = true, units_per_carton = 1, clearance = 500 YER/carton
        $productUpc1 = $this->createProduct($category, [
            'name' => 'بسكويت اوريو كرتون مفرد',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '700.00',
            'small_unit_price' => '700.00',
            'currency_code' => 'YER',
        ]);
        // Product B: is_carton_only = true, units_per_carton = 12 (preserved pack size), clearance = 500 YER/carton
        $productUpc12 = $this->createProduct($category, [
            'name' => 'بسكويت اوريو شد 12',
            'units_per_carton' => 12,
            'is_carton_only' => true,
            'carton_price' => '700.00',
            'small_unit_price' => '60.00',
            'currency_code' => 'YER',
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $productUpc1->id],
            ['quantity_base_units' => 1]
        );
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $productUpc12->id],
            ['quantity_base_units' => 24]
        );

        // Assign active distributor clearances at 500 YER/carton
        $this->actAs($ctx['admin']);
        $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $productUpc1->id,
            'clearance_price' => 500,
            'max_cartons' => 1,
        ])->assertStatus(201);

        $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $productUpc12->id,
            'clearance_price' => 500,
            'max_cartons' => 2,
        ])->assertStatus(201);

        $this->actAs($distributor);
        $customer->openCurrencyAccount('YER', 0.0);

        $cases = [
            ['product' => $productUpc1, 'expectedUpc' => 1, 'expectedStockBefore' => 1],
            ['product' => $productUpc12, 'expectedUpc' => 12, 'expectedStockBefore' => 24],
        ];

        foreach ($cases as $case) {
            /** @var Product $prod */
            $prod = $case['product'];
            $expectedUpc = $case['expectedUpc'];

            // Sell 1 carton at clearance price (500 YER cash)
            $invRes = $this->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'YER',
                'paid_amount' => 500,
                'items' => [[
                    'product_id' => $prod->id,
                    'cartons_qty' => 1,
                    'small_units_qty' => 0,
                    'apply_clearance' => true,
                ]],
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])->assertStatus(201);

            $invoiceId = (int) $invRes->json('data.id');
            $invoiceNumber = (string) $invRes->json('data.invoice_number');
            $invoiceShow = $this->getJson("/api/v1/distributor/invoices/{$invoiceId}")->assertOk();
            $showItem = $invoiceShow->json('data.items.0');

            $this->assertSame($expectedUpc, (int) $showItem['units_per_carton']);
            $this->assertSame($expectedUpc, (int) $showItem['remaining_returnable_base_units']);
            $this->assertTrue((bool) $showItem['is_carton_only']);
            $this->assertSame('500.00', (string) $showItem['effective_carton_price']);

            // Confirm returnable-invoices matches InvoiceItemResource 100%
            $returnableRes = $this->getJson("/api/v1/distributor/customers/{$customer->id}/returnable-invoices?q=".urlencode($invoiceNumber))
                ->assertOk();
            $retItem = collect($returnableRes->json('data'))->firstWhere('id', $invoiceId)['items'][0];
            $this->assertSame($expectedUpc, (int) $retItem['units_per_carton']);
            $this->assertSame($expectedUpc, (int) $retItem['remaining_returnable_base_units']);
            $this->assertSame(1, (int) $retItem['remaining_cartons_part']);
            $this->assertSame(0, (int) $retItem['remaining_units_part']);

            // Submit cash sales return of 1 carton -> 201 with 500.00 YER refunded & full van stock restored
            $returnRes = $this->postJson('/api/v1/distributor/returns', [
                'client_uuid' => (string) Str::uuid(),
                'invoice_id' => $invoiceId,
                'settlement_type' => 'cash',
                'items' => [[
                    'invoice_item_id' => (int) $showItem['id'],
                    'cartons_qty' => 1,
                    'small_units_qty' => 0,
                ]],
            ])->assertStatus(201);

            $this->assertSame('500.00', (string) $returnRes->json('data.total_amount'));
            $this->assertSame('YER', (string) $returnRes->json('data.currency_code'));

            $restoredQty = (int) VanStock::query()
                ->where('distributor_id', $distributor->id)
                ->where('product_id', $prod->id)
                ->value('quantity_base_units');
            $this->assertSame($case['expectedStockBefore'], $restoredQty);

            // Second return attempt MUST cleanly fail with 422 (0 remaining)
            $this->postJson('/api/v1/distributor/returns', [
                'client_uuid' => (string) Str::uuid(),
                'invoice_id' => $invoiceId,
                'settlement_type' => 'cash',
                'items' => [[
                    'invoice_item_id' => (int) $showItem['id'],
                    'cartons_qty' => 1,
                    'small_units_qty' => 0,
                ]],
            ])->assertStatus(422)
                ->assertJsonPath('success', false);
        }

        // Verify statement endpoint returns per-account entries_count & last_entry_at
        $stmtRes = $this->getJson("/api/v1/distributor/customers/{$customer->id}/statement")
            ->assertOk();
        $yerAcc = collect($stmtRes->json('data.accounts'))->firstWhere('currency_code', 'YER');
        $this->assertNotNull($yerAcc);
        $this->assertGreaterThan(0, (int) $yerAcc['entries_count']);
        $this->assertNotEmpty($yerAcc['last_entry_at']);
    }

    public function test_cash_return_blocked_when_cycle_cash_insufficient_and_credit_return_creates_customer_favor_balance(): void
    {
        $ctx = $this->seedActors();
        $distributor = $ctx['distributor'];
        $customer = $ctx['customer'];
        $category = $ctx['category'];
        $cycle = $ctx['cycle'];

        $regionId = (int) $ctx['customer']->region_id;
        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة اختبار رصيد دائن',
            'phone' => '967770001234',
            'region_id' => $regionId,
            'created_by' => $distributor->id,
            'credit_limit' => '0.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);
        $yerAccount = $customer->openCurrencyAccount('YER', 0.0);

        $product = $this->createProduct($category, [
            'name' => 'صنف اختبار صندوق غير كاف',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '500.00',
            'small_unit_price' => '500.00',
            'currency_code' => 'YER',
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 10]
        );

        // Ensure cycle starts with 0 YER cash box
        CycleCashBox::query()->where('settlement_cycle_id', $cycle->id)->where('currency_code', 'YER')->delete();

        $this->actAs($distributor);
        $inv1 = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'YER',
            'paid_amount' => 0,
            'items' => [['product_id' => $product->id, 'cartons_qty' => 2, 'small_units_qty' => 0]],
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
        ])->assertCreated();
        $inv1Id = (int) $inv1->json('data.id');
        $inv1ItemId = (int) $inv1->json('data.items.0.id');

        // Reset customer & account balance cleanly to 0.00 so credit return creates a pure negative credit balance ("له")
        $customer->refresh()->update(['current_balance' => '0.00']);
        $yerAccount->refresh()->update(['current_balance' => '0.00', 'opening_balance' => '0.00']);

        // 1. Cash return with 0 YER box -> HTTP 422, zero cash box created
        $failZero = $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $inv1Id,
            'settlement_type' => 'cash',
            'items' => [['invoice_item_id' => $inv1ItemId, 'cartons_qty' => 1, 'small_units_qty' => 0]],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertStringContainsString('لا يوجد رصيد نقدي كافٍ في صندوقك لهذه العملة', (string) $failZero->json('message'));
        $this->assertNull(CycleCashBox::query()->where('settlement_cycle_id', $cycle->id)->where('currency_code', 'YER')->first());

        // 2. Seed partial cash box (400 YER < 500 YER) -> STILL rejected 422, box untouched
        $partialBox = CycleCashBox::query()->create([
            'settlement_cycle_id' => $cycle->id,
            'currency_code' => 'YER',
            'expected_amount' => '400.00',
            'delivered_amount' => '0.00',
        ]);
        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $inv1Id,
            'settlement_type' => 'cash',
            'items' => [['invoice_item_id' => $inv1ItemId, 'cartons_qty' => 1, 'small_units_qty' => 0]],
        ])->assertStatus(422);
        $this->assertEqualsWithDelta(400.0, (float) $partialBox->fresh()->expected_amount, 0.01);

        // 3. Retry same return as 'credit' -> 201 and creates -500.00 YER ("له 500") credit in customer's favor
        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $inv1Id,
            'settlement_type' => 'credit',
            'items' => [['invoice_item_id' => $inv1ItemId, 'cartons_qty' => 1, 'small_units_qty' => 0]],
        ])->assertCreated()
            ->assertJsonPath('data.settlement_type', 'credit')
            ->assertJsonPath('data.total_amount', '500.00');
        $this->assertEqualsWithDelta(-500.0, (float) $yerAccount->fresh()->current_balance, 0.01);
        $this->assertEqualsWithDelta(400.0, (float) $partialBox->fresh()->expected_amount, 0.01);

        // 4. Collect 600 YER so box has 1000 YER -> cash return of 500 YER succeeds -> expected_amount = 500 YER
        $this->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 600.00,
            'currency_code' => 'YER',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
        ])->assertCreated();
        $this->assertEqualsWithDelta(1000.0, (float) $partialBox->fresh()->expected_amount, 0.01);

        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $inv1Id,
            'settlement_type' => 'cash',
            'items' => [['invoice_item_id' => $inv1ItemId, 'cartons_qty' => 1, 'small_units_qty' => 0]],
        ])->assertCreated()
            ->assertJsonPath('data.settlement_type', 'cash')
            ->assertJsonPath('data.total_amount', '500.00');
        $this->assertEqualsWithDelta(500.0, (float) $partialBox->fresh()->expected_amount, 0.01);
    }

    public function test_admin_can_close_legacy_negative_cash_box_while_positive_box_rejects_negative_actual_cash(): void
    {
        $ctx = $this->seedActors();
        $admin = $ctx['admin'];
        $distributor = $ctx['distributor'];
        $customer = $ctx['customer'];
        $category = $ctx['category'];
        $cycle = $ctx['cycle'];

        // Use a clean fresh open cycle with zero seeded payments
        $ctx['cycle']->update(['status' => 'closed', 'closed_by' => $admin->id, 'closed_at' => now('Asia/Aden')]);
        $cycle = SettlementCycle::query()->create([
            'distributor_id' => $distributor->id,
            'opened_by' => $admin->id,
            'status' => 'open',
            'opened_at' => now('Asia/Aden'),
        ]);

        $sarProd = $this->createProduct($category, [
            'name' => 'صنف قديم سالب',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '10.00',
            'small_unit_price' => '10.00',
            'currency_code' => 'SAR',
        ]);
        $yerProd = $this->createProduct($category, [
            'name' => 'صنف يمني موجب',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '1000.00',
            'small_unit_price' => '1000.00',
            'currency_code' => 'YER',
        ]);
        VanStock::query()->updateOrCreate(['distributor_id' => $distributor->id, 'product_id' => $sarProd->id], ['quantity_base_units' => 1]);
        VanStock::query()->updateOrCreate(['distributor_id' => $distributor->id, 'product_id' => $yerProd->id], ['quantity_base_units' => 1]);

        $this->actAs($distributor);
        $sarInv = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'SAR',
            'paid_amount' => 0,
            'items' => [['product_id' => $sarProd->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
        ])->assertCreated();
        $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'currency_code' => 'YER',
            'paid_amount' => 1000,
            'items' => [['product_id' => $yerProd->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
        ])->assertCreated();

        // Simulate legacy cash return already persisted before the new guard (produces SAR expected_amount = -10.00)
        $legacyRet = SalesReturn::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'return_number' => 'RET-LEGACY-0001',
            'invoice_id' => (int) $sarInv->json('data.id'),
            'cycle_id' => $cycle->id,
            'distributor_id' => $distributor->id,
            'customer_id' => $customer->id,
            'settlement_type' => 'cash',
            'currency_code' => 'SAR',
            'total_amount' => '10.00',
            'total_amount_base' => '5300.00',
            'returned_at' => now('Asia/Aden'),
        ]);
        CycleCashBox::query()->updateOrCreate(
            ['settlement_cycle_id' => $cycle->id, 'currency_code' => 'SAR'],
            ['expected_amount' => '-10.00', 'delivered_amount' => '0.00']
        );
        $this->assertNotNull($legacyRet->id);

        $this->actAs($admin);

        // 1. Negative delivered amount on a POSITIVE box (YER +1000) MUST still be rejected with 422
        $this->postJson("/api/v1/admin/cycles/{$cycle->id}/close", [
            'delivered_cash_boxes' => [
                ['currency_code' => 'SAR', 'delivered_amount' => -10],
                ['currency_code' => 'YER', 'delivered_amount' => -50],
            ],
            'remaining_stock_action' => 'return_to_warehouse',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 2. Positive delivered amount on a NEGATIVE box (SAR -10) is rejected with 422
        $this->postJson("/api/v1/admin/cycles/{$cycle->id}/close", [
            'delivered_cash_boxes' => [
                ['currency_code' => 'SAR', 'delivered_amount' => 10],
                ['currency_code' => 'YER', 'delivered_amount' => 1000],
            ],
            'remaining_stock_action' => 'return_to_warehouse',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 3. Settling legacy negative box with SAR: -10 and exact YER expected closes cleanly with 0 variance on both boxes
        $expectedYerClose = (float) $this->getJson("/api/v1/admin/cycles/{$cycle->id}")
            ->assertOk()
            ->json('data.financial_summary.expected_cash_by_currency.YER');
        $closeRes = $this->postJson("/api/v1/admin/cycles/{$cycle->id}/close", [
            'delivered_cash_boxes' => [
                ['currency_code' => 'SAR', 'delivered_amount' => -10],
                ['currency_code' => 'YER', 'delivered_amount' => $expectedYerClose],
            ],
            'remaining_stock_action' => 'return_to_warehouse',
        ])->assertOk()
            ->assertJsonPath('data.cycle.status', 'closed');

        $boxes = collect($closeRes->json('data.cash_boxes'))->keyBy('currency_code');
        $this->assertEqualsWithDelta(0.0, (float) $boxes->get('SAR')['variance'], 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $boxes->get('YER')['variance'], 0.01);
    }
}
