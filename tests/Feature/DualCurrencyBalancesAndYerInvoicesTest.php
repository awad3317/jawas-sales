<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Support\CurrencyMath;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class DualCurrencyBalancesAndYerInvoicesTest extends TestCase
{
    use RefreshDatabase;

    private function asToken(string $token): self
    {
        Auth::forgetGuards();

        return $this->withToken($token);
    }

    private function tinyPngBase64(): string
    {
        return 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    }

    public function test_yer_credit_and_cash_invoices_are_accounted_in_balance_yer_with_zero_exchange_rate_drift(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        $adminToken = $admin->createToken('admin-dual')->plainTextToken;
        $distToken = $distributor->createToken('dist-dual')->plainTextToken;

        $regionId = (int) DB::table('distributor_region')
            ->where('distributor_id', $distributor->id)
            ->value('region_id');
        $region = Region::query()->findOrFail($regionId);
        $category = Category::query()->firstOrFail();

        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'region_id' => $region->id,
            'name' => 'بقالة الحساب المزدوج',
            'phone' => '967779001122',
            'address' => 'المكلا',
            'created_by' => $distributor->id,
            'current_balance' => '0.00',
            'balance_yer' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
            'synced_at' => now('Asia/Aden'),
        ]);

        $sarProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SAR-TEST-10',
            'name' => 'صنف سعودي 10 ر.س',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'باكت',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'carton_price' => '10.00',
            'small_unit_price' => '1.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'CUS-DUAL-001',
                'currency_code' => 'SAR',
                'paper_invoice_total' => 100.00,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo_base64' => $this->tinyPngBase64(),
                'items' => [
                    [
                        'product_id' => $sarProduct->id,
                        'cartons_qty' => 10,
                        'small_units_qty' => 0,
                    ],
                ],
            ])
            ->assertStatus(201);

        // Case A: Credit YER invoice from SAR-priced product at 530 => 10 * 530 = 5300 YER
        $resCreditYer = $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'YER',
                'invoice_currency_code' => 'YER',
                'payment_currency_code' => 'YER',
                'paid_amount' => 0,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.currency_code', 'YER')
            ->assertJsonPath('data.grand_total_base', '5300.00')
            ->assertJsonPath('data.remaining_credit_base', '5300.00');

        $customer->refresh();
        $this->assertSame('0.00', (string) $customer->current_balance);
        $this->assertSame('5300.00', (string) $customer->balance_yer);

        $yerLedgerEntry = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->where('account_currency_code', 'YER')
            ->firstOrFail();
        $this->assertSame('5300.00', (string) $yerLedgerEntry->debit);
        $this->assertSame('5300.00', (string) $yerLedgerEntry->balance_after);

        // Case B: Exchange rate moves 530 -> 600 => YER debt stays fixed at 5300.00 YER (zero drift)
        $this->asToken($adminToken)
            ->putJson('/api/v1/admin/currencies/YER', ['exchange_rate' => 600.00, 'is_active' => true])
            ->assertOk();

        $customer->refresh();
        $this->assertSame('5300.00', (string) $customer->balance_yer);
        $this->assertSame('0.00', (string) $customer->current_balance);

        // New partial YER invoice at 600 rate: 10 * 600 = 6000 YER, paid 2000 YER => remaining 4000 YER
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'YER',
                'payment_currency_code' => 'YER',
                'paid_amount' => 2000,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.currency_code', 'YER')
            ->assertJsonPath('data.grand_total_base', '6000.00')
            ->assertJsonPath('data.paid_amount_base', '2000.00')
            ->assertJsonPath('data.remaining_credit_base', '4000.00');

        $customer->refresh();
        $this->assertSame('9300.00', (string) $customer->balance_yer);
        $this->assertSame('0.00', (string) $customer->current_balance);

        // Case C: Backward compatibility — omitting currency_code (even with payment_currency_code='YER') keeps SAR invoice
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'payment_currency_code' => 'YER',
                'paid_amount' => 3000, // 3000 / 600 = 5.00 SAR paid, 5.00 SAR remaining on current_balance
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.currency_code', 'SAR')
            ->assertJsonPath('data.payment_currency_code', 'YER')
            ->assertJsonPath('data.remaining_credit_base', '5.00');

        $customer->refresh();
        $this->assertSame('5.00', (string) $customer->current_balance);
        $this->assertSame('9300.00', (string) $customer->balance_yer);
    }

    public function test_same_customer_maintains_independent_sar_and_yer_balances_and_dual_statements(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        $adminToken = $admin->createToken('admin-stmt')->plainTextToken;
        $distToken = $distributor->createToken('dist-stmt')->plainTextToken;

        $regionId = (int) DB::table('distributor_region')
            ->where('distributor_id', $distributor->id)
            ->value('region_id');
        $category = Category::query()->firstOrFail();

        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'region_id' => $regionId,
            'name' => 'بقالة الرصيدين المستقلين',
            'phone' => '967779003344',
            'address' => 'الشحر',
            'created_by' => $distributor->id,
            'current_balance' => '0.00',
            'balance_yer' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
            'synced_at' => now('Asia/Aden'),
        ]);

        $sarProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'DUAL-SAR-01',
            'name' => 'بسكويت سعودي',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'باكت',
            'units_per_carton' => 10,
            'is_carton_only' => false,
            'carton_price' => '25.00',
            'small_unit_price' => '3.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        $yerProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'DUAL-YER-01',
            'name' => 'عصير يمني',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'باكت',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'carton_price' => '5000.00',
            'small_unit_price' => '450.00',
            'currency_code' => 'YER',
            'is_active' => true,
        ]);

        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'CUS-INDEP-SAR',
                'currency_code' => 'SAR',
                'paper_invoice_total' => 250.00,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo_base64' => $this->tinyPngBase64(),
                'items' => [
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 10, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(201);

        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'CUS-INDEP-YER',
                'currency_code' => 'YER',
                'paper_invoice_total' => 50000.00,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo_base64' => $this->tinyPngBase64(),
                'items' => [
                    ['product_id' => $yerProduct->id, 'cartons_qty' => 10, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(201);

        // Credit SAR invoice (25.00 SAR)
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'SAR',
                'paid_amount' => 0,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201);

        // Credit YER invoice (5000.00 YER)
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'YER',
                'paid_amount' => 0,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [['product_id' => $yerProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201);

        // Distributor statements (default SAR, explicit YER, plus dual ledgers)
        $distStmtSar = $this->asToken($distToken)
            ->getJson("/api/v1/distributor/customers/{$customer->id}/statement")
            ->assertOk();
        $distStmtSar->assertJsonPath('data.customer.current_balance', '25.00');
        $distStmtSar->assertJsonPath('data.customer.balance_yer', '5000.00');
        $distStmtSar->assertJsonPath('data.ledgers.SAR.summary.current_balance', '25.00');
        $distStmtSar->assertJsonPath('data.ledgers.YER.summary.current_balance', '5000.00');

        $distStmtYer = $this->asToken($distToken)
            ->getJson("/api/v1/distributor/customers/{$customer->id}/statement?currency=YER")
            ->assertOk();
        $distStmtYer->assertJsonPath('data.summary.currency_code', 'YER');
        $distStmtYer->assertJsonPath('data.summary.current_balance', '5000.00');

        // Admin statement
        $adminStmt = $this->asToken($adminToken)
            ->getJson("/api/v1/admin/customers/{$customer->id}/statement?currency=YER")
            ->assertOk();
        $adminStmt->assertJsonPath('data.summary.currency_code', 'YER');
        $adminStmt->assertJsonPath('data.summary.current_balance', '5000.00');
        $adminStmt->assertJsonPath('data.customer.balance_sar', '25.00');
        $adminStmt->assertJsonPath('data.customer.balance_yer', '5000.00');
        $adminStmt->assertJsonPath('data.ledgers.SAR.summary.total_debit', '25.00');
        $adminStmt->assertJsonPath('data.ledgers.YER.summary.total_debit', '5000.00');

        // Verify Distributor Bootstrap returns dual balances & dual recent_ledger_entries
        $distBoot = $this->asToken($distToken)->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $bootCust = collect($distBoot->json('data.customers'))->firstWhere('id', $customer->id);
        $this->assertNotNull($bootCust);
        $this->assertSame('25.00', (string) $bootCust['current_balance']);
        $this->assertSame('5000.00', (string) $bootCust['balance_yer']);
        $entryCurrencies = collect($bootCust['recent_ledger_entries'] ?? [])->pluck('account_currency_code')->unique()->all();
        $this->assertContains('SAR', $entryCurrencies);
        $this->assertContains('YER', $entryCurrencies);

        // Verify accounting invariant: SUM(debit) - SUM(credit) == balance per account
        foreach (['SAR' => 25.00, 'YER' => 5000.00] as $acctCurr => $expectedBal) {
            $sums = CustomerLedgerEntry::query()
                ->where('customer_id', $customer->id)
                ->where('account_currency_code', $acctCurr)
                ->selectRaw('COALESCE(SUM(debit),0) as d, COALESCE(SUM(credit),0) as c')
                ->firstOrFail();
            $this->assertEqualsWithDelta($expectedBal, (float) $sums->d - (float) $sums->c, 0.01);
        }
    }

    public function test_target_account_debt_payments_and_invoice_currency_mismatch_guard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        $adminToken = $admin->createToken('admin-pay')->plainTextToken;
        $distToken = $distributor->createToken('dist-pay')->plainTextToken;

        $regionId = (int) DB::table('distributor_region')
            ->where('distributor_id', $distributor->id)
            ->value('region_id');
        $category = Category::query()->firstOrFail();
        $cycle = SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->firstOrFail();

        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'region_id' => $regionId,
            'name' => 'بقالة التسديد المستهدف',
            'phone' => '967779005566',
            'address' => 'فوه',
            'created_by' => $distributor->id,
            'current_balance' => '20.00',
            'balance_yer' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
            'synced_at' => now('Asia/Aden'),
        ]);

        $yerProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'PAY-YER-01',
            'name' => 'زيت يمني',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'حبة',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '5300.00',
            'small_unit_price' => '5300.00',
            'currency_code' => 'YER',
            'is_active' => true,
        ]);

        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'CUS-PAY-YER',
                'currency_code' => 'YER',
                'paper_invoice_total' => 10600.00,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo_base64' => $this->tinyPngBase64(),
                'items' => [['product_id' => $yerProduct->id, 'cartons_qty' => 2, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201);

        $yerInvRes = $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'YER',
                'paid_amount' => 0,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [['product_id' => $yerProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201);
        $yerInvoiceId = (int) $yerInvRes->json('data.id');

        $customer->refresh();
        $this->assertSame('20.00', (string) $customer->current_balance);
        $this->assertSame('5300.00', (string) $customer->balance_yer);

        $initialCycleDetail = $this->asToken($adminToken)
            ->getJson("/api/v1/admin/cycles/{$cycle->id}")
            ->assertOk();
        $initialExpectedSar = (float) $initialCycleDetail->json('data.financial_summary.expected_cash_by_currency.SAR');
        $initialExpectedYer = (float) $initialCycleDetail->json('data.financial_summary.expected_cash_by_currency.YER');

        // 1. Mismatch guard: paying a YER invoice against target_currency_code = SAR must return 422
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/payments', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'invoice_id' => $yerInvoiceId,
                'amount' => 1000,
                'currency_code' => 'YER',
                'target_currency_code' => 'SAR',
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // 2. Distributor collects 1300 YER directly toward YER account (exact 1:1)
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/payments', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'invoice_id' => $yerInvoiceId,
                'amount' => 1300,
                'currency_code' => 'YER',
                'target_currency_code' => 'YER',
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.target_currency_code', 'YER')
            ->assertJsonPath('data.target_amount', '1300.00');

        $customer->refresh();
        $this->assertSame('20.00', (string) $customer->current_balance);
        $this->assertSame('4000.00', (string) $customer->balance_yer);

        // 3. Admin records direct office payment of 2.00 SAR toward YER account at 530 => 1060.00 YER credited
        $officePayRes = $this->asToken($adminToken)
            ->postJson("/api/v1/admin/customers/{$customer->id}/office-payment", [
                'amount' => 2.00,
                'currency_code' => 'SAR',
                'target_currency_code' => 'YER',
                'notes' => 'سداد مكتب باليمني مقابل استلام سعودي',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.payment.target_currency_code', 'YER');
        $this->assertEqualsWithDelta(1060.0, (float) $officePayRes->json('data.payment.target_amount'), 0.01);

        $customer->refresh();
        $this->assertSame('20.00', (string) $customer->current_balance);
        $this->assertSame('2940.00', (string) $customer->balance_yer);

        // 4. Distributor collects 10.00 SAR targeting SAR account
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/payments', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'amount' => 10.00,
                'currency_code' => 'SAR',
                'target_currency_code' => 'SAR',
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.target_currency_code', 'SAR')
            ->assertJsonPath('data.target_amount', '10.00');

        $customer->refresh();
        $this->assertSame('10.00', (string) $customer->current_balance);
        $this->assertSame('2940.00', (string) $customer->balance_yer);

        // Verify settlement cycle expected cash boxes ONLY counted distributor collections (+1300 YER, +10 SAR, excluding 2 SAR office payment)
        $cycleDetail = $this->asToken($adminToken)
            ->getJson("/api/v1/admin/cycles/{$cycle->id}")
            ->assertOk();
        $this->assertEqualsWithDelta($initialExpectedYer + 1300.0, (float) $cycleDetail->json('data.financial_summary.expected_cash_by_currency.YER'), 0.01);
        $this->assertEqualsWithDelta($initialExpectedSar + 10.0, (float) $cycleDetail->json('data.financial_summary.expected_cash_by_currency.SAR'), 0.01);
    }

    public function test_yer_priced_product_custody_and_half_down_100_rounding_on_conversion(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        $adminToken = $admin->createToken('admin-prod')->plainTextToken;
        $distToken = $distributor->createToken('dist-prod')->plainTextToken;

        $regionId = (int) DB::table('distributor_region')
            ->where('distributor_id', $distributor->id)
            ->value('region_id');
        $category = Category::query()->firstOrFail();

        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'region_id' => $regionId,
            'name' => 'بقالة التحويل والتقريب',
            'phone' => '967779007788',
            'address' => 'الديس',
            'created_by' => $distributor->id,
            'current_balance' => '0.00',
            'balance_yer' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
            'synced_at' => now('Asia/Aden'),
        ]);

        // Admin creates native YER product (non-multiple of 100: 5375.00 YER)
        $yerProdRes = $this->asToken($adminToken)
            ->postJson('/api/v1/admin/products', [
                'category_id' => $category->id,
                'sku' => 'YER-NAT-5375',
                'name' => 'شاي يمني 5375',
                'currency_code' => 'YER',
                'major_unit_name' => 'كرتون',
                'small_unit_name' => 'باكت',
                'units_per_carton' => 12,
                'is_carton_only' => false,
                'carton_price' => 5375.00,
                'small_unit_price' => 450.00,
                'is_active' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.currency_code', 'YER');
        $yerProductId = (int) $yerProdRes->json('data.id');

        // Two SAR products whose prices * 530 test exact Half-Down at 50 rounding:
        // 1.12 * 530 = 593.60 => 600.00 YER
        // 1.03 * 530 = 545.90 => 500.00 YER
        $sarUp = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'RND-UP-112',
            'name' => 'تقريب لأعلى',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'كرتون',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '1.12',
            'small_unit_price' => '1.12',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);
        $sarDown = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'RND-DN-103',
            'name' => 'تقريب لأسفل',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'كرتون',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '1.03',
            'small_unit_price' => '1.03',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'CUS-YER-PROD',
                'currency_code' => 'YER',
                'paper_invoice_total' => 10750.00,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo_base64' => $this->tinyPngBase64(),
                'items' => [['product_id' => $yerProductId, 'cartons_qty' => 2, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.currency_code', 'YER')
            ->assertJsonPath('data.is_matched', true)
            ->assertJsonPath('data.calculated_total', '10750.00');

        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'CUS-RND-SAR',
                'currency_code' => 'SAR',
                'paper_invoice_total' => 2.15,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo_base64' => $this->tinyPngBase64(),
                'items' => [
                    ['product_id' => $sarUp->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                    ['product_id' => $sarDown->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(201);

        // Native YER product on YER invoice => exact 5375.00 YER (NO rounding!)
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'YER',
                'paid_amount' => 0,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [['product_id' => $yerProductId, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.grand_total_base', '5375.00');

        // SAR items converted to YER invoice => roundYerHalfDownTo100 per item: 600 + 500 = 1100.00 YER
        $this->assertSame(600.0, CurrencyMath::roundYerHalfDownTo100(593.60));
        $this->assertSame(500.0, CurrencyMath::roundYerHalfDownTo100(545.90));
        $this->assertSame(500.0, CurrencyMath::roundYerHalfDownTo100(550.00)); // Half-Down boundary at 50

        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'YER',
                'paid_amount' => 0,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [
                    ['product_id' => $sarUp->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                    ['product_id' => $sarDown->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.grand_total_base', '1100.00');

        // Native YER product on SAR invoice at 530 => 5375 / 530 = 10.14 SAR
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'SAR',
                'paid_amount' => 0,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [['product_id' => $yerProductId, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.currency_code', 'SAR')
            ->assertJsonPath('data.grand_total_base', '10.14');
    }

    public function test_offline_sync_yer_invoice_and_historical_rate_protection_and_idempotency(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        $adminToken = $admin->createToken('admin-sync-yer')->plainTextToken;
        $distToken = $distributor->createToken('dist-sync-yer')->plainTextToken;

        $regionId = (int) DB::table('distributor_region')
            ->where('distributor_id', $distributor->id)
            ->value('region_id');
        $category = Category::query()->firstOrFail();

        $sarProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SYNC-YER-01',
            'name' => 'حليب المزامنة',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'علبة',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'carton_price' => '10.00',
            'small_unit_price' => '1.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'CUS-SYNC-HIST',
                'currency_code' => 'SAR',
                'paper_invoice_total' => 100.00,
                'device_created_at' => now('Asia/Aden')->subHours(5)->toIso8601String(),
                'paper_photo_base64' => $this->tinyPngBase64(),
                'items' => [['product_id' => $sarProduct->id, 'cartons_qty' => 10, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201);

        // Record offline transactions at T1 while YER rate = 530.00
        $offlineAtT1 = now('Asia/Aden')->subHours(2)->toIso8601String();
        $offlineCustomerUuid = (string) Str::uuid();
        $offlineInvoiceUuid = (string) Str::uuid();
        $offlinePaymentUuid = (string) Str::uuid();
        $batchUuid = (string) Str::uuid();

        // Admin increases YER rate to 600.00 at T2 before distributor syncs
        $this->asToken($adminToken)
            ->putJson('/api/v1/admin/currencies/YER', ['exchange_rate' => 600.00, 'is_active' => true])
            ->assertOk();

        $syncPayload = [
            'batch_uuid' => $batchUuid,
            'include_bootstrap' => true,
            'customers' => [
                [
                    'client_uuid' => $offlineCustomerUuid,
                    'region_id' => $regionId,
                    'name' => 'بقالة أوفلاين باليمني',
                    'phone' => '967779009911',
                    'address' => 'روكب',
                    'device_created_at' => $offlineAtT1,
                ],
            ],
            'invoices' => [
                [
                    'client_uuid' => $offlineInvoiceUuid,
                    'customer_client_uuid' => $offlineCustomerUuid,
                    'currency_code' => 'YER',
                    'payment_currency_code' => 'YER',
                    'paid_amount' => 0,
                    'client_exchange_rate' => 530.00,
                    'device_created_at' => $offlineAtT1,
                    'items' => [
                        ['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                    ],
                ],
            ],
            'payments' => [
                [
                    'client_uuid' => $offlinePaymentUuid,
                    'customer_client_uuid' => $offlineCustomerUuid,
                    'amount' => 2.00,
                    'currency_code' => 'SAR',
                    'target_currency_code' => 'YER',
                    'client_exchange_rate' => 530.00,
                    'device_created_at' => $offlineAtT1,
                    'note' => 'سداد أوفلاين بالصرف التاريخي',
                ],
            ],
        ];

        $syncRes = $this->asToken($distToken)
            ->postJson('/api/v1/distributor/sync', $syncPayload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $syncedCustomer = Customer::query()->where('client_uuid', $offlineCustomerUuid)->firstOrFail();
        // Historical rate 530.00 protected: 10*530 = 5300 YER debt, minus 2*530 = 1060 YER payment => 4240.00 YER
        $this->assertSame('0.00', (string) $syncedCustomer->current_balance);
        $this->assertSame('4240.00', (string) $syncedCustomer->balance_yer);

        // Replay exact same sync batch => strictly idempotent
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/sync', $syncPayload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $syncedCustomer->refresh();
        $this->assertSame('4240.00', (string) $syncedCustomer->balance_yer);
        $this->assertSame(1, Invoice::query()->where('client_uuid', $offlineInvoiceUuid)->count());
        $this->assertSame(1, Payment::query()->where('client_uuid', $offlinePaymentUuid)->count());
        $this->assertSame(1, CustomerLedgerEntry::query()->where('customer_id', $syncedCustomer->id)->where('entry_type', 'invoice')->count());
        $this->assertSame(1, CustomerLedgerEntry::query()->where('customer_id', $syncedCustomer->id)->where('entry_type', 'payment')->count());
        $syncedInv = Invoice::query()->where('client_uuid', $offlineInvoiceUuid)->firstOrFail();
        $this->assertSame('530.0000', (string) $syncedInv->exchange_rate_used);
        $this->assertTrue(AuditLog::query()->where('action', 'historical_exchange_rate_used')->exists());
    }

    public function test_cycle_currency_breakdowns_and_dual_currency_ui_and_no_native_confirm(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        $adminToken = $admin->createToken('admin-ui')->plainTextToken;
        $distToken = $distributor->createToken('dist-ui')->plainTextToken;

        $regionId = (int) DB::table('distributor_region')
            ->where('distributor_id', $distributor->id)
            ->value('region_id');
        $cycle = SettlementCycle::query()->where('distributor_id', $distributor->id)->where('status', 'open')->firstOrFail();
        $category = Category::query()->firstOrFail();

        $customer = Customer::query()->where('region_id', $regionId)->firstOrFail();
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'CYC-MIX-01',
            'name' => 'صنف الدورة المختلط',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'باكت',
            'units_per_carton' => 10,
            'is_carton_only' => false,
            'carton_price' => '20.00',
            'small_unit_price' => '2.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'CUS-MIX-CYC',
                'currency_code' => 'SAR',
                'paper_invoice_total' => 200.00,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo_base64' => $this->tinyPngBase64(),
                'items' => [['product_id' => $product->id, 'cartons_qty' => 10, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201);

        // One SAR invoice (20 SAR) and one YER invoice (20 * 530 = 10600 YER)
        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'SAR',
                'paid_amount' => 20.00,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [['product_id' => $product->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201);

        $this->asToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'currency_code' => 'YER',
                'paid_amount' => 0,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [['product_id' => $product->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            ])
            ->assertStatus(201);

        $cycleRes = $this->asToken($adminToken)->getJson("/api/v1/admin/cycles/{$cycle->id}")->assertOk();
        $this->assertGreaterThanOrEqual(20.0, (float) $cycleRes->json('data.financial_summary.sales_by_currency.SAR'));
        $this->assertEqualsWithDelta(10600.0, (float) $cycleRes->json('data.financial_summary.sales_by_currency.YER'), 0.01);
        $this->assertGreaterThanOrEqual(200.0, (float) $cycleRes->json('data.financial_summary.custodies_by_currency.SAR'));

        // Verify Blade views & cache versions
        $adminHtml = (string) $this->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('assets/css/admin-overrides.css?v=17', $adminHtml);
        $this->assertStringContainsString('عملة تسعير المنتج', $adminHtml);
        $this->assertStringContainsString('الحساب المستهدف للسداد', $adminHtml);
        $this->assertStringContainsString('activeStatementCurrency', $adminHtml);
        $this->assertStringContainsString('jawas-admin-pwa-v17', (string) $this->get('/admin/sw.js')->assertOk()->getContent());

        $posHtml = (string) $this->get('/app/pos')->assertOk()->getContent();
        $this->assertStringContainsString('assets/css/distributor-overrides.css?v=21', $posHtml);
        $this->assertStringContainsString('عملة الفاتورة', $posHtml);
        $this->assertStringContainsString('الحساب المستهدف للسداد', $posHtml);

        $stmtHtml = (string) $this->get('/app/statement/1')->assertOk()->getContent();
        $this->assertStringContainsString('حساب السعودي (ر.س)', $stmtHtml);
        $this->assertStringContainsString('حساب اليمني (ر.ي)', $stmtHtml);

        $this->assertStringContainsString('jawas-distributor-pwa-v21', (string) File::get(public_path('sw.js')));

        // Ensure zero native confirm(...) calls remain across Admin & Distributor views/JS
        $filesToScan = array_merge(
            File::glob(resource_path('views/admin/**/*.blade.php')) ?: [],
            File::glob(resource_path('views/admin/*.blade.php')) ?: [],
            File::glob(resource_path('views/distributor/**/*.blade.php')) ?: [],
            [
                public_path('js/jawas-api.js'),
                public_path('js/jawas-offline.js'),
                public_path('js/jawas-admin-api.js'),
                public_path('js/jawas-admin-offline.js'),
            ]
        );
        foreach ($filesToScan as $path) {
            if (! is_file($path)) {
                continue;
            }
            $content = (string) File::get($path);
            $this->assertDoesNotMatchRegularExpression('/(?<![a-zA-Z0-9_$.])(?:window\.)?confirm\s*\(/', $content, "Native confirm() found in {$path}");
        }
    }
}
