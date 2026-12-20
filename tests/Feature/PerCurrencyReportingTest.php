<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\CleanStartSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PerCurrencyReportingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{admin: User, distributor: User, region: Region, customer: Customer, sarProduct: Product, yerProduct: Product}
     */
    private function setupPerCurrencyFixture(): array
    {
        $this->seed(CleanStartSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $region = Region::query()->create([
            'name' => 'حي الديس',
            'is_active' => true,
        ]);

        $distributor = User::query()->create([
            'name' => 'موزع تجريبي',
            'phone' => '967770001122',
            'email' => 'dist.percurrency@jawas-sales.local',
            'password' => Hash::make('12345678'),
            'role' => 'distributor',
            'region_id' => $region->id,
            'is_active' => true,
        ]);
        $distributor->assignedRegions()->sync([$region->id]);

        $category = Category::query()->firstOrFail();

        $sarProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'PCR-SAR-01',
            'name' => 'زيت طبخ سعودي',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'حبة',
            'units_per_carton' => 10,
            'is_carton_only' => false,
            'carton_price' => '100.00',
            'small_unit_price' => '10.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        $yerProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'PCR-YER-01',
            'name' => 'عصير محلي يمني',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'علبة',
            'units_per_carton' => 10,
            'is_carton_only' => false,
            'carton_price' => '1000.00',
            'small_unit_price' => '100.00',
            'currency_code' => 'YER',
            'is_active' => true,
        ]);

        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة السلام',
            'phone' => '967779990011',
            'region_id' => $region->id,
            'address' => 'المكلا',
            'created_by' => $distributor->id,
            'credit_limit' => '500000.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        return compact('admin', 'distributor', 'region', 'customer', 'sarProduct', 'yerProduct');
    }

    public function test_per_currency_totals_eliminate_base_conversion_across_admin_and_distributor_apis(): void
    {
        $ctx = $this->setupPerCurrencyFixture();
        $admin = $ctx['admin'];
        $distributor = $ctx['distributor'];
        $customer = $ctx['customer'];
        $sarProduct = $ctx['sarProduct'];
        $yerProduct = $ctx['yerProduct'];

        $adminToken = $admin->createToken('admin-per-curr')->plainTextToken;
        $distToken = $distributor->createToken('dist-per-curr')->plainTextToken;

        $openRes = $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', ['distributor_id' => $distributor->id])
            ->assertStatus(201)
            ->assertJsonPath('success', true);
        $cycleId = (int) $openRes->json('data.id');

        // Load 2 cartons (20 units) SAR product and 3 cartons (30 units) YER product
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $sarProduct->id],
            ['quantity_base_units' => 20]
        );
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $yerProduct->id],
            ['quantity_base_units' => 30]
        );

        // Issue YER cash invoice (1,000 YER paid cash) + SAR partial invoice (120 SAR total: 50 SAR cash, 70 SAR credit)
        Auth::forgetGuards();
        $this->withToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'items' => [
                    ['product_id' => $yerProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 2],
                ],
                'payments_by_currency' => [
                    'YER' => ['paid_amount' => 1000, 'paid_currency_code' => 'YER'],
                    'SAR' => ['paid_amount' => 50, 'paid_currency_code' => 'SAR'],
                ],
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true);

        // 1. Admin Dashboard endpoint
        Auth::forgetGuards();
        $dashRes = $this->withToken($adminToken)
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true);

        $dashKpis = $dashRes->json('data.kpis');
        $this->assertEquals(['SAR' => 120, 'YER' => 1000], $dashKpis['today_sales_by_currency']);
        $this->assertEquals(['SAR' => 50, 'YER' => 1000], $dashKpis['today_collections_by_currency']);
        $this->assertEquals(['SAR' => 50, 'YER' => 1000], $dashKpis['expected_cash_by_currency']);
        $this->assertEquals(['SAR' => 70], $dashKpis['market_debt_by_currency']);
        $this->assertArrayNotHasKey('USD', $dashKpis['expected_cash_by_currency']);
        $this->assertArrayNotHasKey('YER', $dashKpis['market_debt_by_currency']);

        // 2. Admin Bootstrap endpoint
        $bootRes = $this->withToken($adminToken)
            ->getJson('/api/v1/admin/bootstrap')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEquals(['SAR' => 50, 'YER' => 1000], $bootRes->json('data.kpis.expected_cash_by_currency'));
        $this->assertEquals(['SAR' => 70], $bootRes->json('data.kpis.market_debt_by_currency'));
        $this->assertEquals(['SAR' => 70], $bootRes->json('data.charts.top_debt_customers.0.debt_by_currency'));
        $this->assertEquals(['SAR' => 120, 'YER' => 1000], $bootRes->json('data.longest_open_cycles.0.sales_by_currency'));
        $this->assertEquals(['SAR' => 50, 'YER' => 1000], $bootRes->json('data.longest_open_cycles.0.collections_by_currency'));

        // 3. Cycle Detail endpoint
        $cycleRes = $this->withToken($adminToken)
            ->getJson("/api/v1/admin/cycles/{$cycleId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $finSummary = $cycleRes->json('data.financial_summary');
        $this->assertEquals(['SAR' => 120, 'YER' => 1000], $finSummary['sales_by_currency']);
        $this->assertEquals(['SAR' => 70], $finSummary['credit_sales_by_currency']);
        $this->assertEquals(['SAR' => 50, 'YER' => 1000], $finSummary['collections_by_currency']);
        $this->assertEquals(['SAR' => 50, 'YER' => 1000], $finSummary['expected_cash_by_currency']);

        // 4. Distributor Profile endpoint
        $profileRes = $this->withToken($adminToken)
            ->getJson("/api/v1/admin/distributors/{$distributor->id}/profile")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEquals(['SAR' => 70], $profileRes->json('data.market_debt_by_currency'));
        $this->assertEquals(['SAR' => 50, 'YER' => 1000], $profileRes->json('data.expected_cash_by_currency'));
        $this->assertEquals(['SAR' => 120, 'YER' => 1000], $profileRes->json('data.sales_by_currency'));
        $this->assertEquals(['SAR' => 50, 'YER' => 1000], $profileRes->json('data.collections_by_currency'));

        // 5. Remaining Van Stock Valuation (SAR remaining: 8 units * 10 = 80 SAR; YER remaining: 20 units * 100 = 2,000 YER)
        $this->assertEquals(['SAR' => 80, 'YER' => 2000], $dashKpis['remaining_stock_value_by_currency']);
        $this->assertEquals(['SAR' => 80, 'YER' => 2000], $cycleRes->json('data.remaining_stock_value_by_currency'));
        $this->assertEquals(['SAR' => 80, 'YER' => 2000], $profileRes->json('data.remaining_stock_value_by_currency'));

        // 6. Distributor Bootstrap endpoint
        Auth::forgetGuards();
        $distBoot = $this->withToken($distToken)
            ->getJson('/api/v1/distributor/bootstrap')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEquals(['SAR' => 50, 'YER' => 1000], $distBoot->json('data.settlement_cycle.expected_cash_by_currency'));
    }

    public function test_top_debtors_by_currency_and_7d_series_preserve_independent_currency_shares(): void
    {
        $ctx = $this->setupPerCurrencyFixture();
        $admin = $ctx['admin'];
        $distributor = $ctx['distributor'];
        $region = $ctx['region'];
        $sarCustomer = $ctx['customer'];
        $sarProduct = $ctx['sarProduct'];
        $yerProduct = $ctx['yerProduct'];

        $yerCustomerA = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة النهضة الكبرى',
            'phone' => '967779990022',
            'region_id' => $region->id,
            'address' => 'المكلا',
            'created_by' => $distributor->id,
            'credit_limit' => '1000000.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        $yerCustomerB = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة الخليج',
            'phone' => '967779990033',
            'region_id' => $region->id,
            'address' => 'المكلا',
            'created_by' => $distributor->id,
            'credit_limit' => '1000000.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        $adminToken = $admin->createToken('admin-hybrid-curr')->plainTextToken;
        $distToken = $distributor->createToken('dist-hybrid-curr')->plainTextToken;

        $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', ['distributor_id' => $distributor->id])
            ->assertStatus(201);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $sarProduct->id],
            ['quantity_base_units' => 50]
        );
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $yerProduct->id],
            ['quantity_base_units' => 1000]
        );

        Auth::forgetGuards();

        // 1. SAR debtor owes 70 SAR (120 SAR invoice, 50 SAR paid)
        $this->withToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $sarCustomer->id,
                'items' => [
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 2],
                ],
                'payments_by_currency' => [
                    'SAR' => ['paid_amount' => 50, 'paid_currency_code' => 'SAR'],
                ],
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201);

        // 2. Large YER debtor A owes 8,000 YER (8 cartons * 1,000 YER on credit)
        $this->withToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $yerCustomerA->id,
                'items' => [
                    ['product_id' => $yerProduct->id, 'cartons_qty' => 8, 'small_units_qty' => 0],
                ],
                'payments_by_currency' => [
                    'YER' => ['paid_amount' => 0, 'paid_currency_code' => 'YER'],
                ],
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201);

        // 3. Smaller YER debtor B owes 2,000 YER (2 cartons * 1,000 YER on credit)
        $this->withToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $yerCustomerB->id,
                'items' => [
                    ['product_id' => $yerProduct->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                ],
                'payments_by_currency' => [
                    'YER' => ['paid_amount' => 0, 'paid_currency_code' => 'YER'],
                ],
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201);

        Auth::forgetGuards();

        foreach (['/api/v1/admin/dashboard', '/api/v1/admin/bootstrap'] as $endpoint) {
            $res = $this->withToken($adminToken)
                ->getJson($endpoint)
                ->assertOk()
                ->assertJsonPath('success', true);

            $topByCurrency = $res->json('data.top_debtors_by_currency');
            $this->assertIsArray($topByCurrency);
            $this->assertSame($topByCurrency, $res->json('data.charts.top_debtors_by_currency'));
            $this->assertArrayHasKey('SAR', $topByCurrency);
            $this->assertArrayHasKey('YER', $topByCurrency);
            $this->assertArrayNotHasKey('USD', $topByCurrency);

            // SAR debtor has 100% within-currency share despite large YER debtors existing
            $this->assertCount(1, $topByCurrency['SAR']);
            $this->assertSame($sarCustomer->id, $topByCurrency['SAR'][0]['id']);
            $this->assertSame('بقالة السلام', $topByCurrency['SAR'][0]['name']);
            $this->assertSame('حي الديس', $topByCurrency['SAR'][0]['region_name']);
            $this->assertEquals(70.0, $topByCurrency['SAR'][0]['balance']);
            $this->assertEquals(100.0, $topByCurrency['SAR'][0]['share_percent']);

            // YER debtors rank 8,000 (80%) then 2,000 (20%), summing to 100%
            $this->assertCount(2, $topByCurrency['YER']);
            $this->assertSame($yerCustomerA->id, $topByCurrency['YER'][0]['id']);
            $this->assertEquals(8000.0, $topByCurrency['YER'][0]['balance']);
            $this->assertEquals(80.0, $topByCurrency['YER'][0]['share_percent']);
            $this->assertSame($yerCustomerB->id, $topByCurrency['YER'][1]['id']);
            $this->assertEquals(2000.0, $topByCurrency['YER'][1]['balance']);
            $this->assertEquals(20.0, $topByCurrency['YER'][1]['share_percent']);

            // 7-day chart today bucket holds exact native currencies without conversion
            $series = $res->json('data.charts.sales_vs_collections_7d');
            $this->assertCount(7, $series);
            $todayBucket = $series[6];
            $this->assertEquals(['SAR' => 120, 'YER' => 10000], $todayBucket['sales_by_currency']);
            $this->assertEquals(['SAR' => 50], $todayBucket['collections_by_currency']);
        }
    }

    public function test_pwa_views_include_per_currency_rendering_helpers_and_updated_cache_versions(): void
    {
        $this->get('/app')
            ->assertOk()
            ->assertSee('expectedCashEntries', false)
            ->assertSee('marketCreditEntries', false)
            ->assertSee('صندوق:', false)
            ->assertSee('assets/css/distributor-overrides.css?v=28', false);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('currencyBreakdownEntries', false)
            ->assertSee('formatCurrencyBreakdownHtml', false)
            ->assertSee('nonZeroCashBoxes', false)
            ->assertSee('dashboardCurrencyFilter', false)
            ->assertSee('setDashboardCurrencyFilter', false)
            ->assertSee('setDashboardBarCurrency', false)
            ->assertSee('setDashboardDonutCurrency', false)
            ->assertSee('currencyBadgeClasses', false)
            ->assertSee('currencyDebtTitle', false)
            ->assertSee('لا توجد مديونيات قائمة بهذه العملة', false)
            ->assertSee('assets/css/admin-overrides.css?v=24', false)
            ->assertSee('js/jawas-admin-app.js?v=24', false)
            ->assertDontSee('PWA', false);

        $adminAppJs = (string) file_get_contents(public_path('js/jawas-admin-app.js'));
        $this->assertStringContainsString('dashboardBarCurrency', $adminAppJs);
        $this->assertStringContainsString('dashboardDonutCurrency', $adminAppJs);
        $this->assertStringContainsString('currencyAccentHex', $adminAppJs);

        $dashboardPartial = (string) file_get_contents(resource_path('views/admin/partials/dashboard.blade.php'));
        $this->assertStringNotContainsString('today_sales_yer', $dashboardPartial);
        $this->assertStringNotContainsString('today_collections_yer', $dashboardPartial);
        $this->assertStringNotContainsString('total_customer_debt_yer', $dashboardPartial);
        $this->assertStringNotContainsString('.sales_yer', $dashboardPartial);
        $this->assertStringNotContainsString('.collections_yer', $dashboardPartial);
    }
}
