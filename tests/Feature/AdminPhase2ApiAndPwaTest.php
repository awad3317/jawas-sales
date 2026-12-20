<?php

namespace Tests\Feature;

use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\ExchangeRateLog;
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

class AdminPhase2ApiAndPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bootstrap_includes_products_currencies_and_settlement_cycles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-b2-bootstrap')->plainTextToken;

        $res = $this->withToken($token)
            ->getJson('/api/v1/admin/bootstrap')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'categories',
                    'products' => [
                        '*' => [
                            'id',
                            'name',
                            'sku',
                            'small_unit_name',
                            'units_per_carton',
                            'carton_price',
                            'small_unit_price',
                            'is_active',
                            'has_clearance',
                        ],
                    ],
                    'currencies' => [
                        '*' => [
                            'id',
                            'code',
                            'name_ar',
                            'symbol',
                            'is_base',
                            'exchange_rate',
                            'is_active',
                        ],
                    ],
                    'settlement_cycles' => [
                        '*' => [
                            'id',
                            'distributor_id',
                            'distributor_name',
                            'regions',
                            'status',
                            'opened_at',
                            'days_open',
                            'hours_open',
                            'custodies_count',
                            'unmatched_custodies_count',
                            'invoices_count',
                            'total_sales_yer',
                            'total_collections_yer',
                            'expected_cash_yer',
                        ],
                    ],
                ],
            ]);

        $this->assertNotEmpty($res->json('data.products'));
        $this->assertCount(3, $res->json('data.currencies'));
        $this->assertNotEmpty($res->json('data.settlement_cycles'));
    }

    public function test_admin_products_crud_clearance_toggle_and_idempotency(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-products')->plainTextToken;
        $category = Category::query()->firstOrFail();

        $clientUuid = (string) Str::uuid();

        // 1. Create product with clearance discount -> 201
        $createRes = $this->withToken($token)
            ->postJson('/api/v1/admin/products', [
                'client_uuid' => $clientUuid,
                'category_id' => $category->id,
                'sku' => 'JWS-TEST-100',
                'name' => 'شوكولاتة باونتي تجربة',
                'small_unit_name' => 'حبة',
                'units_per_carton' => 24,
                'carton_price' => 7200,
                'small_unit_price' => 350,
                'is_active' => true,
                'has_clearance' => true,
                'clearance_carton_price' => 6000,
                'clearance_max_cartons' => 5,
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sku', 'JWS-TEST-100')
            ->assertJsonPath('data.has_clearance', true)
            ->assertJsonPath('data.clearance_carton_price', '6000.00');

        $productId = (int) $createRes->json('data.id');

        // 2. Idempotent replay with same client_uuid -> 200 & single row
        $this->withToken($token)
            ->postJson('/api/v1/admin/products', [
                'client_uuid' => $clientUuid,
                'sku' => 'JWS-TEST-100',
                'name' => 'شوكولاتة باونتي تجربة',
                'units_per_carton' => 24,
                'carton_price' => 7200,
                'small_unit_price' => 350,
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $productId);

        $this->assertSame(1, Product::query()->where('sku', 'JWS-TEST-100')->count());

        // 3. Reject invalid pricing & clearance >= carton_price cleanly via ApiResponseClass
        $this->withToken($token)
            ->postJson('/api/v1/admin/products', [
                'name' => 'منتج بسعر خطأ',
                'units_per_carton' => 12,
                'carton_price' => 4000,
                'small_unit_price' => 400,
                'has_clearance' => true,
                'clearance_carton_price' => 4500,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors']);

        // 4. Update pricing & deactivate clearance -> AuditLog records diff
        $this->withToken($token)
            ->putJson("/api/v1/admin/products/{$productId}", [
                'sku' => 'JWS-TEST-100',
                'name' => 'شوكولاتة باونتي محدثة',
                'small_unit_name' => 'باكت',
                'units_per_carton' => 20,
                'carton_price' => 6800,
                'small_unit_price' => 380,
                'has_clearance' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'شوكولاتة باونتي محدثة')
            ->assertJsonPath('data.carton_price', '6800.00')
            ->assertJsonPath('data.has_clearance', false);

        // 5. Toggle active status
        $this->withToken($token)
            ->patchJson("/api/v1/admin/products/{$productId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'product_created',
            'entity_type' => 'Product',
            'entity_id' => $productId,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'product_updated',
            'entity_type' => 'Product',
            'entity_id' => $productId,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'product_toggled',
            'entity_type' => 'Product',
            'entity_id' => $productId,
        ]);
    }

    public function test_admin_currencies_update_protects_base_yer_and_logs_rate_changes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-currencies')->plainTextToken;
        $initialVersion = Currency::ratesVersion();

        // 1. Update SAR rate -> 200, updates rate, ExchangeRateLog, and AuditLog
        $this->withToken($token)
            ->putJson('/api/v1/admin/currencies/SAR', [
                'exchange_rate' => 545.5,
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'SAR')
            ->assertJsonPath('data.exchange_rate', '545.5000');

        $this->assertGreaterThan($initialVersion, Currency::ratesVersion());
        $this->assertDatabaseHas('exchange_rate_logs', [
            'currency_code' => 'SAR',
            'new_rate' => '545.5000',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'currency_updated',
            'entity_type' => 'Currency',
        ]);

        // 2. Reject <= 0 exchange rate
        $this->withToken($token)
            ->putJson('/api/v1/admin/currencies/USD', [
                'exchange_rate' => 0,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // 3. Reject changing base currency YER away from 1 or deactivating YER
        $this->withToken($token)
            ->putJson('/api/v1/admin/currencies/YER', [
                'exchange_rate' => 2,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->withToken($token)
            ->putJson('/api/v1/admin/currencies/YER', [
                'exchange_rate' => 1,
                'is_active' => false,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_admin_settlement_cycle_lifecycle_custody_audit_and_online_closure(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-cycles')->plainTextToken;

        // سعيد العمودي has NO open cycle in DatabaseSeeder
        $saeed = User::query()->where('phone', '967770000003')->firstOrFail();
        $saeed->update(['device_id' => 'RUNNER-SAEED-01']);

        // 1. Admin opens settlement cycle for سعيد العمودي -> 201
        $openRes = $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', [
                'distributor_id' => $saeed->id,
                'notes' => 'دورة الشحر الصباحية',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.distributor_id', $saeed->id);

        $cycleId = (int) $openRes->json('data.id');

        // 2. Duplicate open cycle for same distributor must return 422
        $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', [
                'distributor_id' => $saeed->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // 3. Now Distributor 2 can immediately receive a custody & issue an invoice in this cycle
        $saeedToken = $saeed->createToken('saeed-field', ['distributor'])->plainTextToken;
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $photo = UploadedFile::fake()->image('custody_saeed.png', 300, 300);

        Auth::forgetGuards();
        $custodyRes = $this->withToken($saeedToken)
            ->post('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'SAEED-771',
                'paper_invoice_total' => '17400.00', // Exact: 3 cartons * 5800
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo' => $photo,
                'items' => [
                    ['product_id' => $ulker->id, 'cartons_qty' => 3, 'small_units_qty' => 0],
                ],
            ], ['Accept' => 'application/json'])
            ->assertStatus(201)
            ->assertJsonPath('success', true);

        $custodyId = (int) $custodyRes->json('data.id');

        // Create a store in سعيد's region (الشحر) & issue a cash+credit partial invoice
        $shihrRegionId = $saeed->assignedRegionIds()[0];
        $shihrStore = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة ميناء الشحر',
            'phone' => '967778889900',
            'region_id' => $shihrRegionId,
            'address' => 'حي الميناء',
            'created_by' => $saeed->id,
            'credit_limit' => '100000.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
            'synced_at' => now('Asia/Aden'),
        ]);

        // Sell 2 cartons (2 * 5800 = 11,600 YER), pay 6,600 YER immediately -> 5,000 remaining credit, 1 carton left in van
        $this->withToken($saeedToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $shihrStore->id,
                'currency_code' => 'YER',
                'exchange_rate' => '1.0000',
                'paid_amount' => 6600,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [
                    [
                        'product_id' => $ulker->id,
                        'cartons_qty' => 2,
                        'small_units_qty' => 0,
                        'apply_clearance' => false,
                    ],
                ],
            ])
            ->assertStatus(201);

        // 4. Admin views Cycle Audit Detail (GET /api/v1/admin/cycles/{cycle}) & Custody Photo
        Auth::forgetGuards();
        $detailRes = $this->withToken($adminToken)
            ->getJson("/api/v1/admin/cycles/{$cycleId}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.cycle.id', $cycleId)
            ->assertJsonPath('data.custodies.0.paper_invoice_number', 'SAEED-771')
            ->assertJsonPath('data.custodies.0.is_matched', true)
            ->assertJsonPath('data.van_stocks.0.cartons_qty', 1)
            ->assertJsonPath('data.van_stocks.0.small_units_qty', 0);

        $this->assertEquals(11600.0, (float) $detailRes->json('data.financial_summary.total_sales_yer'));
        $this->assertEquals(6600.0, (float) $detailRes->json('data.financial_summary.expected_cash_yer'));
        $this->assertEquals(5000.0, (float) $detailRes->json('data.financial_summary.credit_sales_yer'));

        $this->withToken($adminToken)
            ->get("/api/v1/admin/custodies/{$custodyId}/photo")
            ->assertOk();

        // 5. Admin settles & closes cycle with 600 YER shortage (actual 6,000 vs expected 6,600)
        $closeRes = $this->withToken($adminToken)
            ->postJson("/api/v1/admin/cycles/{$cycleId}/close", [
                'actual_cash_yer' => 6000,
                'remaining_stock_action' => 'return_to_warehouse',
                'notes' => 'تم التسوية مع تسجيل عجز 600 ر.ي وإرجاع 1 كرتون',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.cycle.status', 'closed');

        $this->assertEquals(6600.0, (float) $closeRes->json('data.cycle.expected_cash_yer'));
        $this->assertEquals(6000.0, (float) $closeRes->json('data.cycle.actual_cash_yer'));
        $this->assertEquals(-600.0, (float) $closeRes->json('data.cycle.cash_variance_yer'));

        // Van stock is zeroed out cleanly and carryover movement recorded so next cycle starts fresh
        $remainingVan = VanStock::query()
            ->where('distributor_id', $saeed->id)
            ->where('product_id', $ulker->id)
            ->firstOrFail();
        $this->assertSame(0, (int) $remainingVan->quantity_base_units);

        $this->assertDatabaseHas('stock_movements', [
            'settlement_cycle_id' => $cycleId,
            'movement_type' => 'return_in',
            'reference_type' => 'settlement_cycle_return',
            'reference_id' => $cycleId,
            'balance_after' => 0,
        ]);

        // AuditLog flagged cash variance as red flag
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'cycle_closed',
            'entity_type' => 'SettlementCycle',
            'entity_id' => $cycleId,
            'is_red_flag' => true,
        ]);

        // 6. Re-closing an already closed cycle must return 422
        $this->withToken($adminToken)
            ->postJson("/api/v1/admin/cycles/{$cycleId}/close", [
                'actual_cash_yer' => 6000,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_admin_sync_handles_batch2_mutations_idempotently_and_blocks_offline_cycle_close(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-sync-b2')->plainTextToken;

        $saeed = User::query()->where('phone', '967770000003')->firstOrFail();

        $prodCreateUuid = (string) Str::uuid();
        $prodUpdateUuid = (string) Str::uuid();
        $currUpdateUuid = (string) Str::uuid();
        $cycleOpenUuid = (string) Str::uuid();

        $batchPayload = [
            'include_bootstrap' => true,
            'operations' => [
                [
                    'client_uuid' => $prodCreateUuid,
                    'action_type' => 'product.create',
                    'payload' => [
                        'sku' => 'OFF-PRD-01',
                        'name' => 'منتج أوفلاين متزامن',
                        'units_per_carton' => 10,
                        'carton_price' => 3000,
                        'small_unit_price' => 350,
                    ],
                ],
                [
                    'client_uuid' => $prodUpdateUuid,
                    'action_type' => 'product.update',
                    'payload' => [
                        'product_client_uuid' => $prodCreateUuid,
                        'name' => 'منتج أوفلاين معدل',
                        'units_per_carton' => 10,
                        'carton_price' => 3200,
                        'small_unit_price' => 360,
                    ],
                ],
                [
                    'client_uuid' => $currUpdateUuid,
                    'action_type' => 'currency.update',
                    'payload' => [
                        'code' => 'USD',
                        'exchange_rate' => 2050,
                        'is_active' => true,
                    ],
                ],
                [
                    'client_uuid' => $cycleOpenUuid,
                    'action_type' => 'cycle.open',
                    'payload' => [
                        'distributor_id' => $saeed->id,
                        'notes' => 'فتح دورة أوفلاين',
                    ],
                ],
            ],
        ];

        // 1. First sync executes all 4 cleanly
        $this->withToken($token)
            ->postJson('/api/v1/admin/sync', $batchPayload)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.synced', 4)
            ->assertJsonPath('data.summary.duplicate', 0)
            ->assertJsonPath('data.summary.failed', 0);

        $this->assertDatabaseHas('products', [
            'sku' => 'OFF-PRD-01',
            'name' => 'منتج أوفلاين معدل',
            'carton_price' => '3200.00',
        ]);
        $this->assertDatabaseHas('currencies', [
            'code' => 'USD',
            'exchange_rate' => '2050.0000',
        ]);
        $this->assertTrue(SettlementCycle::query()->where('distributor_id', $saeed->id)->where('status', 'open')->exists());
        $this->assertSame(4, AdminSyncLog::query()->count());

        // 2. Replay exact batch -> all 4 marked duplicate
        $this->withToken($token)
            ->postJson('/api/v1/admin/sync', $batchPayload)
            ->assertOk()
            ->assertJsonPath('data.summary.synced', 0)
            ->assertJsonPath('data.summary.duplicate', 4)
            ->assertJsonPath('data.summary.failed', 0);

        // 3. Attempting cycle.close via /sync MUST fail with online-only guard
        $this->withToken($token)
            ->postJson('/api/v1/admin/sync', [
                'include_bootstrap' => false,
                'operations' => [
                    [
                        'client_uuid' => (string) Str::uuid(),
                        'action_type' => 'cycle.close',
                        'payload' => ['actual_cash_yer' => 0],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.summary.failed', 1)
            ->assertJsonPath('data.results.0.status', 'failed');
    }

    public function test_admin_batch2_pwa_views_navigation_modals_and_sw_version(): void
    {
        $shellRes = $this->get('/admin')
            ->assertOk()
            ->assertSee('assets/css/admin-overrides.css?v=27', false)
            ->assertSee('js/jawas-admin-app.js?v=27', false)
            ->assertSee('المنتجات والأسعار', false)
            ->assertSee('العملات وأسعار الصرف', false)
            ->assertSee('الدورات والعُهد', false)
            ->assertSee('فتح دورة جديدة لموزع', false)
            ->assertSee('اعتماد التصفية وإغلاق الدورة', false)
            ->assertSee('عرض صورة الفاتورة الورقية', false)
            ->assertSee('تحديث سعر الصرف', false)
            ->assertSee('بدون خط سير', false)
            ->assertSee('openCycleDistributorMissingRoute', false)
            ->assertSee('لا يمكن فتح دورة لهذا الموزع قبل تعيين خط سير (منطقة) له أولاً.', false)
            ->assertDontSee('المنتجات والعُهد', false);

        $adminAppJs = (string) file_get_contents(public_path('js/jawas-admin-app.js'));
        $this->assertStringContainsString('تفاصيل وتصفية الدورة', $adminAppJs);

        $this->assertNotEmpty($shellRes->getContent());

        $swRes = $this->get('/admin/sw.js')->assertOk();
        $this->assertStringContainsString('jawas-admin-pwa-v27', (string) $swRes->getContent());

        $offlineJs = (string) file_get_contents(public_path('js/jawas-admin-offline.js'));
        $this->assertStringContainsString('products', $offlineJs);
        $this->assertStringContainsString('currencies', $offlineJs);
        $this->assertStringContainsString('settlement_cycles', $offlineJs);

        $auditLogCount = AuditLog::query()->count();
        $this->assertGreaterThanOrEqual(0, $auditLogCount);
        $this->assertSame(0, StockMovement::query()->count());
    }

    public function test_distributor_route_guardrail_allows_unassigned_creation_blocks_cycle_without_active_region_and_unlocks_on_assignment(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var User $admin */
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-route-guard')->plainTextToken;

        // 1. Creating a distributor with empty region_ids MUST still succeed
        $createRes = $this->withToken($adminToken)
            ->postJson('/api/v1/admin/distributors', [
                'client_uuid' => (string) Str::uuid(),
                'name' => 'موزع مرن بدون خط سير',
                'phone' => '775554433',
                'password' => 'secret123',
                'is_active' => true,
                'region_ids' => [],
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.assigned_regions', []);

        $distributorId = (int) $createRes->json('data.id');

        // 2. Attempting to open a cycle with zero assigned regions -> 422
        $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', [
                'distributor_id' => $distributorId,
                'notes' => 'محاولة قبل تعيين الخط',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'لا يمكن فتح دورة لهذا الموزع قبل تعيين خط سير (منطقة) له أولاً.')
            ->assertJsonStructure(['success', 'message', 'errors' => ['distributor_id']]);

        // 3. Offline sync cycle.open for unassigned distributor -> failed result with exact message
        $this->withToken($adminToken)
            ->postJson('/api/v1/admin/sync', [
                'include_bootstrap' => false,
                'operations' => [
                    [
                        'client_uuid' => (string) Str::uuid(),
                        'action_type' => 'cycle.open',
                        'payload' => [
                            'distributor_id' => $distributorId,
                        ],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.summary.failed', 1)
            ->assertJsonPath('data.results.0.status', 'failed')
            ->assertJsonPath('data.results.0.message', 'لا يمكن فتح دورة لهذا الموزع قبل تعيين خط سير (منطقة) له أولاً.');

        // 4. Assigning only an INACTIVE region still blocks opening a cycle -> 422
        $inactiveRegion = Region::query()->create([
            'name' => 'منطقة موقوفة للاختبار',
            'is_active' => false,
        ]);
        $this->withToken($adminToken)
            ->putJson("/api/v1/admin/distributors/{$distributorId}", [
                'name' => 'موزع مرن بدون خط سير',
                'phone' => '775554433',
                'is_active' => true,
                'region_ids' => [$inactiveRegion->id],
            ])
            ->assertOk();

        $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', [
                'distributor_id' => $distributorId,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'لا يمكن فتح دورة لهذا الموزع قبل تعيين خط سير (منطقة) له أولاً.');

        // 5. Assigning an ACTIVE region immediately allows opening the settlement cycle -> 201
        $activeRegion = Region::query()->where('is_active', true)->orderBy('id')->firstOrFail();
        $this->withToken($adminToken)
            ->putJson("/api/v1/admin/distributors/{$distributorId}", [
                'name' => 'موزع مرن بدون خط سير',
                'phone' => '775554433',
                'is_active' => true,
                'region_ids' => [$activeRegion->id],
            ])
            ->assertOk();

        $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', [
                'distributor_id' => $distributorId,
                'notes' => 'دورة بعد تعيين المنطقة النشطة',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.distributor_id', $distributorId);
    }
}
