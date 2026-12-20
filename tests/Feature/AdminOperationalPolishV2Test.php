<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DistributorProductClearance;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RealisticCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminOperationalPolishV2Test extends TestCase
{
    use RefreshDatabase;

    public function test_cycle_attribution_and_full_page_cycle_details_endpoint_and_shell(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        /** @var User $admin1 */
        $admin1 = User::query()->where('role', 'admin')->firstOrFail();

        /** @var User $admin2 */
        $admin2 = User::query()->create([
            'name' => 'أحمد المشرف',
            'phone' => '967770099881',
            'email' => 'supervisor@jawas-sales.local',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $region = Region::query()->firstOrFail();
        $product = Product::query()->where('is_active', true)->orderBy('id')->firstOrFail();

        /** @var User $distributor */
        $distributor = User::query()->create([
            'name' => 'موزع اختبار الدورات',
            'phone' => '967770099882',
            'email' => 'dist-attr@jawas-sales.local',
            'password' => Hash::make('password'),
            'role' => 'distributor',
            'region_id' => $region->id,
            'is_active' => true,
        ]);
        $distributor->assignedRegions()->sync([$region->id]);

        /** @var Customer $customer */
        $customer = Customer::query()->where('region_id', $region->id)->firstOrFail();

        Sanctum::actingAs($admin1);
        $openRes = $this->postJson('/api/v1/admin/cycles/open', [
            'distributor_id' => $distributor->id,
            'notes' => 'دورة صباحية مع توثيق المسؤول',
        ])->assertCreated();

        $cycleId = (int) $openRes->json('data.id');
        $openRes->assertJsonPath('data.opened_by_name', $admin1->name);

        $this->assertDatabaseHas('settlement_cycles', [
            'id' => $cycleId,
            'opened_by' => $admin1->id,
            'closed_by' => null,
        ]);

        // Distributor receives custody, issues an invoice, and records a payment
        Sanctum::actingAs($distributor);
        $tinyPng = 'data:image/png;base64,'.base64_encode(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

        $this->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => '8812',
            'paper_invoice_total' => (float) $product->carton_price * 2,
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'paper_photo_base64' => $tinyPng,
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 2,
                    'small_units_qty' => 0,
                ],
            ],
        ])->assertCreated();

        $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'paid_amount' => 1000,
            'currency_code' => 'YER',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 1,
                    'small_units_qty' => 0,
                ],
            ],
        ])->assertCreated();

        $this->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 500,
            'currency_code' => 'YER',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
        ])->assertCreated();

        // Admin inspects full-page cycle details
        Sanctum::actingAs($admin1);
        $detailRes = $this->getJson("/api/v1/admin/cycles/{$cycleId}")
            ->assertOk()
            ->assertJsonPath('data.cycle.opened_by_name', $admin1->name)
            ->assertJsonPath('data.cycle.closed_by_name', null);

        $this->assertCount(1, $detailRes->json('data.custodies'));
        $this->assertCount(1, $detailRes->json('data.invoices'));
        $this->assertGreaterThanOrEqual(1, count($detailRes->json('data.payments')));
        $this->assertCount(1, $detailRes->json('data.remaining_stock'));

        // Admin 2 closes the cycle and takes closed_by attribution
        Sanctum::actingAs($admin2);
        $closeRes = $this->postJson("/api/v1/admin/cycles/{$cycleId}/close", [
            'actual_cash_yer' => 1500,
            'remaining_stock_action' => 'return_to_warehouse',
            'notes' => 'تم الجرد والتسليم بالكامل',
        ])->assertOk();

        $closeRes
            ->assertJsonPath('data.cycle.opened_by_name', $admin1->name)
            ->assertJsonPath('data.cycle.closed_by_name', $admin2->name);

        $this->assertDatabaseHas('settlement_cycles', [
            'id' => $cycleId,
            'opened_by' => $admin1->id,
            'closed_by' => $admin2->id,
        ]);

        // Admin bootstrap cycles array also carries opened_by_name & closed_by_name
        $bootRes = $this->getJson('/api/v1/admin/bootstrap')->assertOk();
        $bootCycle = collect($bootRes->json('data.settlement_cycles'))->firstWhere('id', $cycleId);
        $this->assertNotNull($bootCycle);
        $this->assertSame($admin1->name, $bootCycle['opened_by_name']);
        $this->assertSame($admin2->name, $bootCycle['closed_by_name']);

        // Admin SPA shell uses dedicated cycle-details page rather than modal overlay
        $this->get('/admin')
            ->assertOk()
            ->assertSee("activeTab === 'cycle-details'", false)
            ->assertSee('فُتحت بواسطة', false)
            ->assertSee('أُغلقت بواسطة', false)
            ->assertDontSee('cycleAuditModalOpen', false);
    }

    public function test_distributor_specific_clearance_enforces_isolation_cap_and_sync(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var User $admin */
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $distributors = User::query()->where('role', 'distributor')->orderBy('id')->take(2)->get();
        $dist1 = $distributors[0];
        $dist2 = $distributors[1];

        // Ensure both distributors have active open cycles
        foreach ([$dist1, $dist2] as $dist) {
            if (! SettlementCycle::query()->where('distributor_id', $dist->id)->where('status', 'open')->exists()) {
                SettlementCycle::query()->create([
                    'distributor_id' => $dist->id,
                    'opened_by' => $admin->id,
                    'status' => 'open',
                    'opened_at' => now('Asia/Aden'),
                ]);
            }
        }

        // Create a fresh clean product without global clearance discounts
        $category = Category::query()->firstOrFail();
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'TEST-DCLR-01',
            'name' => 'منتج تصفية موزع اختباري',
            'major_unit_name' => 'شدة',
            'large_unit_name' => 'شدة',
            'small_unit_name' => 'علبة',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'carton_price' => '4000.00',
            'small_unit_price' => '360.00',
            'currency_code' => 'YER',
            'is_active' => true,
        ]);

        // Load 5 cartons (60 base units) into both vans
        foreach ([$dist1, $dist2] as $dist) {
            VanStock::query()->updateOrCreate(
                ['distributor_id' => $dist->id, 'product_id' => $product->id],
                ['quantity_base_units' => 60]
            );
        }

        // Exceeds van stock cap (6 > 5) must fail with 422
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/admin/distributors/{$dist1->id}/clearances", [
            'product_id' => $product->id,
            'clearance_price' => 2500,
            'max_cartons' => 6,
            'reason' => 'عرض تصفية زائد عن المخزون',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Price >= standard carton_price must fail with 422
        $this->postJson("/api/v1/admin/distributors/{$dist1->id}/clearances", [
            'product_id' => $product->id,
            'clearance_price' => 4200,
            'max_cartons' => 3,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Valid clearance for dist1 only (max 3 major units at 2500 YER)
        $clrRes = $this->postJson("/api/v1/admin/distributors/{$dist1->id}/clearances", [
            'product_id' => $product->id,
            'clearance_price' => 2500,
            'max_cartons' => 3,
            'reason' => 'كراتين تالفة خارجياً',
        ])->assertCreated()
            ->assertJsonPath('data.clearance_price', '2500.00')
            ->assertJsonPath('data.max_cartons', 3)
            ->assertJsonPath('data.remaining_cartons', 3);

        $clearanceId = (int) $clrRes->json('data.id');

        // Dist1 bootstrap shows effective clearance; dist2 bootstrap does NOT see it
        Sanctum::actingAs($dist1);
        $boot1 = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $pBoot1 = collect($boot1->json('data.products'))->firstWhere('id', $product->id);
        $this->assertTrue((bool) ($pBoot1['effective_is_clearance_active'] ?? false));
        $this->assertSame('2500.00', $pBoot1['effective_clearance_carton_price']);
        $this->assertSame('distributor', $pBoot1['clearance_scope']);
        $this->assertSame(3, $pBoot1['clearance_max_cartons']);
        $this->assertSame(3, $pBoot1['clearance_remaining_cartons']);
        $this->assertSame('كراتين تالفة خارجياً', $pBoot1['clearance_reason']);

        Sanctum::actingAs($dist2);
        $boot2 = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $pBoot2 = collect($boot2->json('data.products'))->firstWhere('id', $product->id);
        $this->assertFalse((bool) ($pBoot2['effective_is_clearance_active'] ?? true));
        $this->assertNull($pBoot2['effective_clearance_carton_price']);

        // Dist2 cannot use clearance
        $customer2 = Customer::query()->forDistributorRoute($dist2)->firstOrFail();
        $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer2->id,
            'paid_amount' => 0,
            'currency_code' => 'YER',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 1,
                    'small_units_qty' => 0,
                    'apply_clearance' => true,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Dist1 cannot sell 4 cartons with clearance when cap is 3
        $customer1 = Customer::query()->forDistributorRoute($dist1)->firstOrFail();
        Sanctum::actingAs($dist1);
        $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer1->id,
            'paid_amount' => 0,
            'currency_code' => 'YER',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 4,
                    'small_units_qty' => 0,
                    'apply_clearance' => true,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Dist1 sells 2 cartons at clearance price (total 5000) -> 1 remaining
        $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer1->id,
            'paid_amount' => 5000,
            'currency_code' => 'YER',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 2,
                    'small_units_qty' => 0,
                    'apply_clearance' => true,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.grand_total_base', '5000.00');

        $boot1Mid = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $pBoot1Mid = collect($boot1Mid->json('data.products'))->firstWhere('id', $product->id);
        $this->assertTrue((bool) $pBoot1Mid['effective_is_clearance_active']);
        $this->assertSame(1, $pBoot1Mid['clearance_remaining_cartons']);

        // Dist1 sells final 1 carton via offline /sync using alias use_clearance_price -> auto-deactivates clearance
        $syncUuid = (string) Str::uuid();
        $this->postJson('/api/v1/distributor/sync', [
            'batch_uuid' => (string) Str::uuid(),
            'invoices' => [
                [
                    'client_uuid' => $syncUuid,
                    'customer_id' => $customer1->id,
                    'paid_amount' => 2500,
                    'currency_code' => 'YER',
                    'device_created_at' => now('Asia/Aden')->toIso8601String(),
                    'items' => [
                        [
                            'product_id' => $product->id,
                            'cartons_qty' => 1,
                            'small_units_qty' => 0,
                            'use_clearance_price' => true,
                        ],
                    ],
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.summary.synced', 1);

        $clearanceRow = DistributorProductClearance::query()->findOrFail($clearanceId);
        $this->assertSame(3, (int) $clearanceRow->used_cartons);
        $this->assertFalse((bool) $clearanceRow->is_active);
        $this->assertNotNull($clearanceRow->deactivated_at);

        $boot1After = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $pBoot1After = collect($boot1After->json('data.products'))->firstWhere('id', $product->id);
        $this->assertFalse((bool) $pBoot1After['effective_is_clearance_active']);

        // Admin manual delete clearance works & records audit log
        Sanctum::actingAs($admin);
        $clr2Res = $this->postJson("/api/v1/admin/distributors/{$dist1->id}/clearances", [
            'product_id' => $product->id,
            'clearance_price' => 3000,
            'max_cartons' => 2,
        ])->assertCreated();

        $clr2Id = (int) $clr2Res->json('data.id');
        $this->deleteJson("/api/v1/admin/distributors/{$dist1->id}/clearances/{$clr2Id}")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertTrue(
            AuditLog::query()->where('action', 'distributor_clearance_deactivated')->where('entity_id', $clr2Id)->exists()
        );
    }

    public function test_distributor_clearance_auto_deactivates_when_cycle_closes(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var User $admin */
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        /** @var User $distributor */
        $distributor = User::query()->where('role', 'distributor')->orderBy('id')->firstOrFail();

        $openCycle = SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->firstOrFail();

        $category = Category::query()->firstOrFail();
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'TEST-CLS-01',
            'name' => 'أرز بسمتي كيس اختباري',
            'major_unit_name' => 'كيس',
            'large_unit_name' => 'كيس',
            'small_unit_name' => 'كيس',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '18000.00',
            'small_unit_price' => '18000.00',
            'currency_code' => 'YER',
            'is_active' => true,
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 4]
        );

        Sanctum::actingAs($admin);
        $clrRes = $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $product->id,
            'clearance_price' => 15000,
            'max_cartons' => 3,
        ])->assertCreated();

        $clearanceId = (int) $clrRes->json('data.id');

        $detail = $this->getJson("/api/v1/admin/cycles/{$openCycle->id}")->assertOk();
        $expectedCash = (float) ($detail->json('data.financial_summary.expected_cash_yer') ?? 0);

        $this->postJson("/api/v1/admin/cycles/{$openCycle->id}/close", [
            'actual_cash_yer' => $expectedCash,
            'remaining_stock_action' => 'carry_over',
            'open_next_cycle_immediately' => true,
        ])->assertOk();

        $clearance = DistributorProductClearance::query()->findOrFail($clearanceId);
        $this->assertFalse((bool) $clearance->is_active);
        $this->assertNotNull($clearance->deactivated_at);

        // Next opened cycle starts clean with zero active private clearances
        Sanctum::actingAs($distributor);
        $bootNext = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $prodNext = collect($bootNext->json('data.products'))->firstWhere('id', $product->id);
        $this->assertFalse((bool) ($prodNext['effective_is_clearance_active'] ?? true));
    }

    public function test_customizable_major_unit_name_and_catalog_seeder_across_apis_and_views(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        /** @var User $admin */
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        /** @var User $distributor */
        $distributor = User::query()->where('role', 'distributor')->orderBy('id')->firstOrFail();
        $category = Category::query()->firstOrFail();
        $customer = Customer::query()->forDistributorRoute($distributor)->firstOrFail();

        Sanctum::actingAs($admin);

        // Create divisible item with custom major_unit_name ('شدة')
        $createDivRes = $this->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'sku' => 'UNIT-SHADDA-01',
            'name' => 'مياه شملان اختبار',
            'major_unit_name' => 'شدة',
            'small_unit_name' => 'قارورة',
            'units_per_carton' => 24,
            'is_carton_only' => false,
            'carton_price' => 2800,
            'small_unit_price' => 130,
            'currency_code' => 'YER',
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.major_unit_name', 'شدة')
            ->assertJsonPath('data.large_unit_name', 'شدة');

        $shaddaId = (int) $createDivRes->json('data.id');

        // Create carton-only item with custom major_unit_name ('كيس')
        $createSackRes = $this->postJson('/api/v1/admin/products', [
            'category_id' => $category->id,
            'sku' => 'UNIT-KEES-01',
            'name' => 'دقيق أبيض 25 كجم',
            'major_unit_name' => 'كيس',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => 18000,
            'small_unit_price' => 18000,
            'currency_code' => 'YER',
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.major_unit_name', 'كيس')
            ->assertJsonPath('data.large_unit_name', 'كيس')
            ->assertJsonPath('data.small_unit_name', 'كيس');

        // Update via Admin /sync
        $this->postJson('/api/v1/admin/sync', [
            'operations' => [
                [
                    'client_uuid' => (string) Str::uuid(),
                    'action_type' => 'product.update',
                    'device_created_at' => now('Asia/Aden')->toIso8601String(),
                    'payload' => [
                        'product_id' => $shaddaId,
                        'major_unit_name' => 'ربطة',
                        'carton_price' => 2900,
                    ],
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.summary.synced', 1);

        // Custody + invoice on distributor preserve custom major_unit_name
        Sanctum::actingAs($distributor);
        $tinyPng = 'data:image/png;base64,'.base64_encode(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

        $custodyRes = $this->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => '9934',
            'paper_invoice_total' => 5800,
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'paper_photo_base64' => $tinyPng,
            'items' => [
                ['product_id' => $shaddaId, 'cartons_qty' => 2, 'small_units_qty' => 0],
            ],
        ])->assertCreated();
        $this->assertSame('ربطة', $custodyRes->json('data.items.0.major_unit_name'));

        $invRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'paid_amount' => 2900,
            'currency_code' => 'YER',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                ['product_id' => $shaddaId, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
        ])->assertCreated();
        $this->assertSame('ربطة', $invRes->json('data.items.0.major_unit_name'));

        $distBoot = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $bootStock = collect($distBoot->json('data.van_stocks'))->firstWhere('product_id', $shaddaId);
        $this->assertSame('ربطة', $bootStock['major_unit_name']);
        $this->assertStringContainsString('ربطة', (string) $bootStock['formatted']);

        // RealisticCatalogSeeder assigns diverse authentic Yemeni major_unit_name values
        $this->seed(RealisticCatalogSeeder::class);
        $distinctUnits = Product::query()
            ->where('sku', 'like', 'JWS-%')
            ->distinct()
            ->pluck('major_unit_name')
            ->all();

        $this->assertContains('كيس', $distinctUnits);
        $this->assertContains('قطمة', $distinctUnits);
        $this->assertContains('شدة', $distinctUnits);
        $this->assertContains('ربطة', $distinctUnits);
        $this->assertContains('دبة', $distinctUnits);
        $this->assertContains('كرتون', $distinctUnits);
    }

    public function test_two_decimal_exchange_rates_and_ui_contracts(): void
    {
        $adminHtml = (string) $this->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('assets/css/admin-overrides.css?v=27', $adminHtml);
        $this->assertStringContainsString('js/jawas-admin-app.js?v=27', $adminHtml);
        $adminAppJs = (string) file_get_contents(public_path('js/jawas-admin-app.js'));
        $this->assertStringContainsString('formatExchangeRate', $adminAppJs);
        $this->assertStringContainsString('sm:grid-cols-12', $adminHtml);
        $this->assertStringContainsString('sm:col-span-7', $adminHtml);
        $this->assertStringContainsString('pe-8 ps-3', $adminHtml);
        $this->assertStringContainsString('major_unit_name', $adminHtml);
        $this->assertStringContainsString('openDistributorClearanceModal', $adminHtml);

        $appHtml = (string) $this->get('/app')->assertOk()->getContent();
        $this->assertStringContainsString('assets/css/distributor-overrides.css?v=33', $appHtml);
        $this->assertStringContainsString('js/jawas-distributor-app.js?v=33', $appHtml);
        $distributorAppJs = (string) file_get_contents(public_path('js/jawas-distributor-app.js'));
        $this->assertStringContainsString('formatExchangeRate', $distributorAppJs);

        $posHtml = (string) $this->get('/app/pos')->assertOk()->getContent();
        $this->assertStringContainsString('exceedsClearanceCap', $posHtml);
        $this->assertStringContainsString('clearance_remaining_cartons', $distributorAppJs);

        $adminApiJs = (string) file_get_contents(public_path('js/jawas-admin-api.js'));
        $this->assertStringContainsString('formatExchangeRate', $adminApiJs);
        $this->assertStringContainsString('createDistributorClearance', $adminApiJs);
        $this->assertStringContainsString('deleteDistributorClearance', $adminApiJs);

        $this->assertStringContainsString('jawas-admin-pwa-v27', (string) $this->get('/admin/sw.js')->assertOk()->getContent());
        $this->assertStringContainsString('jawas-distributor-pwa-v33', (string) file_get_contents(public_path('sw.js')));
    }
}
