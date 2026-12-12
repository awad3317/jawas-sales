<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClearanceDiscount;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DistributorStressAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    private function fakeBase64Png(string $name = 'paper-invoice.png'): string
    {
        $png = UploadedFile::fake()->image($name, 320, 480);

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($png->getRealPath()));
    }

    /**
     * Create a clean distributor with zero seeded stock/ledger shortcuts and a fresh open cycle (expected_cash = 0.00).
     *
     * @return array{distributor: User, token: string, cycle: SettlementCycle, region: Region}
     */
    private function createCleanDistributorContext(string $phone = '967770000099'): array
    {
        $region = Region::query()->firstOrFail();

        $distributor = User::factory()->create([
            'name' => 'موزع اختبار نظيف',
            'phone' => $phone,
            'role' => 'distributor',
            'region_id' => $region->id,
            'is_active' => true,
        ]);
        $distributor->assignedRegions()->sync([$region->id]);

        $cycle = SettlementCycle::query()->create([
            'distributor_id' => $distributor->id,
            'status' => 'open',
            'opened_at' => now()->subHour(),
            'expected_cash' => '0.00',
            'received_cash' => '0.00',
            'cash_variance' => '0.00',
        ]);

        $token = $distributor->createToken('clean-dist-'.$phone)->plainTextToken;

        return [
            'distributor' => $distributor,
            'token' => $token,
            'cycle' => $cycle,
            'region' => $region,
        ];
    }

    /**
     * Reusable accounting & inventory invariant verifier for clean distributor flows.
     *
     * @param  list<int>  $customerIds
     */
    private function assertGlobalAccountingInvariants(User $distributor, array $customerIds = []): void
    {
        // 1. No van_stocks row may ever hold negative base units
        $this->assertSame(
            0,
            VanStock::query()
                ->where('distributor_id', $distributor->id)
                ->where('quantity_base_units', '<', 0)
                ->count(),
            'VanStock cannot contain negative quantity_base_units.'
        );

        // 2. Every van_stocks row equals the exact sum of stock_movements.quantity_change for that product
        $stocks = VanStock::query()
            ->where('distributor_id', $distributor->id)
            ->get();

        foreach ($stocks as $stock) {
            $sumMovements = (int) StockMovement::query()
                ->where('distributor_id', $distributor->id)
                ->where('product_id', $stock->product_id)
                ->sum('quantity_change');

            $this->assertSame(
                $sumMovements,
                (int) $stock->quantity_base_units,
                "VanStock mismatch for product #{$stock->product_id}."
            );
        }

        // 3. Every touched customer has current_balance === ROUND(SUM(debit) - SUM(credit), 2) and matches latest balance_after
        $targetCustomerIds = $customerIds !== []
            ? $customerIds
            : Invoice::query()
                ->where('distributor_id', $distributor->id)
                ->pluck('customer_id')
                ->merge(
                    Payment::query()
                        ->where('distributor_id', $distributor->id)
                        ->pluck('customer_id')
                )
                ->unique()
                ->values()
                ->all();

        foreach ($targetCustomerIds as $customerId) {
            $customer = Customer::query()->findOrFail($customerId);

            foreach (['SAR' => 'current_balance', 'YER' => 'balance_yer'] as $acctCurrency => $balanceField) {
                $sumDebit = (float) CustomerLedgerEntry::query()
                    ->where('customer_id', $customerId)
                    ->where('account_currency_code', $acctCurrency)
                    ->sum('debit');
                $sumCredit = (float) CustomerLedgerEntry::query()
                    ->where('customer_id', $customerId)
                    ->where('account_currency_code', $acctCurrency)
                    ->sum('credit');

                $expectedBalance = number_format(round($sumDebit - $sumCredit, 2), 2, '.', '');
                $actualBalance = number_format(round((float) ($customer->{$balanceField} ?? 0), 2), 2, '.', '');
                $this->assertSame(
                    $expectedBalance,
                    $actualBalance,
                    "Customer #{$customerId} {$balanceField} ({$acctCurrency}) does not match ledger debit - credit."
                );

                $latestEntry = CustomerLedgerEntry::query()
                    ->where('customer_id', $customerId)
                    ->where('account_currency_code', $acctCurrency)
                    ->orderByDesc('id')
                    ->first();

                if ($latestEntry !== null) {
                    $this->assertSame(
                        $actualBalance,
                        $latestEntry->balance_after,
                        "Customer #{$customerId} latest {$acctCurrency} ledger balance_after diverges from {$balanceField}."
                    );
                }
            }
        }

        // 4. Every SettlementCycle expected_cash equals exact SUM(payments.amount_base) in that cycle
        $cycles = SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->get();

        foreach ($cycles as $cycle) {
            $sumPaymentsBase = (float) Payment::query()
                ->where('settlement_cycle_id', $cycle->id)
                ->sum('amount_base');

            $this->assertSame(
                number_format(round($sumPaymentsBase, 2), 2, '.', ''),
                $cycle->expected_cash,
                "SettlementCycle #{$cycle->id} expected_cash diverges from SUM(payments.amount_base)."
            );
        }
    }

    // =========================================================================
    // Group 1 — Inventory Boundaries & Carton-Splitting Math
    // =========================================================================

    public function test_group1_exact_last_base_unit_boundary_prevents_negative_stock(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $ctx = $this->createCleanDistributorContext('967770000101');
        $distributor = $ctx['distributor'];
        $token = $ctx['token'];
        $region = $ctx['region'];

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail(); // units_per_carton = 12, small_unit_price = 500.00
        $customer = Customer::factory()->create([
            'region_id' => $region->id,
            'created_by' => $distributor->id,
            'current_balance' => '0.00',
            'is_active' => true,
        ]);

        // Load van with exact 1 carton (12 base units) via Custody API so movements & stock match 100%
        $this->withToken($token)->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => 'BOUNDARY-1001',
            'paper_invoice_total' => 11,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png(),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
        ])->assertStatus(201);

        // 1. Sell 0 cartons + 5 small units -> remaining 7 base units (0 cartons + 7 small units)
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 0, 'small_units_qty' => 5],
            ],
            'paid_amount' => 5,
        ])->assertStatus(201)
            ->assertJsonPath('data.grand_total_base', '5.00')
            ->assertJsonPath('data.items.0.base_units_qty', 5);

        $bootstrap1 = $this->withToken($token)->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $ulkerBoot = collect($bootstrap1->json('data.van_stocks'))->firstWhere('product_id', $ulker->id);
        $this->assertSame(7, $ulkerBoot['quantity_base_units']);
        $this->assertSame(0, $ulkerBoot['cartons']);
        $this->assertSame(7, $ulkerBoot['packets']);

        // 2. Sell remaining 0 cartons + 7 small units -> succeeds (201), van_stocks = 0
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 0, 'small_units_qty' => 7],
            ],
            'paid_amount' => 7,
        ])->assertStatus(201)
            ->assertJsonPath('data.grand_total_base', '7.00');

        $this->assertSame(
            0,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );

        // 3. Attempt to sell 0 cartons + 1 small unit -> rejected 422 via ApiResponseClass, stock remains 0
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 0, 'small_units_qty' => 1],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors']);

        $this->assertGlobalAccountingInvariants($distributor, [$customer->id]);
    }

    public function test_group1_duplicate_product_id_splitting_bypass_is_rejected_with_422(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $ctx = $this->createCleanDistributorContext('967770000102');
        $distributor = $ctx['distributor'];
        $token = $ctx['token'];
        $region = $ctx['region'];

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $customer = Customer::factory()->create([
            'region_id' => $region->id,
            'created_by' => $distributor->id,
            'current_balance' => '0.00',
            'is_active' => true,
        ]);

        // Load exact 2 cartons (24 base units)
        $this->withToken($token)->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => 'SPLIT-1002',
            'paper_invoice_total' => 11600,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png(),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 2],
            ],
        ])->assertStatus(201);

        // Attempt bypass with two separate lines for same product_id (total 4 cartons)
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                ['product_id' => $ulker->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors']);

        // Van stock must remain untouched at 2 cartons (24 base units)
        $this->assertSame(
            24,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );

        $this->assertGlobalAccountingInvariants($distributor, [$customer->id]);
    }

    public function test_group1_custody_duplicate_paper_invoice_normalization_leaves_zero_orphan_files(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        // Delete seeded '4821' references cleanly so we can test "  4821  " -> "٤٨٢١" verbatim
        Custody::query()->where('paper_invoice_number', '4821')->first()?->items()->delete();
        Custody::query()->where('paper_invoice_number', '4821')->delete();

        $ctx1 = $this->createCleanDistributorContext('967770000103');
        $ctx2 = $this->createCleanDistributorContext('967770000104');
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();

        // 1. First custody with padded "  4821  " succeeds and stores normalized "4821"
        $first = $this->withToken($ctx1['token'])->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => '  4821  ',
            'paper_invoice_total' => 5800,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png('cust1.png'),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1],
            ],
        ]);
        $first->assertStatus(201)->assertJsonPath('data.paper_invoice_number', '4821');

        $storedFilesAfterFirst = Storage::disk('local')->allFiles('custodies');
        $this->assertCount(1, $storedFilesAfterFirst);

        // 2. Duplicate attempt by SAME distributor using Arabic-Indic numerals "٤٨٢١" -> 422, zero orphan files
        $this->withToken($ctx1['token'])->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => '٤٨٢١',
            'paper_invoice_total' => 5800,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png('dup1.png'),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.paper_invoice_number.0', 'رقم الفاتورة الورقية مسجّل مسبقاً في النظام.');

        // 3. Duplicate attempt by DIFFERENT distributor using spaced "  ٤٨٢١  " -> 422, zero orphan files
        Auth::forgetGuards();
        $this->withToken($ctx2['token'])->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => '  ٤٨٢١  ',
            'paper_invoice_total' => 5800,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png('dup2.png'),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors.paper_invoice_number.0', 'رقم الفاتورة الورقية مسجّل مسبقاً في النظام.');

        $this->assertSame($storedFilesAfterFirst, Storage::disk('local')->allFiles('custodies'));

        // 4. Also test "inv-4821" vs "INV-٤٨٢١"
        $this->withToken($ctx2['token'])->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => '  inv-4821 ',
            'paper_invoice_total' => 5800,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png('inv-first.png'),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1],
            ],
        ])->assertStatus(201)->assertJsonPath('data.paper_invoice_number', 'INV-4821');

        $this->withToken($ctx2['token'])->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => 'INV-٤٨٢١',
            'paper_invoice_total' => 5800,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png('inv-dup.png'),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('errors.paper_invoice_number.0', 'رقم الفاتورة الورقية مسجّل مسبقاً في النظام.');

        $this->assertCount(2, Storage::disk('local')->allFiles('custodies'));
    }

    // =========================================================================
    // Group 2 — Clearance Discounts Edge Cases
    // =========================================================================

    public function test_group2_mixed_unit_clearance_isolation_applies_strictly_to_cartons_and_quota(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $ctx = $this->createCleanDistributorContext('967770000105');
        $distributor = $ctx['distributor'];
        $token = $ctx['token'];
        $region = $ctx['region'];

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail(); // carton = 5800, small = 500, upc = 12
        $customer = Customer::factory()->create([
            'region_id' => $region->id,
            'created_by' => $distributor->id,
            'current_balance' => '0.00',
            'is_active' => true,
        ]);

        // Load 5 cartons (60 base units)
        $this->withToken($token)->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => 'CLR-2001',
            'paper_invoice_total' => 29000,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png(),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 5],
            ],
        ])->assertStatus(201);

        // Active distributor-specific clearance: 7.50 SAR / carton (3.50 savings per carton), max 36 units (3 cartons)
        $clearance = ClearanceDiscount::query()->create([
            'product_id' => $ulker->id,
            'distributor_id' => $distributor->id,
            'clearance_carton_price' => '7.50',
            'max_base_units' => 36,
            'used_base_units' => 0,
            'is_active' => true,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'created_by' => $admin->id,
        ]);

        // Sell 2 cartons + 3 small units with apply_clearance = true
        // Cartons: 2 * 7.50 = 15.00 (saved 2 * 3.50 = 7.00)
        // Smalls:  3 * 1.00 = 3.00  (standard small price, 0 savings)
        // Total = 18.00, Subtotal = 25.00, Discount = 7.00
        $res = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $ulker->id,
                    'cartons_qty' => 2,
                    'small_units_qty' => 3,
                    'apply_clearance' => true,
                ],
            ],
            'paid_amount' => 18,
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.subtotal_base', '25.00')
            ->assertJsonPath('data.discount_total_base', '7.00')
            ->assertJsonPath('data.grand_total_base', '18.00')
            ->assertJsonPath('data.items.0.carton_price_snapshot', '7.50')
            ->assertJsonPath('data.items.0.small_unit_price_snapshot', '1.00')
            ->assertJsonPath('data.items.0.discount_amount_base', '7.00')
            ->assertJsonPath('data.items.0.line_total_base', '18.00');

        // used_base_units must equal 2 * 12 = 24 ONLY (3 small units must NOT count toward quota)
        $this->assertSame(24, (int) $clearance->fresh()->used_base_units);

        $this->assertGlobalAccountingInvariants($distributor, [$customer->id]);
    }

    public function test_group2_clearance_guardrails_reject_small_only_expired_inactive_and_exhausted_quotas(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $ctx = $this->createCleanDistributorContext('967770000106');
        $distributor = $ctx['distributor'];
        $token = $ctx['token'];
        $region = $ctx['region'];

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $galaxy = Product::query()->where('sku', 'JWS-CHC-001')->firstOrFail();
        $customer = Customer::factory()->create([
            'region_id' => $region->id,
            'created_by' => $distributor->id,
            'current_balance' => '0.00',
            'is_active' => true,
        ]);

        // Load 5 cartons Galaxy
        $this->withToken($token)->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => 'CLR-GUARD-2002',
            'paper_invoice_total' => 30000,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png(),
            'items' => [
                ['product_id' => $galaxy->id, 'cartons_qty' => 5],
            ],
        ])->assertStatus(201);

        // Active clearance quota 1 carton (12 units)
        $clearance = ClearanceDiscount::query()->create([
            'product_id' => $galaxy->id,
            'distributor_id' => $distributor->id,
            'clearance_carton_price' => '4500.00',
            'max_base_units' => 12,
            'used_base_units' => 0,
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'created_by' => $admin->id,
        ]);

        // 1. Small units only (cartons_qty = 0, small_units_qty = 4) -> 422
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $galaxy->id, 'cartons_qty' => 0, 'small_units_qty' => 4, 'apply_clearance' => true],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 2. Requesting 2 cartons when quota has 1 carton left -> 422
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $galaxy->id, 'cartons_qty' => 2, 'small_units_qty' => 0, 'apply_clearance' => true],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 3. Expired clearance (ends_at in past) -> 422
        $clearance->update(['ends_at' => now()->subMinute()]);
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $galaxy->id, 'cartons_qty' => 1, 'small_units_qty' => 0, 'apply_clearance' => true],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 4. Inactive clearance -> 422
        $clearance->update(['ends_at' => now()->addDay(), 'is_active' => false]);
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $galaxy->id, 'cartons_qty' => 1, 'small_units_qty' => 0, 'apply_clearance' => true],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 5. Quota exhausted (used == max) -> 422
        $clearance->update(['is_active' => true, 'used_base_units' => 12]);
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $galaxy->id, 'cartons_qty' => 1, 'small_units_qty' => 0, 'apply_clearance' => true],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Verify zero stock was deducted throughout all 5 rejections
        $this->assertSame(
            60,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $galaxy->id)->value('quantity_base_units')
        );
    }

    // =========================================================================
    // Group 3 — Multi-Currency Precision, Overpayments & Ledger Math
    // =========================================================================

    public function test_group3_fractional_multi_currency_payments_reconcile_ledger_statement_and_cycle_cash(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $ctx = $this->createCleanDistributorContext('967770000107');
        $distributor = $ctx['distributor'];
        $token = $ctx['token'];
        $region = $ctx['region'];
        $cycle = $ctx['cycle'];

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail(); // carton = 5800, small = 500
        $rani = Product::query()->where('sku', 'JWS-JUC-001')->firstOrFail();  // carton = 4200, small = 400

        $customer = Customer::factory()->create([
            'region_id' => $region->id,
            'created_by' => $distributor->id,
            'current_balance' => '0.00',
            'is_active' => true,
        ]);

        // Load custody stock
        $this->withToken($token)->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => 'FRAC-3001',
            'paper_invoice_total' => 20000,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png(),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 3],
                ['product_id' => $rani->id, 'cartons_qty' => 3],
            ],
        ])->assertStatus(201);

        // Invoice 1 (credit, SAR): 1 carton + 3 small Ulker = 11.00 + 3.00 = 14.00 SAR
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1, 'small_units_qty' => 3],
            ],
            'paid_amount' => 0,
        ])->assertStatus(201);

        // Invoice 2 (credit, SAR): 1 carton + 4 small Rani = 8.00 + 3.00 = 11.00 SAR
        // Combined debit = 25.00 SAR
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $rani->id, 'cartons_qty' => 1, 'small_units_qty' => 4],
            ],
            'paid_amount' => 0,
        ])->assertStatus(201);

        // Pay fractional YER: 4,107.50 / 530.0000 = 7.75 SAR
        $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 4107.50,
            'currency_code' => 'YER',
        ])->assertStatus(201)
            ->assertJsonPath('data.amount_base', '7.75');

        // Pay fractional USD without invoice_id (general collection): 1.72 * 3.7500 = 6.45 SAR
        $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 1.72,
            'currency_code' => 'USD',
        ])->assertStatus(201)
            ->assertJsonPath('data.amount_base', '6.45');

        // Remaining balance = 25.00 - (7.75 + 6.45) = 10.80 SAR
        // Cycle expected_cash = 7.75 + 6.45 = 14.20 SAR
        $statement = $this->withToken($token)
            ->getJson("/api/v1/distributor/customers/{$customer->id}/statement")
            ->assertOk()
            ->assertJsonPath('data.customer.current_balance', '10.80')
            ->assertJsonPath('data.summary.total_debit', '25.00')
            ->assertJsonPath('data.summary.total_credit', '14.20')
            ->assertJsonPath('data.summary.current_balance', '10.80')
            ->assertJsonCount(4, 'data.entries');

        $entries = $statement->json('data.entries');
        $this->assertSame('10.80', $entries[count($entries) - 1]['running_balance']);
        $this->assertSame('14.20', $cycle->fresh()->expected_cash);

        $this->assertGlobalAccountingInvariants($distributor, [$customer->id]);
    }

    public function test_group3_overpayment_guards_and_unlinked_debt_collection(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $ctx = $this->createCleanDistributorContext('967770000108');
        $distributor = $ctx['distributor'];
        $token = $ctx['token'];
        $region = $ctx['region'];

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail(); // carton = 11.00 SAR
        $customer = Customer::factory()->create([
            'region_id' => $region->id,
            'created_by' => $distributor->id,
            'current_balance' => '0.00',
            'is_active' => true,
        ]);

        // Load 5 cartons Ulker
        $this->withToken($token)->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => 'OVERPAY-3002',
            'paper_invoice_total' => 55,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png(),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 5],
            ],
        ])->assertStatus(201);

        // 1. Overpayment on invoice creation in USD (3 USD = 11.25 SAR > 11.00 SAR grand_total) -> 422, zero writes
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1],
            ],
            'paid_amount' => 3,
            'currency_code' => 'USD',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Overpayment on invoice creation in SAR -> 422
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1],
            ],
            'paid_amount' => 11.01,
            'currency_code' => 'SAR',
        ])->assertStatus(422);

        $this->assertSame(
            60,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );
        $this->assertSame('0.00', $customer->fresh()->current_balance);

        // 2. Create 2 credit invoices of 1 carton each (11.00 + 11.00 = 22.00 total debt)
        $inv1 = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
            'paid_amount' => 0,
        ])->assertStatus(201);
        $inv1Id = $inv1->json('data.id');

        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
            'paid_amount' => 0,
        ])->assertStatus(201);

        // 3. Payment WITH invoice_id exceeding invoice 1 remaining_credit_base (11.00) -> 422
        $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'invoice_id' => $inv1Id,
            'amount' => 12,
            'currency_code' => 'SAR',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 4. General payment WITHOUT invoice_id paying 15.00 SAR across both open invoices -> 201, balance = 7.00
        $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 15,
            'currency_code' => 'SAR',
            'note' => 'دفعة عامة على الحساب',
        ])->assertStatus(201)
            ->assertJsonPath('data.invoice_id', null)
            ->assertJsonPath('data.amount_base', '15.00');

        $this->assertSame('7.00', $customer->fresh()->current_balance);
        $this->assertGlobalAccountingInvariants($distributor, [$customer->id]);
    }

    // =========================================================================
    // Group 4 — Cross-Distributor Isolation & Role Authorization (IDOR)
    // =========================================================================

    public function test_group4_cross_distributor_idor_isolation_blocks_access_prints_sync_and_invoice_payments(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $ctxA = $this->createCleanDistributorContext('967770000109');
        $ctxB = $this->createCleanDistributorContext('967770000110');

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $customer = Customer::query()->where('name', 'بقالة الأمل')->firstOrFail();

        // Distributor A loads stock, creates custody, partial invoice, and standalone payment
        $this->withToken($ctxA['token'])->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => 'IDOR-A-1',
            'paper_invoice_total' => 22,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $this->fakeBase64Png(),
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 2]],
        ])->assertStatus(201);

        $invARes = $this->withToken($ctxA['token'])->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
            'paid_amount' => 5,
        ])->assertStatus(201);
        $invAId = (int) $invARes->json('data.id');
        $invAUuid = (string) $invARes->json('data.client_uuid');

        $payARes = $this->withToken($ctxA['token'])->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 530,
            'currency_code' => 'YER',
        ])->assertStatus(201);
        $payAId = (int) $payARes->json('data.id');

        // Switch completely to Distributor B
        Auth::forgetGuards();

        // 1. GET /invoices/{A_invoice} -> 403
        $this->withToken($ctxB['token'])
            ->getJson("/api/v1/distributor/invoices/{$invAId}")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        // 2. POST /invoices/{A_invoice}/print -> 403, print_count remains 0, zero audit_logs
        $this->withToken($ctxB['token'])
            ->postJson("/api/v1/distributor/invoices/{$invAId}/print")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->assertSame(0, (int) Invoice::query()->findOrFail($invAId)->print_count);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'invoice_reprint', 'entity_id' => $invAId]);

        // 3. POST /payments/{A_payment}/print -> 403, print_count remains 0
        $this->withToken($ctxB['token'])
            ->postJson("/api/v1/distributor/payments/{$payAId}/print")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->assertSame(0, (int) Payment::query()->findOrFail($payAId)->print_count);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'payment_reprint', 'entity_id' => $payAId]);

        // 4. POST /payments targeting Distributor A's invoice_id -> rejected 422 (IDOR fix!)
        $this->withToken($ctxB['token'])
            ->postJson('/api/v1/distributor/payments', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'invoice_id' => $invAId,
                'amount' => 1000,
                'currency_code' => 'YER',
            ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 5. POST /sync with prints targeting Distributor A's invoice_client_uuid -> failed item, zero mutation
        $syncPrint = $this->withToken($ctxB['token'])->postJson('/api/v1/distributor/sync', [
            'include_bootstrap' => false,
            'prints' => [
                [
                    'entity_type' => 'invoice',
                    'client_uuid' => $invAUuid,
                    'prints_count' => 2,
                ],
            ],
        ]);
        $syncPrint->assertOk()
            ->assertJsonPath('data.summary.failed', 1)
            ->assertJsonPath('data.results.prints.0.status', 'failed');

        $this->assertSame(0, (int) Invoice::query()->findOrFail($invAId)->print_count);

        // 6. List endpoints return ZERO records belonging to Distributor A
        $this->withToken($ctxB['token'])->getJson('/api/v1/distributor/invoices')->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($ctxB['token'])->getJson('/api/v1/distributor/payments')->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($ctxB['token'])->getJson('/api/v1/distributor/custodies')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_group4_deactivated_distributor_and_non_distributor_roles_are_blocked_with_403(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ctx = $this->createCleanDistributorContext('967770000111');
        $distributor = $ctx['distributor'];
        $token = $ctx['token'];

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $customer = Customer::query()->where('name', 'بقالة الأمل')->firstOrFail();

        // Deactivate distributor while token remains active in DB
        $distributor->update(['is_active' => false]);

        $this->withToken($token)->getJson('/api/v1/distributor/bootstrap')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 1000,
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withToken($token)->postJson('/api/v1/distributor/sync', [
            'include_bootstrap' => false,
            'customers' => [],
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        // Admin & Accountant roles hitting /sync -> 403
        $region = $ctx['region'];
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $accountant = User::factory()->create([
            'role' => 'accountant',
            'region_id' => $region->id,
            'is_active' => true,
        ]);

        foreach ([$admin, $accountant] as $nonDist) {
            Auth::forgetGuards();
            $roleToken = $nonDist->createToken('role-check')->plainTextToken;
            $this->withToken($roleToken)
                ->postJson('/api/v1/distributor/sync', ['include_bootstrap' => false])
                ->assertStatus(403)
                ->assertJsonPath('success', false);
        }
    }

    // =========================================================================
    // Group 5 — Yemeni Phone Normalization & Search Edge Cases
    // =========================================================================

    public function test_group5_yemeni_phone_normalization_and_validation_edge_cases(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ctx = $this->createCleanDistributorContext('967770000112');
        $token = $ctx['token'];
        $region = $ctx['region'];

        $validVariants = [
            '771234567',
            '0771234567',
            '967771234567',
            '+967 77-123-4567',
            '00967771234567',
            '٧٧١٢٣٤٥٦٧',
            '۷۷۱۲۳۴۵۶۷',
            "\u{200E}+967 77–123–4567", // RTL/WhatsApp invisible LRM mark + en-dash
        ];

        foreach ($validVariants as $idx => $rawPhone) {
            $res = $this->withToken($token)->postJson('/api/v1/distributor/customers', [
                'client_uuid' => (string) Str::uuid(),
                'name' => 'بقالة صيغة الهاتف '.$idx,
                'phone' => $rawPhone,
                'region_id' => $region->id,
            ]);

            $res->assertStatus(201)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.phone', '967771234567')
                ->assertJsonPath('data.phone_local', '771234567');
        }

        // Nullable / empty phone variants succeed cleanly and store null
        foreach ([null, '', '   '] as $idx => $emptyPhone) {
            $res = $this->withToken($token)->postJson('/api/v1/distributor/customers', [
                'client_uuid' => (string) Str::uuid(),
                'name' => 'بقالة بدون رقم '.$idx,
                'phone' => $emptyPhone,
                'region_id' => $region->id,
            ]);

            $res->assertStatus(201)
                ->assertJsonPath('data.phone', null)
                ->assertJsonPath('data.phone_local', null);
        }

        // Invalid lengths (8 digits, 10 digits without leading zero) -> 422 via ApiResponseClass
        foreach (['77123456', '7712345678'] as $invalidPhone) {
            $this->withToken($token)->postJson('/api/v1/distributor/customers', [
                'client_uuid' => (string) Str::uuid(),
                'name' => 'بقالة طول خاطئ',
                'phone' => $invalidPhone,
                'region_id' => $region->id,
            ])->assertStatus(422)
                ->assertJsonPath('success', false)
                ->assertJsonStructure(['success', 'message', 'errors' => ['phone']]);
        }
    }

    // =========================================================================
    // Group 6 — High-Volume Offline Batch Sync Stress & Global Accounting Invariants
    // =========================================================================

    public function test_group6_high_volume_68_item_offline_batch_sync_idempotency_and_global_invariants(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $ctx = $this->createCleanDistributorContext('967770000113');
        $distributor = $ctx['distributor'];
        $token = $ctx['token'];
        $region = $ctx['region'];

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();   // carton = 5800, small = 500, upc = 12
        $rani = Product::query()->where('sku', 'JWS-JUC-001')->firstOrFail();    // carton = 4200, small = 400, upc = 12
        $galaxy = Product::query()->where('sku', 'JWS-CHC-001')->firstOrFail();  // carton = 6000, small = 550, upc = 12
        $tiffany = Product::query()->where('sku', 'JWS-BSC-002')->firstOrFail(); // carton = 4000, small = 350, upc = 12

        // 1. Build 15 offline customers
        $customersPayload = [];
        $customerUuids = [];
        for ($i = 0; $i < 15; $i++) {
            $cUuid = (string) Str::uuid();
            $customerUuids[] = $cUuid;
            $customersPayload[] = [
                'client_uuid' => $cUuid,
                'name' => 'عميل ضغط المزامنة '.($i + 1),
                'phone' => '77100'.str_pad((string) ($i + 10), 4, '0', STR_PAD_LEFT),
                'region_id' => $region->id,
                'address' => 'شارع رقم '.($i + 1),
                'device_created_at' => now()->subMinutes(120 - $i)->toIso8601String(),
            ];
        }

        // 2. Build 3 offline custodies loading ample mixed-unit stock for all 4 products
        $custodiesPayload = [
            [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'STRESS-C-01',
                'paper_invoice_total' => 295000, // 50*5800 + 10*500
                'paper_photo_base64' => $this->fakeBase64Png('sc1.png'),
                'device_created_at' => now()->subMinutes(100)->toIso8601String(),
                'items' => [
                    ['product_id' => $ulker->id, 'cartons_qty' => 50, 'small_units_qty' => 10],
                ],
            ],
            [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'STRESS-C-02',
                'paper_invoice_total' => 214000, // 50*4200 + 10*400
                'paper_photo_base64' => $this->fakeBase64Png('sc2.png'),
                'device_created_at' => now()->subMinutes(99)->toIso8601String(),
                'items' => [
                    ['product_id' => $rani->id, 'cartons_qty' => 50, 'small_units_qty' => 10],
                ],
            ],
            [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'STRESS-C-03',
                'paper_invoice_total' => 400000, // 40*6000 + 40*4000
                'paper_photo_base64' => $this->fakeBase64Png('sc3.png'),
                'device_created_at' => now()->subMinutes(98)->toIso8601String(),
                'items' => [
                    ['product_id' => $galaxy->id, 'cartons_qty' => 40, 'small_units_qty' => 0],
                    ['product_id' => $tiffany->id, 'cartons_qty' => 40, 'small_units_qty' => 0],
                ],
            ],
        ];

        // 3. Build 25 mixed-unit invoices (5 cash YER, 10 partial SAR, 10 credit YER) across the 15 offline customers
        $invoicesPayload = [];
        $invoiceUuids = [];
        for ($i = 0; $i < 25; $i++) {
            $invUuid = (string) Str::uuid();
            $invoiceUuids[] = $invUuid;
            $custUuid = $customerUuids[$i % 15];

            if ($i < 5) {
                // Cash YER: 1 carton Ulker (5800) + 2 small Rani (800) = 6,600.00
                $invoicesPayload[] = [
                    'client_uuid' => $invUuid,
                    'customer_client_uuid' => $custUuid,
                    'items' => [
                        ['product_id' => $ulker->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                        ['product_id' => $rani->id, 'cartons_qty' => 0, 'small_units_qty' => 2],
                    ],
                    'paid_amount' => 6600,
                    'currency_code' => 'YER',
                    'device_created_at' => now()->subMinutes(80 - $i)->toIso8601String(),
                ];
            } elseif ($i < 15) {
                // Partial SAR: 1 carton Galaxy (6000) + 2 small Ulker (1000) = 7,000.00; pay 5 SAR (2,650.00) -> remaining 4,350.00
                $invoicesPayload[] = [
                    'client_uuid' => $invUuid,
                    'customer_client_uuid' => $custUuid,
                    'items' => [
                        ['product_id' => $galaxy->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                        ['product_id' => $ulker->id, 'cartons_qty' => 0, 'small_units_qty' => 2],
                    ],
                    'paid_amount' => 5,
                    'currency_code' => 'SAR',
                    'device_created_at' => now()->subMinutes(80 - $i)->toIso8601String(),
                ];
            } else {
                // Full credit YER: 1 carton Tiffany (4000) + 1 small Rani (400) = 4,400.00; paid 0
                $invoicesPayload[] = [
                    'client_uuid' => $invUuid,
                    'customer_client_uuid' => $custUuid,
                    'items' => [
                        ['product_id' => $tiffany->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                        ['product_id' => $rani->id, 'cartons_qty' => 0, 'small_units_qty' => 1],
                    ],
                    'paid_amount' => 0,
                    'currency_code' => 'YER',
                    'device_created_at' => now()->subMinutes(80 - $i)->toIso8601String(),
                ];
            }
        }

        // 4. Build 15 multi-currency payments (YER, SAR, USD)
        $paymentsPayload = [];
        $paymentUuids = [];
        for ($i = 0; $i < 15; $i++) {
            $payUuid = (string) Str::uuid();
            $paymentUuids[] = $payUuid;

            if ($i < 5) {
                // Invoice-linked YER payment (2,000.00 <= 4,350.00 remaining on partial invoices 5..9)
                $invIdx = 5 + $i;
                $paymentsPayload[] = [
                    'client_uuid' => $payUuid,
                    'customer_client_uuid' => $customerUuids[$invIdx % 15],
                    'invoice_client_uuid' => $invoiceUuids[$invIdx],
                    'amount' => 2000,
                    'currency_code' => 'YER',
                    'device_created_at' => now()->subMinutes(40 - $i)->toIso8601String(),
                ];
            } elseif ($i < 10) {
                // Invoice-linked SAR payment (4 SAR = 2,120.00 <= 4,400.00 remaining on credit invoices 15..19)
                $invIdx = 15 + ($i - 5);
                $paymentsPayload[] = [
                    'client_uuid' => $payUuid,
                    'customer_client_uuid' => $customerUuids[$invIdx % 15],
                    'invoice_client_uuid' => $invoiceUuids[$invIdx],
                    'amount' => 4,
                    'currency_code' => 'SAR',
                    'device_created_at' => now()->subMinutes(40 - $i)->toIso8601String(),
                ];
            } else {
                // Standalone USD payment (1.5 USD = 3,000.00) on customers 10..14 (each has partial invoice 10..14 with 4,350 credit)
                $custIdx = $i; // 10..14
                $paymentsPayload[] = [
                    'client_uuid' => $payUuid,
                    'customer_client_uuid' => $customerUuids[$custIdx],
                    'amount' => 1.5,
                    'currency_code' => 'USD',
                    'note' => 'تحصيل دولار ميداني '.$i,
                    'device_created_at' => now()->subMinutes(40 - $i)->toIso8601String(),
                ];
            }
        }

        // 5. Build 10 print events (5 invoices + 5 payments; includes prints_count = 3 triggering red-flag reprint audits)
        $printsPayload = [];
        for ($i = 0; $i < 5; $i++) {
            $printsPayload[] = [
                'entity_type' => 'invoice',
                'client_uuid' => $invoiceUuids[$i],
                'prints_count' => $i < 2 ? 3 : 1,
            ];
            $printsPayload[] = [
                'entity_type' => 'payment',
                'client_uuid' => $paymentUuids[$i],
                'prints_count' => $i < 2 ? 3 : 1,
            ];
        }

        $batchUuid = (string) Str::uuid();
        $stressBatch = [
            'batch_uuid' => $batchUuid,
            'include_bootstrap' => true,
            'customers' => $customersPayload,
            'custodies' => $custodiesPayload,
            'invoices' => $invoicesPayload,
            'payments' => $paymentsPayload,
            'prints' => $printsPayload,
        ];

        // 1st Run -> 68 synced, 0 duplicate, 0 failed
        $firstResponse = $this->withToken($token)->postJson('/api/v1/distributor/sync', $stressBatch);

        $firstResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'تمت المزامنة بنجاح.')
            ->assertJsonPath('data.summary.total', 68)
            ->assertJsonPath('data.summary.synced', 68)
            ->assertJsonPath('data.summary.duplicate', 0)
            ->assertJsonPath('data.summary.failed', 0);

        $this->assertDatabaseHas('sync_batches', [
            'batch_uuid' => $batchUuid,
            'distributor_id' => $distributor->id,
            'items_count' => 68,
            'status' => 'completed',
        ]);

        // Verify red-flag reprint audit logs: 2 invoices * 2 reprints + 2 payments * 2 reprints = 8 reprint audits
        $this->assertSame(
            4,
            AuditLog::query()->where('user_id', $distributor->id)->where('action', 'invoice_reprint')->where('is_red_flag', true)->count()
        );
        $this->assertSame(
            4,
            AuditLog::query()->where('user_id', $distributor->id)->where('action', 'payment_reprint')->where('is_red_flag', true)->count()
        );

        // Snapshot global state & verify accounting invariants
        $customerIds = Customer::query()
            ->whereIn('client_uuid', $customerUuids)
            ->pluck('id')
            ->all();

        $this->assertGlobalAccountingInvariants($distributor, $customerIds);

        $expectedCashAfterFirst = $ctx['cycle']->fresh()->expected_cash;
        $stockSnapshot = VanStock::query()->where('distributor_id', $distributor->id)->pluck('quantity_base_units', 'product_id')->all();
        $balancesSnapshot = Customer::query()->whereIn('id', $customerIds)->pluck('current_balance', 'id')->all();
        $printsSumSnapshot = (int) Invoice::query()->where('distributor_id', $distributor->id)->sum('print_count')
            + (int) Payment::query()->where('distributor_id', $distributor->id)->sum('print_count');

        // 2nd Replay of exact same 68-item batch -> 0 synced, 68 duplicate, 0 failed, ZERO mutations
        $replayResponse = $this->withToken($token)->postJson('/api/v1/distributor/sync', $stressBatch);

        $replayResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.total', 68)
            ->assertJsonPath('data.summary.synced', 0)
            ->assertJsonPath('data.summary.duplicate', 68)
            ->assertJsonPath('data.summary.failed', 0);

        $this->assertSame($expectedCashAfterFirst, $ctx['cycle']->fresh()->expected_cash);
        $this->assertSame($stockSnapshot, VanStock::query()->where('distributor_id', $distributor->id)->pluck('quantity_base_units', 'product_id')->all());
        $this->assertSame($balancesSnapshot, Customer::query()->whereIn('id', $customerIds)->pluck('current_balance', 'id')->all());
        $this->assertSame(
            $printsSumSnapshot,
            (int) Invoice::query()->where('distributor_id', $distributor->id)->sum('print_count')
            + (int) Payment::query()->where('distributor_id', $distributor->id)->sum('print_count')
        );

        $this->assertGlobalAccountingInvariants($distributor, $customerIds);
    }
}
