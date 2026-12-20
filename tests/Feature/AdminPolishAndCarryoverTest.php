<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPolishAndCarryoverTest extends TestCase
{
    use RefreshDatabase;

    public function test_distributor_profile_endpoint_enforces_roles_and_returns_comprehensive_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-profile-test')->plainTextToken;

        // أحمد باوزير has active cycle + customers + seeded operations in DatabaseSeeder
        $ahmad = User::query()->where('phone', '967770000002')->firstOrFail();
        $ahmadToken = $ahmad->createToken('ahmad-forbidden-test', ['distributor'])->plainTextToken;

        // 1. Distributor token hitting admin profile endpoint receives 403
        $this->withToken($ahmadToken)
            ->getJson("/api/v1/admin/distributors/{$ahmad->id}/profile")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        // 2. Requesting profile for an admin user (not distributor) returns 422
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->getJson("/api/v1/admin/distributors/{$admin->id}/profile")
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // 3. Valid admin request returns complete operational & financial profile
        $res = $this->withToken($adminToken)
            ->getJson("/api/v1/admin/distributors/{$ahmad->id}/profile")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.distributor.id', $ahmad->id)
            ->assertJsonPath('data.distributor.name', $ahmad->name)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'distributor' => ['id', 'name', 'phone', 'is_active', 'regions'],
                    'active_cycle',
                    'pending_carryover',
                    'van_stocks',
                    'total_van_stock_value_yer',
                    'stats' => [
                        'current_cycle' => [
                            'total_custodies_yer',
                            'carried_over_value_yer',
                            'total_sales_yer',
                            'cash_sales_yer',
                            'credit_sales_yer',
                            'payments_collected_yer',
                            'expected_cash_yer',
                            'invoices_count',
                            'payments_count',
                            'currency_breakdown',
                        ],
                        'lifetime' => [
                            'total_sales_yer',
                            'total_collections_yer',
                            'total_invoices_count',
                            'total_payments_count',
                            'total_cycles_count',
                            'closed_cycles_count',
                        ],
                    ],
                    'recent_custodies',
                    'recent_invoices',
                    'recent_payments',
                    'cycles_history',
                    'route_customers',
                ],
            ]);

        $this->assertNotNull($res->json('data.active_cycle'));
        $this->assertGreaterThan(0, count((array) $res->json('data.route_customers')));
        $this->assertGreaterThan(0, count((array) $res->json('data.cycles_history')));
    }

    public function test_carryover_end_to_end_requires_action_and_transfers_stock_into_next_cycle(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-carryover')->plainTextToken;

        $saeed = User::query()->where('phone', '967770000003')->firstOrFail();
        $saeed->update(['device_id' => 'CARRYOVER-DEVICE-01']);

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $unitsPerCarton = (int) $ulker->units_per_carton;
        $cartonPrice = (float) $ulker->carton_price;

        $shihrRegionId = $saeed->assignedRegionIds()[0];
        $shihrStore = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة الترحيل بالشحر',
            'phone' => '967771234567',
            'region_id' => $shihrRegionId,
            'address' => 'شارع الستين',
            'created_by' => $saeed->id,
            'credit_limit' => '500000.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        // 1. Open Cycle #1
        $open1 = $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', [
                'distributor_id' => $saeed->id,
                'notes' => 'دورة اختبار الترحيل الأولى',
            ])
            ->assertStatus(201);
        $cycle1Id = (int) $open1->json('data.id');

        // 2. Distributor receives 5 cartons
        $saeedToken = $saeed->createToken('saeed-carryover', ['distributor'])->plainTextToken;
        Auth::forgetGuards();

        $this->withToken($saeedToken)
            ->post('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'CR-5001',
                'paper_invoice_total' => number_format($cartonPrice * 5, 2, '.', ''),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo' => UploadedFile::fake()->image('cr5001.png', 200, 200),
                'items' => [
                    ['product_id' => $ulker->id, 'cartons_qty' => 5, 'small_units_qty' => 0],
                ],
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        // 3. Distributor sells 3 cartons -> 2 cartons remain
        $saleTotal = $cartonPrice * 3;
        $this->withToken($saeedToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $shihrStore->id,
                'items' => [
                    ['product_id' => $ulker->id, 'cartons_qty' => 3, 'small_units_qty' => 0],
                ],
                'paid_amount' => $saleTotal,
                'currency_code' => 'YER',
                'payment_client_uuid' => (string) Str::uuid(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201);

        $expectedRemainingBaseUnits = 2 * $unitsPerCarton;
        $this->assertSame(
            $expectedRemainingBaseUnits,
            (int) VanStock::query()->where('distributor_id', $saeed->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );

        // 4. Attempting to close WITHOUT remaining_stock_action while van stock > 0 MUST fail with 422
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->postJson("/api/v1/admin/cycles/{$cycle1Id}/close", [
                'actual_cash_yer' => $saleTotal,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Van stock & cycle status remain intact
        $this->assertSame('open', SettlementCycle::query()->findOrFail($cycle1Id)->status);
        $this->assertSame(
            $expectedRemainingBaseUnits,
            (int) VanStock::query()->where('distributor_id', $saeed->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );

        // 5. Close Cycle #1 WITH remaining_stock_action = 'carry_over'
        Auth::forgetGuards();
        $closeRes = $this->withToken($adminToken)
            ->postJson("/api/v1/admin/cycles/{$cycle1Id}/close", [
                'actual_cash_yer' => $saleTotal,
                'remaining_stock_action' => 'carry_over',
                'open_next_cycle_immediately' => false,
                'notes' => 'ترحيل الكرتونين للدورة القادمة',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.cycle.status', 'closed')
            ->assertJsonPath('data.cycle.remaining_stock_action', 'carry_over');

        $this->assertNull($closeRes->json('data.opened_cycle'));
        $cycle1 = SettlementCycle::query()->findOrFail($cycle1Id);
        $this->assertSame('carry_over', $cycle1->remaining_stock_action);
        $this->assertNull($cycle1->carried_over_to_cycle_id);
        $this->assertCount(1, $cycle1->remaining_stock_snapshot ?? []);
        $this->assertSame($expectedRemainingBaseUnits, (int) ($cycle1->remaining_stock_snapshot[0]['quantity_base_units'] ?? 0));
        $this->assertEqualsWithDelta($cartonPrice * 2, (float) $cycle1->remaining_stock_value_yer, 0.01);

        // Live van stock zeroed between cycles
        $this->assertSame(
            0,
            (int) VanStock::query()->where('distributor_id', $saeed->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );

        // StockMovement recorded as settlement_carryover outgoing (-expectedRemainingBaseUnits -> balance_after = 0)
        $this->assertDatabaseHas('stock_movements', [
            'settlement_cycle_id' => $cycle1Id,
            'distributor_id' => $saeed->id,
            'product_id' => $ulker->id,
            'movement_type' => 'settlement_carryover',
            'quantity_change' => -$expectedRemainingBaseUnits,
            'balance_after' => 0,
        ]);

        // Between cycles, distributor profile surfaces pending_carryover
        $betweenProfile = $this->withToken($adminToken)
            ->getJson("/api/v1/admin/distributors/{$saeed->id}/profile")
            ->assertOk();
        $this->assertNotNull($betweenProfile->json('data.pending_carryover'));
        $this->assertSame($cycle1Id, (int) $betweenProfile->json('data.pending_carryover.from_cycle_id'));

        // 6. Admin opens Cycle #2 -> pending carryover automatically restores 2 cartons!
        $open2 = $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', [
                'distributor_id' => $saeed->id,
                'notes' => 'الدورة الثانية مع البضاعة المرحلة',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.carried_over_from_cycle_id', $cycle1Id);

        $cycle2Id = (int) $open2->json('data.id');
        $cycle1->refresh();
        $this->assertSame($cycle2Id, (int) $cycle1->carried_over_to_cycle_id);

        // Van stock restored to exact 2 cartons
        $this->assertSame(
            $expectedRemainingBaseUnits,
            (int) VanStock::query()->where('distributor_id', $saeed->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );

        // Inbound StockMovement + AuditLog recorded
        $this->assertDatabaseHas('stock_movements', [
            'settlement_cycle_id' => $cycle2Id,
            'distributor_id' => $saeed->id,
            'product_id' => $ulker->id,
            'movement_type' => 'settlement_carryover',
            'quantity_change' => $expectedRemainingBaseUnits,
            'balance_after' => $expectedRemainingBaseUnits,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'cycle_stock_carried_over',
            'entity_type' => 'SettlementCycle',
            'entity_id' => $cycle2Id,
        ]);

        // Audit detail on Cycle #1 exposes remaining_stock_snapshot & inventory_reconciliation
        $audit1 = $this->withToken($adminToken)
            ->getJson("/api/v1/admin/cycles/{$cycle1Id}")
            ->assertOk()
            ->assertJsonPath('data.remaining_stock_action', 'carry_over')
            ->assertJsonPath('data.carried_over_to_cycle_id', $cycle2Id);
        $this->assertCount(1, $audit1->json('data.remaining_stock_snapshot') ?? []);
        $this->assertEqualsWithDelta($cartonPrice * 5, (float) $audit1->json('data.inventory_reconciliation.total_stock_charged_yer'), 0.01);
        $this->assertEqualsWithDelta($cartonPrice * 2, (float) $audit1->json('data.inventory_reconciliation.remaining_van_stock_value_yer'), 0.01);

        // 7. Distributor immediately sells the 2 carried-over cartons in Cycle #2 -> succeeds & empties van stock!
        Auth::forgetGuards();
        $this->withToken($saeedToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $shihrStore->id,
                'items' => [
                    ['product_id' => $ulker->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                ],
                'paid_amount' => $cartonPrice * 2,
                'currency_code' => 'YER',
                'payment_client_uuid' => (string) Str::uuid(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201);

        $this->assertSame(
            0,
            (int) VanStock::query()->where('distributor_id', $saeed->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );
    }

    public function test_immediate_close_and_open_next_cycle_atomically_carries_over_stock(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-immediate')->plainTextToken;

        $saeed = User::query()->where('phone', '967770000003')->firstOrFail();
        $saeed->update(['device_id' => 'IMMEDIATE-DEVICE-01']);

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $unitsPerCarton = (int) $ulker->units_per_carton;
        $cartonPrice = (float) $ulker->carton_price;

        $shihrRegionId = $saeed->assignedRegionIds()[0];
        $shihrStore = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة الإغلاق الفوري',
            'phone' => '967771234568',
            'region_id' => $shihrRegionId,
            'address' => 'حي أكتوبر',
            'created_by' => $saeed->id,
            'credit_limit' => '250000.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        // Open cycle 1
        $cycle1Id = (int) $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', ['distributor_id' => $saeed->id])
            ->assertStatus(201)
            ->json('data.id');

        // Load 2 cartons, sell 1 carton -> 1 carton remaining
        $saeedToken = $saeed->createToken('saeed-immediate', ['distributor'])->plainTextToken;
        Auth::forgetGuards();

        $this->withToken($saeedToken)
            ->post('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'IMM-2001',
                'paper_invoice_total' => number_format($cartonPrice * 2, 2, '.', ''),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo' => UploadedFile::fake()->image('imm2001.png', 200, 200),
                'items' => [
                    ['product_id' => $ulker->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                ],
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        $this->withToken($saeedToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $shihrStore->id,
                'items' => [
                    ['product_id' => $ulker->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
                'paid_amount' => $cartonPrice,
                'currency_code' => 'YER',
                'payment_client_uuid' => (string) Str::uuid(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201);

        // Close WITH remaining_stock_action = 'carry_over' & open_next_cycle_immediately = true
        Auth::forgetGuards();
        $res = $this->withToken($adminToken)
            ->postJson("/api/v1/admin/cycles/{$cycle1Id}/close", [
                'actual_cash_yer' => $cartonPrice,
                'remaining_stock_action' => 'carry_over',
                'open_next_cycle_immediately' => true,
                'notes' => 'إغلاق وفتح دورة جديدة مباشرة',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.cycle.status', 'closed')
            ->assertJsonPath('data.closed_cycle.status', 'closed')
            ->assertJsonPath('data.opened_cycle.status', 'open');

        $cycle2Id = (int) $res->json('data.opened_cycle.id');
        $this->assertGreaterThan(0, $cycle2Id);
        $this->assertNotSame($cycle1Id, $cycle2Id);
        $this->assertSame($cycle1Id, (int) $res->json('data.opened_cycle.carried_over_from_cycle_id'));
        $this->assertSame($cycle2Id, (int) $res->json('data.closed_cycle.carried_over_to_cycle_id'));

        // Live van stock has the 1 carried-over carton immediately
        $this->assertSame(
            $unitsPerCarton,
            (int) VanStock::query()->where('distributor_id', $saeed->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );
    }

    public function test_return_to_warehouse_zeros_stock_and_next_cycle_starts_empty(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-return')->plainTextToken;

        $saeed = User::query()->where('phone', '967770000003')->firstOrFail();
        $saeed->update(['device_id' => 'RETURN-DEVICE-01']);

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $unitsPerCarton = (int) $ulker->units_per_carton;
        $cartonPrice = (float) $ulker->carton_price;

        $cycle1Id = (int) $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', ['distributor_id' => $saeed->id])
            ->assertStatus(201)
            ->json('data.id');

        $saeedToken = $saeed->createToken('saeed-return', ['distributor'])->plainTextToken;
        Auth::forgetGuards();

        // Load 2 cartons (0 sales -> 2 cartons remain)
        $this->withToken($saeedToken)
            ->post('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'RET-9001',
                'paper_invoice_total' => number_format($cartonPrice * 2, 2, '.', ''),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo' => UploadedFile::fake()->image('ret9001.png', 200, 200),
                'items' => [
                    ['product_id' => $ulker->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                ],
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        Auth::forgetGuards();
        $closeRes = $this->withToken($adminToken)
            ->postJson("/api/v1/admin/cycles/{$cycle1Id}/close", [
                'actual_cash_yer' => 0,
                'remaining_stock_action' => 'return_to_warehouse',
                'notes' => 'مرتجع كامل للمستودع',
            ])
            ->assertOk()
            ->assertJsonPath('data.cycle.remaining_stock_action', 'return_to_warehouse');

        $cycle1 = SettlementCycle::query()->findOrFail($cycle1Id);
        $this->assertEqualsWithDelta($cartonPrice * 2, (float) $cycle1->remaining_stock_value_yer, 0.01);
        $this->assertSame(
            0,
            (int) VanStock::query()->where('distributor_id', $saeed->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );

        $this->assertDatabaseHas('stock_movements', [
            'settlement_cycle_id' => $cycle1Id,
            'distributor_id' => $saeed->id,
            'product_id' => $ulker->id,
            'movement_type' => 'return_in',
            'reference_type' => 'settlement_cycle_return',
            'quantity_change' => -(2 * $unitsPerCarton),
            'balance_after' => 0,
        ]);

        // Opening Cycle #2 MUST start cleanly with 0 van stock and NO carried_over_from_cycle_id
        $open2 = $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', ['distributor_id' => $saeed->id])
            ->assertStatus(201)
            ->assertJsonPath('data.carried_over_from_cycle_id', null);

        $cycle2Id = (int) $open2->json('data.id');
        $this->assertSame(
            0,
            (int) VanStock::query()->where('distributor_id', $saeed->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );
        $this->assertSame(0, StockMovement::query()->where('settlement_cycle_id', $cycle2Id)->count());
        $this->assertSame(0, AuditLog::query()->where('action', 'cycle_stock_carried_over')->where('entity_id', $cycle2Id)->count());
        $this->assertNull($closeRes->json('data.opened_cycle'));
    }

    public function test_carton_only_product_creation_update_and_distributor_custody_invoice_flows(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-carton-only')->plainTextToken;

        $ahmad = User::query()->where('phone', '967770000002')->firstOrFail();
        $ahmadToken = $ahmad->createToken('ahmad-carton-only', ['distributor'])->plainTextToken;

        // 1. Admin creates a carton-only product (units_per_carton = 1, small_unit_name = 'كرتون', small_unit_price = carton_price)
        $createRes = $this->withToken($adminToken)
            ->postJson('/api/v1/admin/products', [
                'client_uuid' => (string) Str::uuid(),
                'name' => 'مياه شملان (كرتون فقط)',
                'sku' => 'SHM-CTN-001',
                'units_per_carton' => 1,
                'small_unit_name' => 'كرتون',
                'large_unit_name' => 'كرتون',
                'carton_price' => 4500,
                'small_unit_price' => 4500,
                'is_active' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.units_per_carton', 1)
            ->assertJsonPath('data.is_carton_only', true)
            ->assertJsonPath('data.small_unit_name', 'كرتون')
            ->assertJsonPath('data.carton_price', '4500.00')
            ->assertJsonPath('data.small_unit_price', '4500.00');

        $productId = (int) $createRes->json('data.id');

        // 2. Updating carton price maintains carton-only invariant cleanly
        $this->withToken($adminToken)
            ->putJson("/api/v1/admin/products/{$productId}", [
                'name' => 'مياه شملان (كرتون فقط)',
                'sku' => 'SHM-CTN-001',
                'units_per_carton' => 1,
                'small_unit_name' => 'كرتون',
                'large_unit_name' => 'كرتون',
                'carton_price' => 4800,
                'small_unit_price' => 4800,
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.units_per_carton', 1)
            ->assertJsonPath('data.carton_price', '4800.00')
            ->assertJsonPath('data.small_unit_price', '4800.00');

        // 3. Distributor receives custody of 4 cartons (small_units_qty = 0) and sees clean "4 كرتون" stock
        Auth::forgetGuards();
        $this->withToken($ahmadToken)
            ->post('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'CTN-ONLY-101',
                'paper_invoice_total' => '19200.00', // 4 * 4800
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo' => UploadedFile::fake()->image('ctn101.png', 200, 200),
                'items' => [
                    ['product_id' => $productId, 'cartons_qty' => 4, 'small_units_qty' => 0],
                ],
            ], ['Accept' => 'application/json'])
            ->assertStatus(201)
            ->assertJsonPath('data.items.0.units_per_carton', 1)
            ->assertJsonPath('data.items.0.cartons_qty', 4)
            ->assertJsonPath('data.items.0.small_units_qty', 0);

        $bootRes = $this->withToken($ahmadToken)
            ->getJson('/api/v1/distributor/bootstrap')
            ->assertOk();

        $stockEntry = collect($bootRes->json('data.van_stocks'))
            ->firstWhere('product_id', $productId);
        $this->assertNotNull($stockEntry);
        $this->assertSame(1, (int) ($stockEntry['units_per_carton'] ?? 0));
        $this->assertSame(4, (int) ($stockEntry['cartons'] ?? 0));
        $this->assertSame(0, (int) ($stockEntry['packets'] ?? 0));
        $this->assertSame('4 كرتون', (string) ($stockEntry['formatted'] ?? ''));

        // 4. Distributor sells 2 cartons (small_units_qty = 0)
        $regionId = $ahmad->assignedRegionIds()[0];
        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة اختبار الكرتون',
            'phone' => '967771239999',
            'region_id' => $regionId,
            'address' => 'الديس',
            'created_by' => $ahmad->id,
            'credit_limit' => '100000.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        $invRes = $this->withToken($ahmadToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'items' => [
                    ['product_id' => $productId, 'cartons_qty' => 2, 'small_units_qty' => 0],
                ],
                'paid_amount' => 9600,
                'currency_code' => 'YER',
                'payment_client_uuid' => (string) Str::uuid(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.items.0.units_per_carton', 1)
            ->assertJsonPath('data.items.0.cartons_qty', 2)
            ->assertJsonPath('data.items.0.small_units_qty', 0);

        $invoiceId = (int) $invRes->json('data.id');
        $this->assertSame(
            2,
            (int) VanStock::query()->where('distributor_id', $ahmad->id)->where('product_id', $productId)->value('quantity_base_units')
        );

        // 5. Admin invoice detail includes units_per_carton = 1 for clean print/table formatting
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->getJson("/api/v1/admin/invoices/{$invoiceId}")
            ->assertOk()
            ->assertJsonPath('data.items.0.units_per_carton', 1)
            ->assertJsonPath('data.items.0.cartons_qty', 2)
            ->assertJsonPath('data.items.0.small_units_qty', 0);

        // 6. Verify Distributor PWA views & SW contain carton-only guards and v16
        $this->get('/app/pos')
            ->assertOk()
            ->assertSee('isCartonOnlyProduct(product)', false);
        $this->get('/app/custody')
            ->assertOk()
            ->assertSee('Boolean(line.is_carton_only)', false)
            ->assertSee('Number(line.units_per_carton) === 1', false);
        $this->get('/app/inventory')
            ->assertOk()
            ->assertSee('isCartonOnlyStock(stock)', false);

        $this->assertStringContainsString('jawas-distributor-pwa-v28', (string) file_get_contents(public_path('sw.js')));
    }

    public function test_admin_shell_a4_print_12h_time_and_sw_version_render_cleanly(): void
    {
        $shellRes = $this->get('/admin')
            ->assertOk()
            ->assertSee('assets/css/admin-overrides.css?v=24', false)
            ->assertSee('js/jawas-admin-app.js?v=24', false)
            ->assertSee('jawas-admin-print-root', false)
            ->assertSee('jawas-admin-app', false)
            ->assertSee("activeTab === 'distributor-profile'", false)
            ->assertSee('العودة إلى الموزعين', false)
            ->assertSee("productMajorUnit + ' فقط (بدون تجزئة)'", false)
            ->assertSee('productForm.is_carton_only', false)
            ->assertSee('productForm.units_per_carton_locked', false)
            ->assertSee('دورة رقم #', false)
            ->assertSee('رقم الحساب #', false)
            ->assertSee('formatRemainingStockAction', false)
            ->assertSee('formatSmallUnitsCell', false)
            ->assertSee('openDistributorProfile', false)
            ->assertSee('triggerAdminPrint', false)
            ->assertDontSee('distributorProfileModalOpen', false)
            ->assertDontSee('CYCLE #', false)
            ->assertDontSee('ACC #', false)
            ->assertDontSee('(distributor_region)', false);

        $adminAppJs = (string) file_get_contents(public_path('js/jawas-admin-app.js'));
        $this->assertStringContainsString('في السيارة (الدورة مفتوحة)', $adminAppJs);
        $this->assertStringContainsString('كشف جرد ومراجعة دورة مفتوحة', $adminAppJs);
        $this->assertStringContainsString('remaining_stock_action', $adminAppJs);
        $this->assertStringContainsString('open_next_cycle_immediately', $adminAppJs);

        $this->assertNotEmpty($shellRes->getContent());

        $apiJs = (string) file_get_contents(public_path('js/jawas-admin-api.js'));
        $this->assertStringContainsString('صباحاً', $apiJs);
        $this->assertStringContainsString('مساءً', $apiJs);
        $this->assertStringContainsString('fetchDistributorProfile', $apiJs);

        $swRes = $this->get('/admin/sw.js')->assertOk();
        $this->assertStringContainsString('jawas-admin-pwa-v24', (string) $swRes->getContent());

        $overridesCss = (string) file_get_contents(public_path('assets/css/admin-overrides.css'));
        $this->assertStringContainsString('#jawas-admin-print-root', $overridesCss);
        $this->assertStringContainsString('#jawas-admin-app', $overridesCss);
    }

    public function test_existing_product_with_van_stock_locks_units_per_carton_and_preserves_pack_size_when_toggled_carton_only(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-erp-lock')->plainTextToken;

        $ahmad = User::query()->where('phone', '967770000002')->firstOrFail();
        $ahmadToken = $ahmad->createToken('ahmad-erp-lock', ['distributor'])->plainTextToken;

        // 1. Create a fresh product (units_per_carton = 12, is_carton_only = false) -> unlocked initially
        $createRes = $this->withToken($adminToken)
            ->postJson('/api/v1/admin/products', [
                'client_uuid' => (string) Str::uuid(),
                'name' => 'بسكويت قفل التحويل 12',
                'sku' => 'LOCK-UPC-12',
                'units_per_carton' => 12,
                'is_carton_only' => false,
                'small_unit_name' => 'باكت',
                'large_unit_name' => 'كرتون',
                'carton_price' => 12000,
                'small_unit_price' => 1000,
                'is_active' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.units_per_carton', 12)
            ->assertJsonPath('data.is_carton_only', false)
            ->assertJsonPath('data.units_per_carton_locked', false);

        $productId = (int) $createRes->json('data.id');

        // 2. Receive custody for 2 full cartons (24 base units, zero loose units)
        Auth::forgetGuards();
        $this->withToken($ahmadToken)
            ->post('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'LOCK-CTN-201',
                'paper_invoice_total' => '24000.00',
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo' => UploadedFile::fake()->image('lock201.png', 200, 200),
                'items' => [
                    ['product_id' => $productId, 'cartons_qty' => 2, 'small_units_qty' => 0],
                ],
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        // 3. Attempting to mutate units_per_carton via PUT or offline Admin sync MUST fail with 422
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->putJson("/api/v1/admin/products/{$productId}", [
                'name' => 'بسكويت قفل التحويل 12',
                'units_per_carton' => 1,
                'is_carton_only' => true,
                'carton_price' => 12000,
                'small_unit_price' => 12000,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $syncUuid = (string) Str::uuid();
        $this->withToken($adminToken)
            ->postJson('/api/v1/admin/sync', [
                'operations' => [[
                    'client_uuid' => $syncUuid,
                    'action_type' => 'product.update',
                    'payload' => [
                        'product_id' => $productId,
                        'name' => 'بسكويت قفل التحويل 12',
                        'units_per_carton' => 24,
                        'carton_price' => 12000,
                        'small_unit_price' => 500,
                    ],
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('data.results.0.status', 'failed');

        // 4. Toggling is_carton_only = true WHILE preserving units_per_carton = 12 MUST succeed without altering 12/باكت/1000
        $this->withToken($adminToken)
            ->putJson("/api/v1/admin/products/{$productId}", [
                'name' => 'بسكويت قفل التحويل 12',
                'units_per_carton' => 12,
                'is_carton_only' => true,
                'small_unit_name' => 'كرتون',
                'carton_price' => 12500,
                'small_unit_price' => 12500,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_carton_only', true)
            ->assertJsonPath('data.units_per_carton', 12)
            ->assertJsonPath('data.units_per_carton_locked', true)
            ->assertJsonPath('data.small_unit_name', 'باكت')
            ->assertJsonPath('data.small_unit_price', '1000.00')
            ->assertJsonPath('data.carton_price', '12500.00');

        // Van stock MUST still be 24 base units (2 cartons, NOT 24 cartons!)
        $this->assertSame(
            24,
            (int) VanStock::query()->where('distributor_id', $ahmad->id)->where('product_id', $productId)->value('quantity_base_units')
        );

        Auth::forgetGuards();
        $distBoot = $this->withToken($ahmadToken)
            ->getJson('/api/v1/distributor/bootstrap')
            ->assertOk();

        $distProd = collect($distBoot->json('data.products'))->firstWhere('id', $productId);
        $this->assertTrue((bool) ($distProd['is_carton_only'] ?? false));
        $this->assertSame(12, (int) ($distProd['units_per_carton'] ?? 0));

        $distStock = collect($distBoot->json('data.van_stocks'))->firstWhere('product_id', $productId);
        $this->assertTrue((bool) ($distStock['is_carton_only'] ?? false));
        $this->assertSame(12, (int) ($distStock['units_per_carton'] ?? 0));
        $this->assertSame(24, (int) ($distStock['quantity_base_units'] ?? 0));
        $this->assertSame(2, (int) ($distStock['cartons'] ?? 0));
        $this->assertSame(0, (int) ($distStock['packets'] ?? 0));
    }

    public function test_enabling_carton_only_rejects_when_loose_van_stock_or_carryover_remainder_exists_until_cleared(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-loose-guard')->plainTextToken;

        $ahmad = User::query()->where('phone', '967770000002')->firstOrFail();
        $ahmadToken = $ahmad->createToken('ahmad-loose-guard', ['distributor'])->plainTextToken;

        $saeed = User::query()->where('phone', '967770000003')->firstOrFail();
        $categoryId = (int) Category::query()->firstOrFail()->id;

        $product = Product::query()->create([
            'category_id' => $categoryId,
            'sku' => 'LOOSE-GRD-12',
            'name' => 'معمول منع الفرط',
            'small_unit_name' => 'باكت',
            'large_unit_name' => 'كرتون',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'carton_price' => '6000.00',
            'small_unit_price' => '500.00',
            'is_active' => true,
        ]);

        // Receive 2 cartons + 3 loose small units = 27 base units
        $this->withToken($ahmadToken)
            ->post('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'LOOSE-CTN-301',
                'paper_invoice_total' => '13500.00',
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo' => UploadedFile::fake()->image('loose301.png', 200, 200),
                'items' => [
                    ['product_id' => $product->id, 'cartons_qty' => 2, 'small_units_qty' => 3],
                ],
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        // Guard B: Enabling is_carton_only MUST be rejected with 422 naming Ahmad and "3 باكت"
        Auth::forgetGuards();
        $rejectRes = $this->withToken($adminToken)
            ->putJson("/api/v1/admin/products/{$product->id}", [
                'name' => $product->name,
                'is_carton_only' => true,
                'carton_price' => 6000,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertStringContainsString($ahmad->name, (string) $rejectRes->json('message'));
        $this->assertStringContainsString('3 باكت', (string) $rejectRes->json('message'));

        // Also verify unapplied carry_over cycle snapshot with loose units blocks toggling another product
        $carryProd = Product::query()->create([
            'category_id' => $categoryId,
            'sku' => 'LOOSE-CARRY-12',
            'name' => 'صنف مرحل به فرط',
            'small_unit_name' => 'حبة',
            'large_unit_name' => 'كرتون',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'carton_price' => '12000.00',
            'small_unit_price' => '1000.00',
            'is_active' => true,
        ]);

        SettlementCycle::query()->create([
            'distributor_id' => $saeed->id,
            'status' => 'closed',
            'opened_at' => now('Asia/Aden')->subDay(),
            'closed_at' => now('Asia/Aden')->subHours(2),
            'closed_by' => $admin->id,
            'expected_cash' => '0.00',
            'received_cash' => '0.00',
            'cash_variance' => '0.00',
            'remaining_stock_action' => 'carry_over',
            'remaining_stock_value_yer' => '15000.00',
            'remaining_stock_snapshot' => [[
                'product_id' => $carryProd->id,
                'product_name' => $carryProd->name,
                'units_per_carton' => 12,
                'cartons_qty' => 1,
                'small_units_qty' => 3,
                'total_small_units' => 15,
                'quantity_base_units' => 15,
            ]],
        ]);

        $carryReject = $this->withToken($adminToken)
            ->putJson("/api/v1/admin/products/{$carryProd->id}", [
                'name' => $carryProd->name,
                'is_carton_only' => true,
                'carton_price' => 12000,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertStringContainsString($saeed->name, (string) $carryReject->json('message'));

        // Now Ahmad sells the 3 loose small units so 24 base units (2 exact cartons) remain
        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة تصفية الفرط',
            'phone' => '967771238888',
            'region_id' => $ahmad->assignedRegionIds()[0],
            'address' => 'المكلا',
            'created_by' => $ahmad->id,
            'credit_limit' => '100000.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        Auth::forgetGuards();
        $this->withToken($ahmadToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'items' => [
                    ['product_id' => $product->id, 'cartons_qty' => 0, 'small_units_qty' => 3],
                ],
                'paid_amount' => 1500,
                'currency_code' => 'YER',
                'payment_client_uuid' => (string) Str::uuid(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201);

        // Retry enabling is_carton_only = true -> MUST succeed now with 24 base units & units_per_carton = 12
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->putJson("/api/v1/admin/products/{$product->id}", [
                'name' => $product->name,
                'is_carton_only' => true,
                'carton_price' => 6000,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_carton_only', true)
            ->assertJsonPath('data.units_per_carton', 12);

        $this->assertSame(
            24,
            (int) VanStock::query()->where('distributor_id', $ahmad->id)->where('product_id', $product->id)->value('quantity_base_units')
        );
    }

    public function test_distributor_cannot_receive_custody_or_sell_small_units_when_product_is_carton_only(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $ahmad = User::query()->where('phone', '967770000002')->firstOrFail();
        $ahmadToken = $ahmad->createToken('ahmad-strict-ctn', ['distributor'])->plainTextToken;
        $categoryId = (int) Category::query()->firstOrFail()->id;

        $product = Product::query()->create([
            'category_id' => $categoryId,
            'sku' => 'STRICT-CTN-12',
            'name' => 'شاي ممتاز بالكرتون فقط',
            'small_unit_name' => 'باكت',
            'large_unit_name' => 'كرتون',
            'units_per_carton' => 12,
            'is_carton_only' => true,
            'carton_price' => '12000.00',
            'small_unit_price' => '1000.00',
            'is_active' => true,
        ]);

        // Seed 2 cartons (24 base units) via van stock
        VanStock::query()->create([
            'distributor_id' => $ahmad->id,
            'product_id' => $product->id,
            'quantity_base_units' => 24,
        ]);

        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة اختبار منع الوحدات الصغرى',
            'phone' => '967771237777',
            'region_id' => $ahmad->assignedRegionIds()[0],
            'address' => 'فوة',
            'created_by' => $ahmad->id,
            'credit_limit' => '100000.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        // 1. Custody with small_units_qty > 0 MUST fail 422 & leave zero orphan files on disk
        $this->withToken($ahmadToken)
            ->post('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'paper_invoice_number' => 'STRICT-ERR-901',
                'paper_invoice_total' => '14000.00',
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo' => UploadedFile::fake()->image('should-not-save.png', 200, 200),
                'items' => [
                    ['product_id' => $product->id, 'cartons_qty' => 1, 'small_units_qty' => 2],
                ],
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame([], Storage::disk('local')->allFiles());

        // 2. Invoice POST with small_units_qty > 0 MUST fail 422 & keep van stock at 24
        $this->withToken($ahmadToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'items' => [
                    ['product_id' => $product->id, 'cartons_qty' => 0, 'small_units_qty' => 1],
                ],
                'paid_amount' => 1000,
                'currency_code' => 'YER',
                'payment_client_uuid' => (string) Str::uuid(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // 3. Offline /sync invoice with small_units_qty > 0 MUST return item status = failed
        $syncInvUuid = (string) Str::uuid();
        $this->withToken($ahmadToken)
            ->postJson('/api/v1/distributor/sync', [
                'invoices' => [[
                    'client_uuid' => $syncInvUuid,
                    'customer_id' => $customer->id,
                    'items' => [
                        ['product_id' => $product->id, 'cartons_qty' => 1, 'small_units_qty' => 1],
                    ],
                    'paid_amount' => 13000,
                    'currency_code' => 'YER',
                    'payment_client_uuid' => (string) Str::uuid(),
                    'device_created_at' => now('Asia/Aden')->toIso8601String(),
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('data.results.invoices.0.status', 'failed');

        $this->assertSame(
            24,
            (int) VanStock::query()->where('distributor_id', $ahmad->id)->where('product_id', $product->id)->value('quantity_base_units')
        );

        // 4. Selling 1 full carton (small_units_qty = 0) succeeds & deducts exact units_per_carton (12 -> 12 left)
        $this->withToken($ahmadToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'items' => [
                    ['product_id' => $product->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
                'paid_amount' => 12000,
                'currency_code' => 'YER',
                'payment_client_uuid' => (string) Str::uuid(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.items.0.is_carton_only', true)
            ->assertJsonPath('data.items.0.units_per_carton', 12)
            ->assertJsonPath('data.items.0.cartons_qty', 1)
            ->assertJsonPath('data.items.0.small_units_qty', 0);

        $this->assertSame(
            12,
            (int) VanStock::query()->where('distributor_id', $ahmad->id)->where('product_id', $product->id)->value('quantity_base_units')
        );
    }

    public function test_admin_bootstrap_and_cycle_detail_expose_is_carton_only_and_locked_flags(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-flags-check')->plainTextToken;
        $categoryId = (int) Category::query()->firstOrFail()->id;

        $unusedProduct = Product::query()->create([
            'category_id' => $categoryId,
            'sku' => 'UNUSED-FLAG-12',
            'name' => 'صنف جديد غير مستخدم',
            'small_unit_name' => 'باكت',
            'large_unit_name' => 'كرتون',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'carton_price' => '5000.00',
            'small_unit_price' => '450.00',
            'is_active' => true,
        ]);

        // Seeded product with movements / van_stocks should be locked
        $usedProduct = Product::query()->where('id', '!=', $unusedProduct->id)->firstOrFail();
        $activeCycle = SettlementCycle::query()->where('status', 'open')->firstOrFail();

        $bootRes = $this->withToken($adminToken)
            ->getJson('/api/v1/admin/bootstrap')
            ->assertOk();

        $bootProducts = collect($bootRes->json('data.products'));
        $bootUnused = $bootProducts->firstWhere('id', $unusedProduct->id);
        $bootUsed = $bootProducts->firstWhere('id', $usedProduct->id);

        $this->assertFalse((bool) ($bootUnused['is_carton_only'] ?? true));
        $this->assertFalse((bool) ($bootUnused['units_per_carton_locked'] ?? true));
        $this->assertArrayHasKey('is_carton_only', $bootUsed);
        $this->assertTrue((bool) ($bootUsed['units_per_carton_locked'] ?? false));

        $prodIndexRes = $this->withToken($adminToken)
            ->getJson('/api/v1/admin/products')
            ->assertOk();
        $indexUnused = collect($prodIndexRes->json('data'))->firstWhere('id', $unusedProduct->id);
        $this->assertArrayHasKey('is_carton_only', $indexUnused);
        $this->assertFalse((bool) ($indexUnused['units_per_carton_locked'] ?? true));

        $cycleDetail = $this->withToken($adminToken)
            ->getJson("/api/v1/admin/cycles/{$activeCycle->id}")
            ->assertOk();

        $vanStocks = collect($cycleDetail->json('data.van_stocks'));
        if ($vanStocks->isNotEmpty()) {
            $this->assertArrayHasKey('is_carton_only', $vanStocks->first());
        }
        $custodies = collect($cycleDetail->json('data.custodies'));
        if ($custodies->isNotEmpty() && ! empty($custodies->first()['items'])) {
            $this->assertArrayHasKey('is_carton_only', $custodies->first()['items'][0]);
        }
    }

    public function test_admin_login_supports_9_digit_local_yemeni_phone_and_ui_removes_technical_jargon(): void
    {
        $admin = User::query()->create([
            'name' => 'عوض لشرم',
            'phone' => '967781152674',
            'email' => 'awad@jawas-sales.local',
            'password' => Hash::make('12121212'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // 1. Login with 9-digit local phone succeeds and matches 967781152674 in users.phone
        foreach (['781152674', '+967781152674', '00967781152674', '967781152674', '٧٨١١٥٢٦٧٤'] as $phoneVariant) {
            $this->postJson('/api/v1/admin/auth/login', [
                'identifier' => $phoneVariant,
                'password' => '12121212',
                'device_name' => 'admin-web',
            ])->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.admin.id', $admin->id)
                ->assertJsonPath('data.admin.phone', '967781152674');
        }

        // 2. Wrong password returns clear non-technical Arabic error via ApiResponseClass
        $this->postJson('/api/v1/admin/auth/login', [
            'identifier' => '781152674',
            'password' => 'wrong-pass',
        ])->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'رقم الهاتف أو كلمة المرور غير صحيحة');

        // 3. Admin login screen & shell contain clean 9-digit phone input and ZERO PWA / IndexedDB / footer clutter
        $this->get('/admin')
            ->assertOk()
            ->assertSee('assets/css/admin-overrides.css?v=24', false)
            ->assertSee('js/jawas-admin-app.js?v=24', false)
            ->assertSee('رقم الهاتف', false)
            ->assertSee('+967', false)
            ->assertSee('77XXXXXXX', false)
            ->assertSee('sanitizeLoginPhone', false)
            ->assertSee('handleLoginPhonePaste', false)
            ->assertDontSee('IndexedDB', false)
            ->assertDontSee('PWA', false)
            ->assertDontSee('تطبيق الموزعين', false)
            ->assertDontSee('رقم الهاتف أو البريد الإلكتروني', false);
    }
}
