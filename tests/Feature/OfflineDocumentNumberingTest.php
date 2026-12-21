<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SalesReturn;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use App\Services\DocumentNumberService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfflineDocumentNumberingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $distributorA;

    private User $distributorB;

    private Region $region;

    private Customer $customer;

    private Product $sarProduct;

    private Product $yerProduct;

    private SettlementCycle $cycleA;

    private SettlementCycle $cycleB;

    protected function setUp(): void
    {
        parent::setUp();

        Currency::query()->firstOrCreate(
            ['code' => 'YER'],
            ['name_ar' => 'ريال يمني', 'symbol' => 'ر.ي', 'is_base' => true, 'exchange_rate' => '1.0000', 'is_active' => true]
        );
        Currency::query()->firstOrCreate(
            ['code' => 'SAR'],
            ['name_ar' => 'ريال سعودي', 'symbol' => 'ر.س', 'is_base' => false, 'exchange_rate' => '530.0000', 'is_active' => true]
        );

        $this->region = Region::query()->create(['name' => 'المنطقة الوسطى', 'is_active' => true]);

        $this->admin = User::query()->create([
            'name' => 'مدير الاختبار',
            'phone' => '967770000001',
            'email' => 'admin-doc@jawas.local',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->distributorA = User::query()->create([
            'name' => 'الموزع أ',
            'phone' => '967770000010',
            'email' => 'dista-doc@jawas.local',
            'password' => Hash::make('secret123'),
            'role' => 'distributor',
            'region_id' => $this->region->id,
            'is_active' => true,
        ]);
        $this->distributorA->assignedRegions()->sync([$this->region->id]);

        $this->distributorB = User::query()->create([
            'name' => 'الموزع ب',
            'phone' => '967770000020',
            'email' => 'distb-doc@jawas.local',
            'password' => Hash::make('secret123'),
            'role' => 'distributor',
            'region_id' => $this->region->id,
            'is_active' => true,
        ]);
        $this->distributorB->assignedRegions()->sync([$this->region->id]);

        $this->cycleA = SettlementCycle::query()->create([
            'distributor_id' => $this->distributorA->id,
            'status' => 'open',
            'opened_at' => now('Asia/Aden'),
            'expected_cash' => '0.00',
            'received_cash' => '0.00',
            'cash_variance' => '0.00',
        ]);

        $this->cycleB = SettlementCycle::query()->create([
            'distributor_id' => $this->distributorB->id,
            'status' => 'open',
            'opened_at' => now('Asia/Aden'),
            'expected_cash' => '0.00',
            'received_cash' => '0.00',
            'cash_variance' => '0.00',
        ]);

        $category = Category::query()->create(['name' => 'مواد غذائية', 'sort_order' => 1, 'is_active' => true]);

        $this->sarProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'DOC-SAR-01',
            'name' => 'منتج سعودي اختبار',
            'small_unit_name' => 'باكت',
            'large_unit_name' => 'كرتون',
            'major_unit_name' => 'كرتون',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'small_unit_price' => '10.00',
            'carton_price' => '120.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        $this->yerProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'DOC-YER-01',
            'name' => 'منتج يمني اختبار',
            'small_unit_name' => 'باكت',
            'large_unit_name' => 'كرتون',
            'major_unit_name' => 'كرتون',
            'units_per_carton' => 10,
            'is_carton_only' => false,
            'small_unit_price' => '500.00',
            'carton_price' => '5000.00',
            'currency_code' => 'YER',
            'is_active' => true,
        ]);

        foreach ([$this->distributorA, $this->distributorB] as $dist) {
            VanStock::query()->create([
                'distributor_id' => $dist->id,
                'product_id' => $this->sarProduct->id,
                'quantity_base_units' => 120,
                'updated_at' => now('Asia/Aden'),
            ]);
            VanStock::query()->create([
                'distributor_id' => $dist->id,
                'product_id' => $this->yerProduct->id,
                'quantity_base_units' => 100,
                'updated_at' => now('Asia/Aden'),
            ]);
        }

        $this->customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة النور',
            'phone' => '967771234567',
            'region_id' => $this->region->id,
            'address' => 'الشارع العام',
            'current_balance' => '0.00',
            'credit_limit' => '0.00',
            'created_by' => $this->distributorA->id,
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);
        $this->customer->openCurrencyAccount('SAR', 0.0);
        $this->customer->openCurrencyAccount('YER', 0.0);
    }

    public function test_offline_invoice_payment_and_return_sync_preserve_exact_document_numbers(): void
    {
        $now = now('Asia/Aden');
        $ymd = $now->format('ymd');
        $codeA = DocumentNumberService::formatDistributorCode((int) $this->distributorA->id);

        $expectedInvNum = "INV-{$codeA}-{$ymd}-001";
        $expectedPayNum = "PAY-{$codeA}-{$ymd}-001";
        $expectedRetNum = "RET-{$codeA}-{$ymd}-001";

        $invUuid = (string) Str::uuid();
        $payUuid = (string) Str::uuid();
        $retUuid = (string) Str::uuid();

        $tokenA = $this->distributorA->createToken('test-a')->plainTextToken;

        $syncResp = $this->withToken($tokenA)->postJson('/api/v1/distributor/sync', [
            'batch_uuid' => (string) Str::uuid(),
            'include_bootstrap' => true,
            'invoices' => [
                [
                    'client_uuid' => $invUuid,
                    'customer_id' => $this->customer->id,
                    'invoice_number' => $expectedInvNum,
                    'items' => [
                        ['product_id' => $this->sarProduct->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                    ],
                    'paid_amount' => 0,
                    'currency_code' => 'SAR',
                    'device_created_at' => $now->toIso8601String(),
                ],
            ],
            'payments' => [
                [
                    'client_uuid' => $payUuid,
                    'customer_id' => $this->customer->id,
                    'receipt_number' => $expectedPayNum,
                    'account_currency_code' => 'SAR',
                    'paid_currency_code' => 'SAR',
                    'paid_amount' => 100,
                    'amount' => 100,
                    'device_created_at' => $now->toIso8601String(),
                ],
            ],
        ]);

        $syncResp->assertOk()
            ->assertJsonPath('data.results.invoices.0.status', 'synced')
            ->assertJsonPath('data.results.invoices.0.invoice_number', $expectedInvNum)
            ->assertJsonPath('data.results.invoices.0.offline_reference', null)
            ->assertJsonPath('data.results.payments.0.status', 'synced')
            ->assertJsonPath('data.results.payments.0.receipt_number', $expectedPayNum)
            ->assertJsonPath('data.results.payments.0.offline_reference', null)
            ->assertJsonPath('data.bootstrap.document_sequences.date', $ymd)
            ->assertJsonPath('data.bootstrap.document_sequences.distributor_code', $codeA)
            ->assertJsonPath('data.bootstrap.document_sequences.invoice_seq', 1)
            ->assertJsonPath('data.bootstrap.document_sequences.payment_seq', 1)
            ->assertJsonPath('data.bootstrap.document_sequences.return_seq', 0);

        $invoice = Invoice::query()->where('client_uuid', $invUuid)->firstOrFail();
        $invoiceItem = $invoice->items()->firstOrFail();

        $this->assertSame($expectedInvNum, $invoice->invoice_number);
        $this->assertSame($expectedPayNum, Payment::query()->where('client_uuid', $payUuid)->value('receipt_number'));

        // Sync an offline sales return linked to that exact invoice
        $retResp = $this->withToken($tokenA)->postJson('/api/v1/distributor/sync', [
            'batch_uuid' => (string) Str::uuid(),
            'include_bootstrap' => true,
            'returns' => [
                [
                    'client_uuid' => $retUuid,
                    'invoice_id' => $invoice->id,
                    'return_number' => $expectedRetNum,
                    'settlement_type' => 'credit',
                    'items' => [
                        ['invoice_item_id' => $invoiceItem->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                    ],
                    'device_created_at' => $now->toIso8601String(),
                ],
            ],
        ]);

        $retResp->assertOk()
            ->assertJsonPath('data.results.returns.0.status', 'synced')
            ->assertJsonPath('data.results.returns.0.return_number', $expectedRetNum)
            ->assertJsonPath('data.results.returns.0.offline_reference', null)
            ->assertJsonPath('data.bootstrap.document_sequences.return_seq', 1);

        $this->assertSame($expectedRetNum, SalesReturn::query()->where('client_uuid', $retUuid)->value('return_number'));

        // Re-sending the exact same client_uuid returns duplicate without renaming or incrementing
        $retryResp = $this->withToken($tokenA)->postJson('/api/v1/distributor/sync', [
            'batch_uuid' => (string) Str::uuid(),
            'invoices' => [
                [
                    'client_uuid' => $invUuid,
                    'customer_id' => $this->customer->id,
                    'invoice_number' => $expectedInvNum,
                    'items' => [
                        ['product_id' => $this->sarProduct->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                    ],
                    'paid_amount' => 0,
                    'currency_code' => 'SAR',
                    'device_created_at' => $now->toIso8601String(),
                ],
            ],
        ]);

        $retryResp->assertOk()
            ->assertJsonPath('data.results.invoices.0.status', 'duplicate')
            ->assertJsonPath('data.results.invoices.0.invoice_number', $expectedInvNum)
            ->assertJsonPath('data.results.invoices.0.offline_reference', null);
    }

    public function test_split_checkout_preserves_exact_invoice_numbers_per_currency(): void
    {
        $now = now('Asia/Aden');
        $ymd = $now->format('ymd');
        $codeA = DocumentNumberService::formatDistributorCode((int) $this->distributorA->id);

        $sarNum = "INV-{$codeA}-{$ymd}-001";
        $yerNum = "INV-{$codeA}-{$ymd}-002";

        $tokenA = $this->distributorA->createToken('test-split')->plainTextToken;

        $resp = $this->withToken($tokenA)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $this->customer->id,
            'invoice_numbers_by_currency' => [
                'SAR' => $sarNum,
                'YER' => $yerNum,
            ],
            'items' => [
                ['product_id' => $this->sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ['product_id' => $this->yerProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
            'device_created_at' => $now->toIso8601String(),
        ]);

        $resp->assertStatus(201)->assertJsonPath('data.is_split', true);

        $byCurrency = collect($resp->json('data.invoices'))->keyBy('currency_code');
        $this->assertSame($sarNum, $byCurrency['SAR']['invoice_number']);
        $this->assertSame($yerNum, $byCurrency['YER']['invoice_number']);
    }

    public function test_spoofed_other_distributor_prefix_and_malformed_numbers_are_ignored_and_regenerated(): void
    {
        $now = now('Asia/Aden');
        $ymd = $now->format('ymd');
        $codeA = DocumentNumberService::formatDistributorCode((int) $this->distributorA->id);
        $codeB = DocumentNumberService::formatDistributorCode((int) $this->distributorB->id);

        $spoofedForB = "INV-{$codeB}-{$ymd}-001";
        $spoofedPayForB = "PAY-{$codeB}-{$ymd}-001";

        $tokenA = $this->distributorA->createToken('test-spoof')->plainTextToken;
        $tokenB = $this->distributorB->createToken('test-b')->plainTextToken;

        // Distributor A attempts to spoof Distributor B's invoice prefix & injects garbage payment number
        $respInvA = $this->withToken($tokenA)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $this->customer->id,
            'invoice_number' => $spoofedForB,
            'items' => [
                ['product_id' => $this->sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
            'paid_amount' => 0,
            'currency_code' => 'SAR',
        ]);

        $respInvA->assertStatus(201)
            ->assertJsonPath('data.invoice_number', "INV-{$codeA}-{$ymd}-001")
            ->assertJsonPath('data.offline_reference', null);

        $respPayA = $this->withToken($tokenA)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $this->customer->id,
            'receipt_number' => $spoofedPayForB,
            'account_currency_code' => 'SAR',
            'paid_currency_code' => 'SAR',
            'paid_amount' => 50,
            'amount' => 50,
        ]);

        $respPayA->assertStatus(201)
            ->assertJsonPath('data.receipt_number', "PAY-{$codeA}-{$ymd}-001")
            ->assertJsonPath('data.offline_reference', null);

        // Malformed arbitrary string is also ignored cleanly
        $respMalformed = $this->withToken($tokenA)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $this->customer->id,
            'invoice_number' => 'HACKED-999',
            'items' => [
                ['product_id' => $this->sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
            'paid_amount' => 0,
            'currency_code' => 'SAR',
        ]);

        $respMalformed->assertStatus(201)
            ->assertJsonPath('data.invoice_number', "INV-{$codeA}-{$ymd}-002")
            ->assertJsonPath('data.offline_reference', null);

        // Distributor B's sequence 001 remains completely untouched and available
        Auth::forgetGuards();
        $respInvB = $this->withToken($tokenB)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $this->customer->id,
            'invoice_number' => $spoofedForB,
            'items' => [
                ['product_id' => $this->sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
            'paid_amount' => 0,
            'currency_code' => 'SAR',
        ]);

        $respInvB->assertStatus(201)
            ->assertJsonPath('data.invoice_number', $spoofedForB)
            ->assertJsonPath('data.offline_reference', null);
    }

    public function test_multi_device_collision_reassigns_next_free_number_and_preserves_searchable_offline_reference(): void
    {
        $now = now('Asia/Aden');
        $ymd = $now->format('ymd');
        $codeA = DocumentNumberService::formatDistributorCode((int) $this->distributorA->id);

        $collidingInv = "INV-{$codeA}-{$ymd}-001";
        $collidingPay = "PAY-{$codeA}-{$ymd}-001";
        $collidingRet = "RET-{$codeA}-{$ymd}-001";

        $tokenA = $this->distributorA->createToken('test-collide')->plainTextToken;

        // Device 1 syncs -001
        $dev1Inv = $this->withToken($tokenA)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $this->customer->id,
            'invoice_number' => $collidingInv,
            'items' => [
                ['product_id' => $this->sarProduct->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
            ],
            'paid_amount' => 0,
            'currency_code' => 'SAR',
        ])->assertStatus(201);

        $this->assertSame($collidingInv, $dev1Inv->json('data.invoice_number'));

        // Device 2 offline also printed -001 (different client_uuid) -> server assigns -002 and keeps offline_reference = -001
        $dev2Uuid = (string) Str::uuid();
        $dev2Sync = $this->withToken($tokenA)->postJson('/api/v1/distributor/sync', [
            'batch_uuid' => (string) Str::uuid(),
            'include_bootstrap' => false,
            'invoices' => [
                [
                    'client_uuid' => $dev2Uuid,
                    'customer_id' => $this->customer->id,
                    'invoice_number' => $collidingInv,
                    'items' => [
                        ['product_id' => $this->sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                    ],
                    'paid_amount' => 0,
                    'currency_code' => 'SAR',
                ],
            ],
        ]);

        $expectedAssignedInv = "INV-{$codeA}-{$ymd}-002";
        $dev2Sync->assertOk()
            ->assertJsonPath('data.results.invoices.0.status', 'synced')
            ->assertJsonPath('data.results.invoices.0.invoice_number', $expectedAssignedInv)
            ->assertJsonPath('data.results.invoices.0.offline_reference', $collidingInv);

        $dev2InvoiceId = (int) $dev2Sync->json('data.results.invoices.0.server_id');

        // Payment collision
        $this->withToken($tokenA)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $this->customer->id,
            'receipt_number' => $collidingPay,
            'account_currency_code' => 'SAR',
            'paid_currency_code' => 'SAR',
            'paid_amount' => 20,
            'amount' => 20,
        ])->assertStatus(201)->assertJsonPath('data.receipt_number', $collidingPay);

        $pay2 = $this->withToken($tokenA)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $this->customer->id,
            'receipt_number' => $collidingPay,
            'account_currency_code' => 'SAR',
            'paid_currency_code' => 'SAR',
            'paid_amount' => 30,
            'amount' => 30,
        ])->assertStatus(201);

        $pay2->assertJsonPath('data.receipt_number', "PAY-{$codeA}-{$ymd}-002")
            ->assertJsonPath('data.offline_reference', $collidingPay);

        // Return collision
        $inv1ItemId = (int) $dev1Inv->json('data.items.0.id');
        $this->withToken($tokenA)->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => (int) $dev1Inv->json('data.id'),
            'return_number' => $collidingRet,
            'settlement_type' => 'credit',
            'items' => [['invoice_item_id' => $inv1ItemId, 'cartons_qty' => 1, 'small_units_qty' => 0]],
        ])->assertStatus(201)->assertJsonPath('data.return_number', $collidingRet);

        $ret2 = $this->withToken($tokenA)->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => (int) $dev1Inv->json('data.id'),
            'return_number' => $collidingRet,
            'settlement_type' => 'credit',
            'items' => [['invoice_item_id' => $inv1ItemId, 'cartons_qty' => 1, 'small_units_qty' => 0]],
        ])->assertStatus(201);

        $ret2->assertJsonPath('data.return_number', "RET-{$codeA}-{$ymd}-002")
            ->assertJsonPath('data.offline_reference', $collidingRet);

        // Searching returnable-invoices by the original printed offline reference matches BOTH -001 and renamed -002
        $searchReturnable = $this->withToken($tokenA)
            ->getJson("/api/v1/distributor/customers/{$this->customer->id}/returnable-invoices?q=".urlencode($collidingInv));
        $searchReturnable->assertOk();
        $foundIds = collect($searchReturnable->json('data'))->pluck('id')->all();
        $this->assertContains((int) $dev1Inv->json('data.id'), $foundIds);
        $this->assertContains($dev2InvoiceId, $foundIds);

        // Searching Admin invoices archive by offline_reference finds BOTH -001 and renamed -002
        Auth::forgetGuards();
        $adminToken = $this->admin->createToken('test-admin')->plainTextToken;
        $adminSearch = $this->withToken($adminToken)
            ->getJson('/api/v1/admin/invoices?search='.urlencode($collidingInv));
        $adminSearch->assertOk();
        $adminIds = collect($adminSearch->json('data.items'))->pluck('id')->all();
        $this->assertContains((int) $dev1Inv->json('data.id'), $adminIds);
        $this->assertContains($dev2InvoiceId, $adminIds);
    }

    public function test_bootstrap_document_sequences_are_accurate_and_keep_query_count_budget(): void
    {
        $now = now('Asia/Aden');
        $ymd = $now->format('ymd');
        $codeA = DocumentNumberService::formatDistributorCode((int) $this->distributorA->id);
        $tokenA = $this->distributorA->createToken('test-boot')->plainTextToken;

        // Seed invoice #004, payment #007, return #002 + a legacy invoice (must not pollute D-scoped seq)
        Invoice::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'invoice_number' => 'INV-'.$now->format('Ymd').'-0099',
            'distributor_id' => $this->distributorA->id,
            'customer_id' => $this->customer->id,
            'settlement_cycle_id' => $this->cycleA->id,
            'payment_type' => 'credit',
            'currency_code' => 'SAR',
            'exchange_rate' => '530.0000',
            'subtotal_base' => '100.00',
            'discount_total_base' => '0.00',
            'grand_total_original' => '100.00',
            'grand_total_base' => '53000.00',
            'paid_amount_original' => '0.00',
            'paid_amount_base' => '0.00',
            'remaining_credit_base' => '53000.00',
            'device_created_at' => $now,
        ]);

        $seededInv = Invoice::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'invoice_number' => "INV-{$codeA}-{$ymd}-004",
            'distributor_id' => $this->distributorA->id,
            'customer_id' => $this->customer->id,
            'settlement_cycle_id' => $this->cycleA->id,
            'payment_type' => 'credit',
            'currency_code' => 'SAR',
            'exchange_rate' => '530.0000',
            'subtotal_base' => '100.00',
            'discount_total_base' => '0.00',
            'grand_total_original' => '100.00',
            'grand_total_base' => '53000.00',
            'paid_amount_original' => '0.00',
            'paid_amount_base' => '0.00',
            'remaining_credit_base' => '53000.00',
            'device_created_at' => $now,
        ]);

        Payment::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'receipt_number' => "PAY-{$codeA}-{$ymd}-007",
            'distributor_id' => $this->distributorA->id,
            'customer_id' => $this->customer->id,
            'settlement_cycle_id' => $this->cycleA->id,
            'currency_code' => 'SAR',
            'paid_currency_code' => 'SAR',
            'paid_amount' => '50.00',
            'exchange_rate' => '530.0000',
            'amount_original' => '50.00',
            'amount_base' => '26500.00',
            'account_amount' => '50.00',
            'device_created_at' => $now,
        ]);

        SalesReturn::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'return_number' => "RET-{$codeA}-{$ymd}-002",
            'invoice_id' => $seededInv->id,
            'cycle_id' => $this->cycleA->id,
            'distributor_id' => $this->distributorA->id,
            'customer_id' => $this->customer->id,
            'settlement_type' => 'credit',
            'currency_code' => 'SAR',
            'total_amount' => '20.00',
            'total_amount_base' => '10600.00',
            'returned_at' => $now,
        ]);

        Model::preventLazyLoading(true);
        try {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $boot = $this->withToken($tokenA)->getJson('/api/v1/distributor/bootstrap');
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            Model::preventLazyLoading(false);
        }

        $boot->assertOk()
            ->assertJsonPath('data.document_sequences.date', $ymd)
            ->assertJsonPath('data.document_sequences.distributor_code', $codeA)
            ->assertJsonPath('data.document_sequences.invoice_seq', 4)
            ->assertJsonPath('data.document_sequences.payment_seq', 7)
            ->assertJsonPath('data.document_sequences.return_seq', 2);

        $this->assertLessThanOrEqual(13, count($queries), 'Bootstrap query count exceeded budget of 13 queries.');
    }

    public function test_yesterday_offline_document_number_is_accepted_on_today_sync(): void
    {
        $yesterday = now('Asia/Aden')->subDay();
        $codeA = DocumentNumberService::formatDistributorCode((int) $this->distributorA->id);
        $yesterdayInv = "INV-{$codeA}-".$yesterday->format('ymd').'-003';

        $tokenA = $this->distributorA->createToken('test-yest')->plainTextToken;

        $resp = $this->withToken($tokenA)->postJson('/api/v1/distributor/sync', [
            'batch_uuid' => (string) Str::uuid(),
            'include_bootstrap' => false,
            'invoices' => [
                [
                    'client_uuid' => (string) Str::uuid(),
                    'customer_id' => $this->customer->id,
                    'invoice_number' => $yesterdayInv,
                    'items' => [
                        ['product_id' => $this->sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                    ],
                    'paid_amount' => 0,
                    'currency_code' => 'SAR',
                    'device_created_at' => $yesterday->toIso8601String(),
                ],
            ],
        ]);

        $resp->assertOk()
            ->assertJsonPath('data.results.invoices.0.status', 'synced')
            ->assertJsonPath('data.results.invoices.0.invoice_number', $yesterdayInv)
            ->assertJsonPath('data.results.invoices.0.offline_reference', null);
    }

    public function test_pwa_versioned_precache_distributor_id_persistence_and_split_payload_contracts(): void
    {
        $swContents = (string) file_get_contents(public_path('sw.js'));
        $offlineJs = (string) file_get_contents(public_path('js/jawas-offline.js'));
        $apiJs = (string) file_get_contents(public_path('js/jawas-api.js'));
        $appJs = (string) file_get_contents(public_path('js/jawas-distributor-app.js'));
        $html = (string) $this->get('/app')->assertOk()->getContent();

        // 1. Versioned v36 precache matches layout script/style tags so stale jawas-offline.js can never be served
        $this->assertStringContainsString('jawas-distributor-pwa-v36', $swContents);
        foreach ([
            '/js/jawas-image.js?v=36',
            '/js/jawas-api.js?v=36',
            '/js/jawas-offline.js?v=36',
            '/js/jawas-statement-image.js?v=36',
            '/js/jawas-distributor-app.js?v=36',
            '/assets/css/distributor-overrides.css?v=36',
        ] as $asset) {
            $this->assertStringContainsString("'{$asset}'", $swContents);
            $this->assertStringContainsString(ltrim($asset, '/'), $html);
        }
        $this->assertStringContainsString("searchParams.has('v')", $swContents);

        // 2. jawas-offline.js resolves distributor ID offline and persists jawas_doc_seq_meta
        $this->assertStringContainsString('jawas_doc_seq_meta', $offlineJs);
        $this->assertStringContainsString('function resolveCurrentDistributorId(', $offlineJs);
        $this->assertStringContainsString('resolveCurrentDistributorId: resolveCurrentDistributorId', $offlineJs);
        $this->assertStringContainsString('parseDistributorIdFromCode(', $offlineJs);
        $this->assertStringContainsString('invoice_numbers_by_currency[recCurr]', $offlineJs);
        $this->assertStringContainsString('invoice_numbers_by_currency[invCurr]', $offlineJs);

        // 3. jawas-api.js persists distributor meta on login & bootstrap and clears it on clearAuth
        $this->assertStringContainsString('jawas_doc_seq_meta', $apiJs);
        $this->assertStringContainsString('persistDocSeqMetaFromPayload(payload)', $apiJs);
        $this->assertStringContainsString('persistDocSeqMetaFromPayload(res.data)', $apiJs);
        $this->assertStringContainsString('safeRemove(DOC_SEQ_META_KEY)', $apiJs);

        // 4. jawas-distributor-app.js always sets BOTH invoice_number and invoice_numbers_by_currency and reads both in statement/history
        $this->assertStringContainsString('invoice_number: primaryInvoiceNumber,', $appJs);
        $this->assertStringContainsString('invoice_numbers_by_currency: invoiceNumbersByCurrency,', $appJs);
        $this->assertStringContainsString('p.invoice_numbers_by_currency[invCurr]', $appJs);
        $this->assertStringContainsString('p.invoice_numbers_by_currency[recCurr]', $appJs);
        $this->assertStringContainsString('invPayload.invoice_numbers_by_currency[recCurr]', $appJs);
        $this->assertStringContainsString('resolveCurrentDistributorId(', $appJs);
    }
}
