<?php

namespace Tests\Feature;

use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPhase1ApiAndPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_auth_and_role_middleware_enforce_strict_isolation_with_api_response_class(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. Admin login by email works & issues Bearer token
        $emailRes = $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'admin@jawas-sales.local',
            'password' => 'password',
            'device_name' => 'laptop-chrome',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.admin.role', 'admin');

        $adminToken = (string) $emailRes->json('data.token');
        $this->assertNotSame('', $adminToken);

        // 2. Admin login by 9-digit Yemeni phone also succeeds concurrently (no device lock on admins)
        $this->postJson('/api/v1/admin/auth/login', [
            'phone' => '770000001',
            'password' => 'password',
            'device_name' => 'mobile-pwa',
        ])->assertOk()
            ->assertJsonPath('success', true);

        // 3. Authenticated /auth/me returns profile, and /auth/logout revokes only that token
        $this->withToken($adminToken)
            ->getJson('/api/v1/admin/auth/me')
            ->assertOk()
            ->assertJsonPath('data.admin.email', 'admin@jawas-sales.local');

        $this->withToken($adminToken)
            ->postJson('/api/v1/admin/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->getJson('/api/v1/admin/bootstrap')
            ->assertStatus(401)
            ->assertJsonPath('success', false);

        // 4. Distributor trying to login into Admin API or hit Admin endpoints receives 403
        $this->postJson('/api/v1/admin/auth/login', [
            'phone' => '967770000002',
            'password' => 'password',
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $distToken = $distributor->createToken('dist-attempt')->plainTextToken;

        Auth::forgetGuards();
        $this->withToken($distToken)
            ->getJson('/api/v1/admin/bootstrap')
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_admin_bootstrap_returns_kpis_regions_distributors_and_recent_activity(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-bootstrap')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson('/api/v1/admin/bootstrap')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'admin' => ['id', 'name', 'phone', 'email', 'role'],
                    'synced_at',
                    'kpis' => [
                        'today_sales_yer',
                        'today_collections_yer',
                        'total_customer_debt_yer',
                        'open_cycles_count',
                        'active_distributors_count',
                        'total_distributors_count',
                        'active_regions_count',
                        'total_regions_count',
                        'total_customers_count',
                        'active_products_count',
                        'unreviewed_alerts_count',
                        'recent_audit_logs_count',
                    ],
                    'charts' => [
                        'sales_vs_collections_7d',
                        'debt_by_region',
                        'top_debt_customers',
                        'other_debt_summary' => ['customers_count', 'total_debt_yer', 'percentage'],
                    ],
                    'longest_open_cycles',
                    'recent_invoices',
                    'regions' => [
                        '*' => ['id', 'name', 'is_active', 'customers_count', 'distributors_count'],
                    ],
                    'distributors' => [
                        '*' => [
                            'id',
                            'name',
                            'phone',
                            'phone_local',
                            'is_active',
                            'has_device_lock',
                            'assigned_region_ids',
                            'assigned_regions',
                            'customers_count',
                            'active_cycle',
                        ],
                    ],
                    'recent_activity',
                ],
            ]);

        $distributors = collect($response->json('data.distributors'));
        $ahmed = $distributors->firstWhere('phone', '967770000002');
        $this->assertNotNull($ahmed);
        $this->assertTrue($ahmed['has_device_lock']);
        $this->assertNotEmpty($ahmed['assigned_regions']);

        $this->assertCount(7, $response->json('data.charts.sales_vs_collections_7d'));
    }

    public function test_admin_bootstrap_analytics_charts_and_longest_open_cycles_sorting(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-analytics')->plainTextToken;

        $distributor2 = User::query()->where('phone', '967770000003')->firstOrFail();
        $region = Region::query()->where('is_active', true)->firstOrFail();
        $customer = Customer::query()->where('is_active', true)->firstOrFail();

        $nowAden = now('Asia/Aden');

        // Seed an older open cycle (6 days old -> severity = 'danger') on distributor2
        $olderCycle = SettlementCycle::query()->create([
            'distributor_id' => $distributor2->id,
            'status' => 'open',
            'opened_at' => $nowAden->copy()->subDays(6)->subHours(3),
            'expected_cash' => '25000.00',
        ]);

        // Seed a closed cycle that must be excluded from longest_open_cycles
        SettlementCycle::query()->create([
            'distributor_id' => $distributor2->id,
            'status' => 'closed',
            'opened_at' => $nowAden->copy()->subDays(10),
            'closed_at' => $nowAden->copy()->subDays(8),
            'closed_by' => $admin->id,
            'expected_cash' => '10000.00',
            'received_cash' => '10000.00',
            'cash_variance' => '0.00',
        ]);

        // Attach a custody, an older invoice (3 days ago), and a payment to verify cycle aggregates & 7-day chart
        Custody::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'distributor_id' => $distributor2->id,
            'settlement_cycle_id' => $olderCycle->id,
            'paper_invoice_number' => 'CUS-991',
            'paper_invoice_total' => '50000.00',
            'calculated_total' => '50000.00',
            'paper_photo_path' => 'custodies/2026/12/test-cus-991.jpg',
            'is_matched' => true,
            'is_locked' => true,
            'device_created_at' => $nowAden->copy()->subDays(6),
            'synced_at' => $nowAden->copy()->subDays(6),
        ]);

        $threeDaysAgo = $nowAden->copy()->subDays(3)->setTime(14, 0);
        $oldInvoice = new Invoice([
            'client_uuid' => (string) Str::uuid(),
            'invoice_number' => 'INV-HIST-3D',
            'distributor_id' => $distributor2->id,
            'customer_id' => $customer->id,
            'settlement_cycle_id' => $olderCycle->id,
            'payment_type' => 'partial',
            'currency_code' => 'YER',
            'exchange_rate' => '1.0000',
            'subtotal_base' => '42000.00',
            'discount_total_base' => '0.00',
            'grand_total_original' => '42000.00',
            'grand_total_base' => '42000.00',
            'paid_amount_original' => '12000.00',
            'paid_amount_base' => '12000.00',
            'remaining_credit_base' => '30000.00',
            'reprint_count' => 0,
            'device_created_at' => $threeDaysAgo,
            'synced_at' => $threeDaysAgo,
        ]);
        $oldInvoice->created_at = $threeDaysAgo;
        $oldInvoice->save();

        $sampleProduct = Product::query()->where('is_active', true)->firstOrFail();
        InvoiceItem::query()->create([
            'invoice_id' => $oldInvoice->id,
            'product_id' => $sampleProduct->id,
            'unit_type' => 'mixed',
            'quantity' => 0,
            'cartons_qty' => 3,
            'small_units_qty' => 2,
            'base_units_deducted' => ($sampleProduct->units_per_carton * 3) + 2,
            'unit_price_snapshot' => '0.00',
            'carton_price_snapshot' => $sampleProduct->carton_price,
            'small_unit_price_snapshot' => $sampleProduct->small_unit_price,
            'is_clearance' => false,
            'discount_amount_base' => '0.00',
            'line_total_base' => '42000.00',
        ]);

        $oldPayment = new Payment([
            'client_uuid' => (string) Str::uuid(),
            'receipt_number' => 'RCP-HIST-3D',
            'distributor_id' => $distributor2->id,
            'customer_id' => $customer->id,
            'settlement_cycle_id' => $olderCycle->id,
            'invoice_id' => $oldInvoice->id,
            'currency_code' => 'YER',
            'exchange_rate' => '1.0000',
            'amount_original' => '12000.00',
            'amount_base' => '12000.00',
            'note' => 'تحصيل سابق قبل 3 أيام',
            'device_created_at' => $threeDaysAgo,
            'synced_at' => $threeDaysAgo,
        ]);
        $oldPayment->created_at = $threeDaysAgo;
        $oldPayment->save();

        // Update seeded open cycle #1 opened_at to 2 days ago (severity = 'warning')
        SettlementCycle::query()
            ->where('id', '!=', $olderCycle->id)
            ->where('status', 'open')
            ->update(['opened_at' => $nowAden->copy()->subDays(2)->subHours(1)]);

        // Seed additional active customers with balances to guarantee >5 indebted stores for top 5 + "other_debt_summary" verification
        foreach ([95000.00, 82000.00, 18000.00, 12000.00, 7500.00] as $idx => $balance) {
            Customer::query()->create([
                'client_uuid' => (string) Str::uuid(),
                'name' => 'بقالة اختبار المديونية '.($idx + 1),
                'phone' => '96777999000'.($idx + 1),
                'region_id' => $region->id,
                'address' => 'شارع الاختبار',
                'created_by' => $distributor2->id,
                'credit_limit' => '200000.00',
                'current_balance' => number_format($balance, 2, '.', ''),
                'is_active' => true,
                'device_created_at' => $nowAden,
                'synced_at' => $nowAden,
            ]);
        }

        $res = $this->withToken($token)
            ->getJson('/api/v1/admin/bootstrap')
            ->assertOk()
            ->assertJsonPath('success', true);

        // 1. 7-Day chronological Sales vs. Collections chart
        $sales7d = $res->json('data.charts.sales_vs_collections_7d');
        $this->assertCount(7, $sales7d);
        $this->assertSame($nowAden->copy()->subDays(6)->format('Y-m-d'), $sales7d[0]['date']);
        $this->assertSame($nowAden->format('Y-m-d'), $sales7d[6]['date']);

        $threeDaysAgoBucket = collect($sales7d)->firstWhere('date', $threeDaysAgo->format('Y-m-d'));
        $this->assertNotNull($threeDaysAgoBucket);
        $this->assertEquals(42000.0, (float) $threeDaysAgoBucket['sales_yer']);
        $this->assertEquals(12000.0, (float) $threeDaysAgoBucket['collections_yer']);

        // 2. Debt by region sorted descending with accurate percentages
        $debtByRegion = $res->json('data.charts.debt_by_region');
        $this->assertNotEmpty($debtByRegion);
        $this->assertArrayHasKey('region_id', $debtByRegion[0]);
        $this->assertArrayHasKey('region_name', $debtByRegion[0]);
        $this->assertArrayHasKey('total_debt_yer', $debtByRegion[0]);
        $this->assertArrayHasKey('customers_with_debt_count', $debtByRegion[0]);
        $this->assertArrayHasKey('percentage', $debtByRegion[0]);
        if (count($debtByRegion) > 1) {
            $this->assertGreaterThanOrEqual($debtByRegion[1]['total_debt_yer'], $debtByRegion[0]['total_debt_yer']);
        }
        $pctSum = array_sum(array_column($debtByRegion, 'percentage'));
        $this->assertEqualsWithDelta(100.0, $pctSum, 0.5);

        // 2b. Top 5 indebted customers sorted DESC + other_debt_summary reconciling with total debt
        $topDebtCustomers = $res->json('data.charts.top_debt_customers');
        $otherSummary = $res->json('data.charts.other_debt_summary');
        $this->assertCount(5, $topDebtCustomers);
        $this->assertSame('بقالة اختبار المديونية 1', $topDebtCustomers[0]['customer_name']);
        $this->assertEquals(95000.0, (float) $topDebtCustomers[0]['current_balance']);
        $this->assertSame($region->name, $topDebtCustomers[0]['region_name']);
        $this->assertArrayHasKey('phone', $topDebtCustomers[0]);
        $this->assertArrayHasKey('percentage', $topDebtCustomers[0]);

        for ($i = 0; $i < count($topDebtCustomers) - 1; $i++) {
            $this->assertGreaterThanOrEqual(
                $topDebtCustomers[$i + 1]['current_balance'],
                $topDebtCustomers[$i]['current_balance']
            );
        }

        $this->assertGreaterThan(0, (int) ($otherSummary['customers_count'] ?? 0));
        $this->assertGreaterThan(0.0, (float) ($otherSummary['total_debt_yer'] ?? 0));
        $this->assertGreaterThan(0.0, (float) ($otherSummary['percentage'] ?? 0));

        $topSum = array_sum(array_column($topDebtCustomers, 'current_balance'));
        $totalKpiDebt = (float) $res->json('data.kpis.total_customer_debt_yer');
        $this->assertEqualsWithDelta($totalKpiDebt, $topSum + (float) $otherSummary['total_debt_yer'], 0.05);

        // 3. Longest open cycles sorted oldest opened_at ASC (danger >= 5d first, warning >= 2d second)
        $openCycles = $res->json('data.longest_open_cycles');
        $this->assertCount(2, $openCycles);
        $this->assertSame($olderCycle->id, $openCycles[0]['cycle_id']);
        $this->assertSame('danger', $openCycles[0]['severity']);
        $this->assertGreaterThanOrEqual(6, $openCycles[0]['days_open']);
        $this->assertSame(1, $openCycles[0]['custodies_count']);
        $this->assertSame(1, $openCycles[0]['invoices_count']);
        $this->assertEquals(42000.0, (float) $openCycles[0]['total_sales_yer']);
        $this->assertEquals(12000.0, (float) $openCycles[0]['total_collections_yer']);
        $this->assertSame('warning', $openCycles[1]['severity']);
        $this->assertNotEmpty($openCycles[0]['regions']);
        $this->assertTrue($region->exists);

        // 4. Recent distributor invoices ordered newest-first (id DESC) with line items
        $recentInvoices = $res->json('data.recent_invoices');
        $this->assertNotEmpty($recentInvoices);
        $this->assertSame('INV-HIST-3D', $recentInvoices[0]['invoice_number']);
        $this->assertSame($distributor2->name, $recentInvoices[0]['distributor_name']);
        $this->assertSame($customer->name, $recentInvoices[0]['customer_name']);
        $this->assertSame($customer->region->name, $recentInvoices[0]['region_name']);
        $this->assertEquals(42000.0, (float) $recentInvoices[0]['total_amount']);
        $this->assertEquals(12000.0, (float) $recentInvoices[0]['paid_amount']);
        $this->assertEquals(30000.0, (float) $recentInvoices[0]['remaining_amount']);
        $this->assertSame('partial', $recentInvoices[0]['payment_type']);
        $this->assertSame(1, $recentInvoices[0]['items_count']);
        $this->assertSame($sampleProduct->name, $recentInvoices[0]['items'][0]['product_name']);
        $this->assertSame(3, $recentInvoices[0]['items'][0]['cartons_qty']);
        $this->assertSame(2, $recentInvoices[0]['items'][0]['small_units_qty']);
        $this->assertSame($sampleProduct->small_unit_name, $recentInvoices[0]['items'][0]['small_unit_name']);
        $this->assertEquals(42000.0, (float) $recentInvoices[0]['items'][0]['line_total']);
        for ($i = 0; $i < count($recentInvoices) - 1; $i++) {
            $this->assertGreaterThan($recentInvoices[$i + 1]['id'], $recentInvoices[$i]['id']);
        }
    }

    public function test_admin_regions_crud_toggle_and_client_uuid_idempotency(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-regions')->plainTextToken;

        $clientUuid = (string) Str::uuid();

        $createRes = $this->withToken($token)->postJson('/api/v1/admin/regions', [
            'client_uuid' => $clientUuid,
            'name' => 'غيل باوزير',
            'is_active' => true,
        ])->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'غيل باوزير');

        $regionId = (int) $createRes->json('data.id');

        // Idempotency replay returns 200 with exact same region id
        $this->withToken($token)->postJson('/api/v1/admin/regions', [
            'client_uuid' => $clientUuid,
            'name' => 'غيل باوزير',
        ])->assertOk()
            ->assertJsonPath('data.id', $regionId);

        $this->assertSame(1, Region::query()->where('name', 'غيل باوزير')->count());

        // Update region name
        $this->withToken($token)->putJson("/api/v1/admin/regions/{$regionId}", [
            'name' => 'غيل باوزير المركز',
            'is_active' => true,
        ])->assertOk()
            ->assertJsonPath('data.name', 'غيل باوزير المركز');

        // Toggle region active flag
        $this->withToken($token)->patchJson("/api/v1/admin/regions/{$regionId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('regions', [
            'id' => $regionId,
            'name' => 'غيل باوزير المركز',
            'is_active' => 0,
        ]);

        $this->assertTrue(AuditLog::query()->where('action', 'region_created')->where('entity_id', $regionId)->exists());
    }

    public function test_admin_distributors_crud_route_assignment_toggle_and_device_reset(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-dist')->plainTextToken;

        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $fuwah = Region::query()->where('name', 'فوه')->firstOrFail();
        $shihr = Region::query()->where('name', 'الشحر')->firstOrFail();

        // 1. Create distributor with 9-digit local phone + assigned regions
        $createRes = $this->withToken($adminToken)->postJson('/api/v1/admin/distributors', [
            'client_uuid' => (string) Str::uuid(),
            'name' => 'سالمين باعشن',
            'phone' => '778889900',
            'password' => 'secret123',
            'region_ids' => [$shihr->id],
        ])->assertStatus(201)
            ->assertJsonPath('data.phone', '967778889900')
            ->assertJsonPath('data.phone_local', '778889900');

        $newDistId = (int) $createRes->json('data.id');

        // 2. Sync routes via PUT /distributors/{id}/regions and verify Distributor Bootstrap updates immediately
        $this->withToken($adminToken)->putJson("/api/v1/admin/distributors/{$newDistId}/regions", [
            'region_ids' => [$mukalla->id, $fuwah->id],
        ])->assertOk();

        $newDist = User::query()->findOrFail($newDistId);
        $distToken = $newDist->createToken('JAWAS-NEW-PHONE', ['distributor'])->plainTextToken;
        $newDist->update(['device_id' => 'JAWAS-NEW-PHONE']);

        Auth::forgetGuards();
        $bootRes = $this->withToken($distToken)
            ->getJson('/api/v1/distributor/bootstrap')
            ->assertOk();

        $assignedIds = collect($bootRes->json('data.regions'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$mukalla->id, $fuwah->id], $assignedIds);

        // 3. Reset device clears device_id, revokes all Sanctum tokens, and logs AuditLog
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->postJson("/api/v1/admin/distributors/{$newDistId}/reset-device")
            ->assertOk()
            ->assertJsonPath('data.has_device_lock', false);

        $newDist->refresh();
        $this->assertNull($newDist->device_id);
        $this->assertSame(0, $newDist->tokens()->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'distributor_device_reset',
            'entity_type' => 'User',
            'entity_id' => $newDistId,
        ]);

        // 4. Toggle distributor inactive revokes active tokens immediately
        $freshDistToken = $newDist->createToken('relogin-phone', ['distributor'])->plainTextToken;
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->patchJson("/api/v1/admin/distributors/{$newDistId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertSame(0, $newDist->tokens()->count());

        Auth::forgetGuards();
        $this->withToken($freshDistToken)
            ->getJson('/api/v1/distributor/bootstrap')
            ->assertStatus(401);
    }

    public function test_admin_offline_batch_sync_creates_chained_region_and_distributor_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-sync')->plainTextToken;

        $ahmed = User::query()->where('phone', '967770000002')->firstOrFail();

        $regionUuid = (string) Str::uuid();
        $distUuid = (string) Str::uuid();
        $resetUuid = (string) Str::uuid();

        $batchPayload = [
            'include_bootstrap' => true,
            'operations' => [
                [
                    'client_uuid' => $regionUuid,
                    'action_type' => 'region.create',
                    'payload' => [
                        'name' => 'بروم ميفع',
                        'is_active' => true,
                    ],
                ],
                [
                    'client_uuid' => $distUuid,
                    'action_type' => 'distributor.create',
                    'payload' => [
                        'name' => 'موزع بروم الأوفلاين',
                        'phone' => '775551122',
                        'password' => 'pass1234',
                        'region_ids' => [],
                        'region_client_uuid' => $regionUuid,
                    ],
                ],
                [
                    'client_uuid' => $resetUuid,
                    'action_type' => 'distributor.reset_device',
                    'payload' => [
                        'distributor_id' => $ahmed->id,
                    ],
                ],
            ],
        ];

        $syncRes = $this->withToken($token)
            ->postJson('/api/v1/admin/sync', $batchPayload)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.synced', 3)
            ->assertJsonPath('data.summary.duplicate', 0)
            ->assertJsonPath('data.summary.failed', 0)
            ->assertJsonStructure(['data' => ['summary', 'results', 'synced_at', 'bootstrap']]);

        $newRegion = Region::query()->where('name', 'بروم ميفع')->first();
        $newDist = User::query()->where('phone', '967775551122')->first();
        $this->assertNotNull($newRegion);
        $this->assertNotNull($newDist);
        $this->assertEquals([$newRegion->id], $newDist->assignedRegionIds());
        $this->assertNull($ahmed->fresh()->device_id);
        $this->assertSame(3, AdminSyncLog::query()->count());

        // Exact replay must mark all 3 as duplicate with zero double execution
        $this->withToken($token)
            ->postJson('/api/v1/admin/sync', $batchPayload)
            ->assertOk()
            ->assertJsonPath('data.summary.synced', 0)
            ->assertJsonPath('data.summary.duplicate', 3)
            ->assertJsonPath('data.summary.failed', 0);

        $this->assertSame(1, Region::query()->where('name', 'بروم ميفع')->count());
        $this->assertSame(1, User::query()->where('phone', '967775551122')->count());
        $this->assertNotNull($syncRes->json('data.bootstrap'));
    }

    public function test_admin_pwa_shell_manifest_sw_icons_and_cache_isolation(): void
    {
        $this->assertDirectoryDoesNotExist(public_path('admin'));
        $this->assertFileExists(public_path('assets/css/distributor.css'));
        $this->assertFileExists(public_path('assets/css/admin.css'));
        $this->assertFileExists(public_path('assets/css/admin-overrides.css'));
        $this->assertFileExists(public_path('js/jawas-admin-api.js'));
        $this->assertFileExists(public_path('js/jawas-admin-offline.js'));
        $this->assertFileExists(public_path('js/jawas-admin-app.js'));
        $adminAppJs = (string) file_get_contents(public_path('js/jawas-admin-app.js'));

        // 1. /admin HTML shell (TailAdmin executive layout, 4-KPI row, offline SVG charts, longest open cycles, profile-only logout)
        $shellRes = $this->get('/admin')
            ->assertOk()
            ->assertSee('/admin/manifest.json', false)
            ->assertSee('/admin/sw.js', false)
            ->assertSee('jawas-admin-offline.js', false)
            ->assertSee('jawas-admin-api.js', false)
            ->assertSee('assets/css/admin.css', false)
            ->assertSee('assets/css/admin-overrides.css?v=24', false)
            ->assertSee('js/jawas-admin-app.js?v=24', false)
            ->assertSee('assets/js/alpine.min.js', false)
            ->assertSee('ta-top-loader', false)
            ->assertSee('ta-sidebar', false)
            ->assertSee('xl:grid-cols-4', false)
            ->assertSee('دورات التصفية المفتوحة', false)
            ->assertSee('حركة المبيعات مقابل التحصيلات (آخر 7 أيام)', false)
            ->assertSee('أكثر البقالات مديونية', false)
            ->assertSee('أعلى البقالات رصيداً قائماً (عليه)', false)
            ->assertSee('أطول دورات التصفية المفتوحة (موزعون بانتظار التصفية)', false)
            ->assertSee('ملف الموزع', false)
            ->assertSee('notificationsOpen', false)
            ->assertSee('unreadInvoicesCount', false)
            ->assertSee('فواتير الموزعين', false)
            ->assertSee('تحديد كمقروء', false)
            ->assertSee('تحديث الفواتير الآن', false)
            ->assertSee('لا توجد فواتير صادرة من الموزعين حتى الآن', false)
            ->assertSee('selectedNotificationInvoice', false)
            ->assertSee('تفاصيل الفاتورة', false)
            ->assertSee('toggleDarkMode()', false)
            ->assertSee('تبديل المظهر', false)
            ->assertSee('profileMenuOpen', false)
            ->assertSee('مدير النظام', false)
            ->assertSee('submitLogout()', false)
            ->assertSee('تسجيل الخروج', false)
            ->assertDontSee('Direct 1-Click Logout Icon Button', false)
            ->assertDontSee('@vite', false);

        $this->assertStringContainsString('jawas_admin_last_seen_invoice_id', $adminAppJs);
        $this->assertStringContainsString('bellAlertCount', $adminAppJs);

        // Ensure logout action lives ONLY inside the profile dropdown (no standalone duplicate button)
        $shellHtml = (string) $shellRes->getContent();
        $this->assertSame(1, substr_count($shellHtml, 'submitLogout()'));

        // Ensure the Bell dropdown itself displays distributor invoices only (not audit logs)
        $bellStart = strpos($shellHtml, 'aria-label="فواتير الموزعين"');
        $bellEnd = strpos($shellHtml, 'profileMenuOpen = !profileMenuOpen');
        $this->assertNotFalse($bellStart);
        $this->assertNotFalse($bellEnd);
        $this->assertLessThan($bellEnd, $bellStart);
        $bellFragment = substr($shellHtml, $bellStart, $bellEnd - $bellStart);
        $this->assertStringContainsString('فواتير الموزعين', $bellFragment);
        $this->assertStringContainsString('recentInvoices', $bellFragment);
        $this->assertStringNotContainsString('recentActivity', $bellFragment);

        $overrideCss = (string) file_get_contents(public_path('assets/css/admin-overrides.css'));
        $this->assertStringContainsString('--ta-body-bg: #F1F5F9', $overrideCss);
        $this->assertStringContainsString('--ta-surface: #FFFFFF', $overrideCss);
        $this->assertStringContainsString('--ta-body-bg: #1A222C', $overrideCss);
        $this->assertStringContainsString('--ta-surface: #24303F', $overrideCss);
        $this->assertStringContainsString('.ta-sidebar', $overrideCss);
        $this->assertStringContainsString('.ta-nav-active', $overrideCss);
        $this->assertStringContainsString('tabular-nums', $overrideCss);

        // 2. /admin/manifest.json + valid icon PNGs on disk
        $manifestRes = $this->get('/admin/manifest.json')->assertOk();
        $manifest = $manifestRes->json();
        $this->assertSame('/admin', $manifest['id'] ?? null);
        $this->assertSame('جواس الإدارة', $manifest['name'] ?? null);
        $this->assertSame('/admin', $manifest['start_url'] ?? null);
        $this->assertSame('/admin/', $manifest['scope'] ?? null);
        $this->assertSame('rtl', $manifest['dir'] ?? null);

        foreach ($manifest['icons'] ?? [] as $icon) {
            $relPath = ltrim((string) ($icon['src'] ?? ''), '/');
            $fullPath = public_path($relPath);
            $this->assertFileExists($fullPath);
            $dim = @getimagesize($fullPath);
            $this->assertIsArray($dim);
        }

        // 3. /admin/sw.js headers & isolated cache scope
        $swRes = $this->get('/admin/sw.js')->assertOk();
        $this->assertStringContainsString('javascript', (string) $swRes->headers->get('Content-Type'));
        $this->assertSame('/admin/', $swRes->headers->get('Service-Worker-Allowed'));
        $this->assertStringContainsString('no-cache', (string) $swRes->headers->get('Cache-Control'));

        $swBody = (string) $swRes->getContent();
        $this->assertStringContainsString('jawas-admin-pwa-v24', $swBody);
        $this->assertStringContainsString("key.startsWith('jawas-admin-pwa-')", $swBody);
        $this->assertStringNotContainsString('jawas-distributor-pwa-', $swBody);

        // 4. Separate IndexedDB database for Admin vs Distributor + offline charts/cycles normalization
        $adminOfflineJs = (string) file_get_contents(public_path('js/jawas-admin-offline.js'));
        $this->assertStringContainsString('jawas_admin_db_v1', $adminOfflineJs);
        $this->assertStringContainsString('sales_vs_collections_7d', $adminOfflineJs);
        $this->assertStringContainsString('top_debt_customers', $adminOfflineJs);
        $this->assertStringContainsString('other_debt_summary', $adminOfflineJs);
        $this->assertStringContainsString('longest_open_cycles', $adminOfflineJs);
        $this->assertStringContainsString('recent_invoices', $adminOfflineJs);
    }
}
