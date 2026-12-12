<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Currency;
use App\Models\CurrencyRateHistory;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use App\Support\CurrencyMath;
use Database\Seeders\CleanStartSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class SarBaseCurrencyAndDualCashBoxTest extends TestCase
{
    use RefreshDatabase;

    private function asToken(string $token): self
    {
        Auth::forgetGuards();

        return $this->withToken($token);
    }

    public function test_currencies_base_is_sar_with_human_friendly_rates_and_sar_cannot_be_unlocked(): void
    {
        $this->seed(DatabaseSeeder::class);

        $sar = Currency::query()->where('code', 'SAR')->firstOrFail();
        $yer = Currency::query()->where('code', 'YER')->firstOrFail();
        $usd = Currency::query()->where('code', 'USD')->firstOrFail();

        $this->assertTrue((bool) $sar->is_base);
        $this->assertSame('1.0000', $sar->exchange_rate);
        $this->assertSame('base', $sar->resolvedRateMode());

        $this->assertFalse((bool) $yer->is_base);
        $this->assertSame('530.0000', $yer->exchange_rate);
        $this->assertSame('units_per_sar', $yer->resolvedRateMode());

        $this->assertFalse((bool) $usd->is_base);
        $this->assertSame('3.7500', $usd->exchange_rate);
        $this->assertSame('sar_per_unit', $usd->resolvedRateMode());

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('sar-currency-guard')->plainTextToken;

        // Locked SAR cannot change exchange_rate or be deactivated
        $this->withToken($token)
            ->putJson('/api/v1/admin/currencies/SAR', ['exchange_rate' => 2])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->withToken($token)
            ->putJson('/api/v1/admin/currencies/SAR', ['exchange_rate' => 1, 'is_active' => false])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Updating YER to 545.00 maintains CurrencyRateHistory open/close timeline
        $this->withToken($token)
            ->putJson('/api/v1/admin/currencies/YER', ['exchange_rate' => 545, 'is_active' => true])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.exchange_rate', '545.0000')
            ->assertJsonPath('data.rate_mode', 'units_per_sar');

        $this->assertSame(1, CurrencyRateHistory::query()->where('currency_code', 'YER')->whereNull('effective_to')->count());
        $this->assertSame(1, CurrencyRateHistory::query()->where('currency_code', 'YER')->whereNotNull('effective_to')->count());
    }

    public function test_clean_start_seeder_sets_sar_as_base_currency_with_rate_modes(): void
    {
        $this->seed(CleanStartSeeder::class);

        $sar = Currency::query()->where('code', 'SAR')->firstOrFail();
        $yer = Currency::query()->where('code', 'YER')->firstOrFail();
        $usd = Currency::query()->where('code', 'USD')->firstOrFail();

        $this->assertTrue((bool) $sar->is_base);
        $this->assertSame('1.0000', $sar->exchange_rate);
        $this->assertSame('base', $sar->resolvedRateMode());

        $this->assertFalse((bool) $yer->is_base);
        $this->assertSame('530.0000', $yer->exchange_rate);
        $this->assertSame('units_per_sar', $yer->resolvedRateMode());

        $this->assertFalse((bool) $usd->is_base);
        $this->assertSame('3.7500', $usd->exchange_rate);
        $this->assertSame('sar_per_unit', $usd->resolvedRateMode());
    }

    public function test_currency_math_half_down_at_50_to_100_yer_and_bidirectional_sar_conversions(): void
    {
        $this->assertSame(3300.0, CurrencyMath::roundYerHalfDownTo100(3350.00));
        $this->assertSame(3300.0, CurrencyMath::roundYerHalfDownTo100(3349.99));
        $this->assertSame(3400.0, CurrencyMath::roundYerHalfDownTo100(3350.01));
        $this->assertSame(3400.0, CurrencyMath::roundYerHalfDownTo100(3355.00));
        $this->assertSame(80.0, CurrencyMath::roundYerHalfDownTo100(80.00));
        $this->assertSame(0.0, CurrencyMath::roundYerHalfDownTo100(0.00));

        $this->assertSame(10.0, CurrencyMath::toSar(5300.0, 'YER', 530.0, 'units_per_sar'));
        $this->assertSame(37.5, CurrencyMath::toSar(10.0, 'USD', 3.75, 'sar_per_unit'));
        $this->assertSame(10.0, CurrencyMath::toSar(10.0, 'SAR', 1.0, 'base'));
        $this->assertSame(2.67, CurrencyMath::fromSar(10.0, 'USD', 3.75, 'sar_per_unit'));
    }

    public function test_cash_invoice_in_yer_applies_half_down_at_50_rounding_and_settles_cleanly_as_khales(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('yer-rounding-invoice')->plainTextToken;
        $customer = Customer::query()->where('name', 'بقالة الخير')->firstOrFail();
        $category = Category::query()->firstOrFail();

        // Product 1: 6.33 SAR * 530 = 3,354.90 YER (> 50 => rounds UP to 3,400.00 YER, diff = +45.10 YER)
        $prodRoundUp = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'JWS-TST-UP',
            'name' => 'صنف تقريب للأعلى',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'كرتون',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '6.33',
            'small_unit_price' => '6.33',
            'is_active' => true,
        ]);

        // Product 2: 6.32 SAR * 530 = 3,349.60 YER (<= 50 => rounds DOWN to 3,300.00 YER, diff = -49.60 YER)
        // Exact 50 boundary: 6.32075? Let's test 1.00 USD or 6.32 SAR (50 exact: e.g. rate = 500, total = 6.70 => 3,350.00 => 3,300.00)
        $prodRoundDown = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'JWS-TST-DN',
            'name' => 'صنف تقريب للأسفل',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'كرتون',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '6.32',
            'small_unit_price' => '6.32',
            'is_active' => true,
        ]);

        VanStock::query()->create(['distributor_id' => $distributor->id, 'product_id' => $prodRoundUp->id, 'quantity_base_units' => 10]);
        VanStock::query()->create(['distributor_id' => $distributor->id, 'product_id' => $prodRoundDown->id, 'quantity_base_units' => 10]);

        $resUp = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $prodRoundUp->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            'paid_amount_original' => 3400,
            'payment_currency_code' => 'YER',
            'device_created_at' => now()->toIso8601String(),
        ]);

        $resUp->assertStatus(201)
            ->assertJsonPath('data.payment_type', 'cash')
            ->assertJsonPath('data.payment_currency_code', 'YER')
            ->assertJsonPath('data.grand_total_base', '6.33')
            ->assertJsonPath('data.paid_amount_base', '6.33')
            ->assertJsonPath('data.remaining_credit_base', '0.00')
            ->assertJsonPath('data.paid_amount_original', '3400.00')
            ->assertJsonPath('data.rounding_diff_yer', '45.10');

        $resDown = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $prodRoundDown->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            'paid_amount_original' => 3300,
            'payment_currency_code' => 'YER',
            'device_created_at' => now()->toIso8601String(),
        ]);

        $resDown->assertStatus(201)
            ->assertJsonPath('data.payment_type', 'cash')
            ->assertJsonPath('data.grand_total_base', '6.32')
            ->assertJsonPath('data.paid_amount_base', '6.32')
            ->assertJsonPath('data.remaining_credit_base', '0.00')
            ->assertJsonPath('data.paid_amount_original', '3300.00')
            ->assertJsonPath('data.rounding_diff_yer', '-49.60');

        $this->assertSame('0.00', $customer->fresh()->current_balance);
    }

    public function test_credit_and_sar_cash_invoices_keep_clean_sar_accounting_with_zero_yer_noise(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('credit-and-sar-cash')->plainTextToken;
        $customer = Customer::query()->where('name', 'بقالة الخير')->firstOrFail();
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail(); // 11.00 SAR / carton

        $creditRes = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1, 'small_units_qty' => 0]],
            'paid_amount' => 0,
            'payment_currency_code' => null,
            'device_created_at' => now()->toIso8601String(),
        ]);

        $creditRes->assertStatus(201)
            ->assertJsonPath('data.payment_type', 'credit')
            ->assertJsonPath('data.currency_code', 'SAR')
            ->assertJsonPath('data.payment_currency_code', null)
            ->assertJsonPath('data.exchange_rate_used', null)
            ->assertJsonPath('data.grand_total_base', '11.00')
            ->assertJsonPath('data.remaining_credit_base', '11.00')
            ->assertJsonPath('data.rounding_diff_yer', '0.00');

        $sarRes = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 2, 'small_units_qty' => 0]],
            'paid_amount_original' => 22,
            'payment_currency_code' => 'SAR',
            'device_created_at' => now()->toIso8601String(),
        ]);

        $sarRes->assertStatus(201)
            ->assertJsonPath('data.payment_type', 'cash')
            ->assertJsonPath('data.payment_currency_code', 'SAR')
            ->assertJsonPath('data.exchange_rate_used', '1.0000')
            ->assertJsonPath('data.grand_total_base', '22.00')
            ->assertJsonPath('data.paid_amount_base', '22.00')
            ->assertJsonPath('data.paid_amount_original', '22.00')
            ->assertJsonPath('data.rounding_diff_yer', '0.00');

        // Only the 11.00 SAR credit invoice remains as debt
        $this->assertSame('11.00', $customer->fresh()->current_balance);
    }

    public function test_partial_yer_payment_usd_collection_and_office_payment_all_convert_accurately_to_sar(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $distToken = $distributor->createToken('multi-currency-payments')->plainTextToken;
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-office-pay-sar')->plainTextToken;

        $customer = Customer::query()->where('name', 'بقالة الخير')->firstOrFail();
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail(); // 2 cartons = 22.00 SAR

        // Partial YER payment: 2,650 YER @ 530 = 5.00 SAR => remaining = 17.00 SAR
        $invRes = $this->withToken($distToken)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 2, 'small_units_qty' => 0]],
            'paid_amount_original' => 2650,
            'payment_currency_code' => 'YER',
            'device_created_at' => now()->toIso8601String(),
        ]);

        $invRes->assertStatus(201)
            ->assertJsonPath('data.payment_type', 'partial')
            ->assertJsonPath('data.paid_amount_base', '5.00')
            ->assertJsonPath('data.remaining_credit_base', '17.00');

        // Standalone USD payment: 2.00 USD @ 3.75 = 7.50 SAR => remaining = 9.50 SAR
        $payRes = $this->withToken($distToken)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 2,
            'currency_code' => 'USD',
            'device_created_at' => now()->toIso8601String(),
        ]);

        $payRes->assertStatus(201)
            ->assertJsonPath('data.currency_code', 'USD')
            ->assertJsonPath('data.amount_original', '2.00')
            ->assertJsonPath('data.amount_base', '7.50')
            ->assertJsonPath('data.amount_sar', '7.50');

        $this->assertSame('9.50', $customer->fresh()->current_balance);

        // Office payment in YER (2,650 YER @ 530 = 5.00 SAR) leaves 4.50 SAR and never alters distributor cycle cash
        $officeRes = $this->asToken($adminToken)->postJson("/api/v1/admin/customers/{$customer->id}/office-payment", [
            'amount' => 2650,
            'currency_code' => 'YER',
            'notes' => 'سداد مباشر باليمني',
        ]);

        $officeRes->assertStatus(201)
            ->assertJsonPath('data.payment.currency_code', 'YER')
            ->assertJsonPath('data.payment.amount_sar', 5);

        $this->assertSame('4.50', $customer->fresh()->current_balance);
    }

    public function test_dual_cash_boxes_cycle_detail_and_closure_validate_each_currency_box_independently(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-dual-boxes')->plainTextToken;

        $shihrRegion = Region::query()->where('name', 'الشحر')->firstOrFail();
        $dist = User::query()->where('phone', '967770000003')->firstOrFail();
        $distToken = $dist->createToken('dist2-dual-boxes')->plainTextToken;

        $category = Category::query()->firstOrFail();
        $itemProd = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'JWS-BOX-1',
            'name' => 'صنف الصندوق المزدوج',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'كرتون',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '6.33',
            'small_unit_price' => '6.33',
            'is_active' => true,
        ]);

        // Open fresh cycle for distributor 2 & load exact 2 cartons (so zero stock remains after selling both)
        $openRes = $this->asToken($adminToken)->postJson('/api/v1/admin/cycles/open', ['distributor_id' => $dist->id]);
        $openRes->assertStatus(201);
        $cycleId = (int) $openRes->json('data.id');

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $dist->id, 'product_id' => $itemProd->id],
            ['quantity_base_units' => 2]
        );

        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة الشحر التجريبية',
            'region_id' => $shihrRegion->id,
            'created_by' => $dist->id,
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
            'synced_at' => now('Asia/Aden'),
        ]);

        // Collect 1 carton in YER (6.33 SAR => 3,400 YER payable, +45.10 diff) + 1 carton in SAR (6.33 SAR)
        $this->asToken($distToken)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $itemProd->id, 'cartons_qty' => 1]],
            'paid_amount_original' => 3400,
            'payment_currency_code' => 'YER',
        ])->assertStatus(201);

        $this->asToken($distToken)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $itemProd->id, 'cartons_qty' => 1]],
            'paid_amount_original' => 6.33,
            'payment_currency_code' => 'SAR',
        ])->assertStatus(201);

        $detailRes = $this->asToken($adminToken)->getJson("/api/v1/admin/cycles/{$cycleId}");
        $detailRes->assertOk()
            ->assertJsonPath('data.financial_summary.expected_cash_by_currency.YER', 3400)
            ->assertJsonPath('data.financial_summary.expected_cash_by_currency.SAR', 6.33)
            ->assertJsonPath('data.financial_summary.total_rounding_diff_yer', 45.1);

        // Close cycle delivering EXACT expected cash boxes (even with 45.10 YER rounding diff => zero variance!)
        $closeRes = $this->withToken($adminToken)->postJson("/api/v1/admin/cycles/{$cycleId}/close", [
            'delivered_cash_yer' => 3400,
            'delivered_cash_sar' => 6.33,
            'delivered_cash_usd' => 0,
            'notes' => 'تصفية صندوقين بدقة',
        ]);

        $closeRes->assertOk()
            ->assertJsonPath('data.cycle.status', 'closed')
            ->assertJsonPath('data.cycle.delivered_cash_yer', 3400)
            ->assertJsonPath('data.cycle.delivered_cash_sar', 6.33)
            ->assertJsonPath('data.cycle.cash_variance_yer', 0);

        $closeLog = AuditLog::query()
            ->where('action', 'cycle_closed')
            ->where('entity_id', $cycleId)
            ->firstOrFail();

        $this->assertFalse((bool) $closeLog->is_red_flag);
    }

    public function test_offline_sync_accepts_valid_historical_cycle_rate_without_red_flag_and_rejects_forged_or_expired_rates(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-rate-history')->plainTextToken;
        $dist = User::query()->where('phone', '967770000002')->firstOrFail();
        $distToken = $dist->createToken('dist-rate-sync')->plainTextToken;

        $cycle = SettlementCycle::query()->where('distributor_id', $dist->id)->where('status', 'open')->firstOrFail();
        $customer = Customer::query()->where('name', 'بقالة الخير')->firstOrFail();
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail(); // 11.00 SAR / carton

        // Seed an expired rate (510.00) BEFORE cycle opened so it should be rejected for this cycle
        CurrencyRateHistory::query()->create([
            'currency_code' => 'YER',
            'rate' => '510.0000',
            'rate_mode' => 'units_per_sar',
            'effective_from' => $cycle->opened_at->copy()->subDays(10),
            'effective_to' => $cycle->opened_at->copy()->subHours(2),
            'created_by' => $admin->id,
        ]);

        // Advance active rate from 530.00 -> 560.00 while cycle is open
        $this->asToken($adminToken)
            ->putJson('/api/v1/admin/currencies/YER', ['exchange_rate' => 560, 'is_active' => true])
            ->assertOk();

        // 1. Offline sync using old cached rate 530.00 (valid during cycle window) => ACCEPTED with non-red-flag AuditLog
        $validOfflineUuid = (string) Str::uuid();
        $syncValidRes = $this->asToken($distToken)->postJson('/api/v1/distributor/sync', [
            'batch_uuid' => (string) Str::uuid(),
            'include_bootstrap' => false,
            'invoices' => [[
                'client_uuid' => $validOfflineUuid,
                'customer_id' => $customer->id,
                'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
                'paid_amount_original' => 5800,
                'payment_currency_code' => 'YER',
                'exchange_rate_used' => 530, // 11 * 530 = 5,830 YER => rounds half-down (30 <= 50) => 5,800 YER!
                'device_created_at' => now()->toIso8601String(),
            ]],
        ]);

        $syncValidRes->assertOk()
            ->assertJsonPath('data.summary.synced', 1)
            ->assertJsonPath('data.summary.failed', 0)
            ->assertJsonPath('data.results.invoices.0.status', 'synced')
            ->assertJsonPath('data.results.invoices.0.payment_type', 'cash');

        $savedInv = Invoice::query()->where('client_uuid', $validOfflineUuid)->firstOrFail();
        $this->assertSame('530.0000', $savedInv->exchange_rate_used);

        $histLog = AuditLog::query()
            ->where('action', 'historical_exchange_rate_used')
            ->where('entity_id', $savedInv->id)
            ->firstOrFail();
        $this->assertFalse((bool) $histLog->is_red_flag);

        // 2. Offline sync with forged rate 999.00 and pre-cycle rate 510.00 => REJECTED cleanly
        $forgedUuid = (string) Str::uuid();
        $expiredUuid = (string) Str::uuid();
        $syncBadRes = $this->withToken($distToken)->postJson('/api/v1/distributor/sync', [
            'batch_uuid' => (string) Str::uuid(),
            'include_bootstrap' => false,
            'invoices' => [
                [
                    'client_uuid' => $forgedUuid,
                    'customer_id' => $customer->id,
                    'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
                    'paid_amount_original' => 5300,
                    'payment_currency_code' => 'YER',
                    'exchange_rate_used' => 999,
                ],
                [
                    'client_uuid' => $expiredUuid,
                    'customer_id' => $customer->id,
                    'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
                    'paid_amount_original' => 5300,
                    'payment_currency_code' => 'YER',
                    'exchange_rate_used' => 510,
                ],
            ],
        ]);

        $syncBadRes->assertOk()
            ->assertJsonPath('data.summary.synced', 0)
            ->assertJsonPath('data.summary.failed', 2)
            ->assertJsonPath('data.results.invoices.0.status', 'failed')
            ->assertJsonPath('data.results.invoices.1.status', 'failed');

        $this->assertNull(Invoice::query()->where('client_uuid', $forgedUuid)->first());
        $this->assertNull(Invoice::query()->where('client_uuid', $expiredUuid)->first());

        // 3. Direct online POST /invoices strictly uses current live rate 560.0000 and flags mismatch
        $onlineUuid = (string) Str::uuid();
        $onlineRes = $this->withToken($distToken)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => $onlineUuid,
            'customer_id' => $customer->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
            'paid_amount_original' => 5600,
            'payment_currency_code' => 'YER',
            'client_exchange_rate' => 530,
        ]);

        $onlineRes->assertStatus(201)
            ->assertJsonPath('data.exchange_rate_used', '560.0000');

        $onlineInv = Invoice::query()->where('client_uuid', $onlineUuid)->firstOrFail();
        $redLog = AuditLog::query()
            ->where('action', 'exchange_rate_mismatch')
            ->where('entity_id', $onlineInv->id)
            ->firstOrFail();
        $this->assertTrue((bool) $redLog->is_red_flag);
    }
}
