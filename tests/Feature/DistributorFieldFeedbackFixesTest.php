<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class DistributorFieldFeedbackFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_customer_persists_normalized_fields_and_writes_before_after_audit_log(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('edit-customer-test')->plainTextToken;

        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $fuwah = Region::query()->where('name', 'فوه')->firstOrFail();

        $customer = Customer::factory()->create([
            'name' => 'بقالة الأمل القديمة',
            'phone' => '967771110001',
            'region_id' => $mukalla->id,
            'address' => 'الشارع القديم',
            'created_by' => $distributor->id,
            'current_balance' => '2500.00',
            'is_active' => true,
        ]);

        $response = $this->withToken($token)->putJson("/api/v1/distributor/customers/{$customer->id}", [
            'name' => 'بقالة الأمل المحدثة',
            'phone' => '٧٧٩٨٨٧٧٦٦',
            'region_id' => $fuwah->id,
            'address' => 'فوه - الشارع العام بجوار الجسر',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'تم تحديث بيانات البقالة بنجاح.')
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.name', 'بقالة الأمل المحدثة')
            ->assertJsonPath('data.phone', '967779887766')
            ->assertJsonPath('data.phone_local', '779887766')
            ->assertJsonPath('data.region_id', $fuwah->id)
            ->assertJsonPath('data.address', 'فوه - الشارع العام بجوار الجسر')
            ->assertJsonPath('data.current_balance', '2500.00');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'بقالة الأمل المحدثة',
            'phone' => '967779887766',
            'region_id' => $fuwah->id,
            'address' => 'فوه - الشارع العام بجوار الجسر',
        ]);

        $audit = AuditLog::query()
            ->where('action', 'customer_updated')
            ->where('entity_type', 'Customer')
            ->where('entity_id', $customer->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($distributor->id, $audit->user_id);
        $this->assertFalse($audit->is_red_flag);

        $this->assertSame('بقالة الأمل القديمة', $audit->old_values['name']);
        $this->assertSame('771110001', $audit->old_values['phone']);
        $this->assertSame('المكلا', $audit->old_values['region']);
        $this->assertSame('الشارع القديم', $audit->old_values['address']);

        $this->assertSame('بقالة الأمل المحدثة', $audit->new_values['name']);
        $this->assertSame('779887766', $audit->new_values['phone']);
        $this->assertSame('فوه', $audit->new_values['region']);
        $this->assertSame('فوه - الشارع العام بجوار الجسر', $audit->new_values['address']);

        $this->assertArrayHasKey('changes', $audit->new_values);
        $this->assertSame('بقالة الأمل القديمة', $audit->new_values['changes']['name']['old']);
        $this->assertSame('بقالة الأمل المحدثة', $audit->new_values['changes']['name']['new']);
        $this->assertStringContainsString('تعديل بيانات البقالة (بقالة الأمل القديمة)', (string) ($audit->new_values['summary'] ?? ''));
        $this->assertStringContainsString('من [771110001] إلى [779887766]', (string) ($audit->new_values['summary'] ?? ''));
    }

    public function test_update_customer_with_unchanged_values_returns_200_and_creates_zero_audit_logs(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('unchanged-customer-test')->plainTextToken;

        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $customer = Customer::factory()->create([
            'name' => 'بقالة ثابتة',
            'phone' => '967773334455',
            'region_id' => $mukalla->id,
            'address' => 'المكلا - الديس',
            'created_by' => $distributor->id,
        ]);

        $auditCountBefore = AuditLog::query()->count();

        $res = $this->withToken($token)->putJson("/api/v1/distributor/customers/{$customer->id}", [
            'name' => '  بقالة ثابتة ',
            'phone' => '+967 773-334-455',
            'region_id' => $mukalla->id,
            'address' => 'المكلا - الديس',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'بقالة ثابتة');

        $this->assertSame($auditCountBefore, AuditLog::query()->count());
    }

    public function test_update_customer_rejects_duplicate_phone_on_another_customer_but_allows_keeping_own_phone(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('dup-phone-update')->plainTextToken;
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();

        $customerA = Customer::factory()->create([
            'name' => 'بقالة ألف',
            'phone' => '967771010101',
            'region_id' => $mukalla->id,
            'created_by' => $distributor->id,
        ]);

        Customer::factory()->create([
            'name' => 'بقالة باء',
            'phone' => '967772020202',
            'region_id' => $mukalla->id,
            'created_by' => $distributor->id,
        ]);

        // Updating A to B's normalized phone MUST return 422 via ApiResponseClass
        $dupRes = $this->withToken($token)->putJson("/api/v1/distributor/customers/{$customerA->id}", [
            'name' => 'بقالة ألف',
            'phone' => '0772020202',
            'region_id' => $mukalla->id,
            'address' => null,
        ]);

        $dupRes->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['phone']]);

        // Keeping A's own phone while changing name MUST succeed cleanly (200)
        $selfKeepRes = $this->withToken($token)->putJson("/api/v1/distributor/customers/{$customerA->id}", [
            'name' => 'بقالة ألف المعدلة',
            'phone' => '771010101',
            'region_id' => $mukalla->id,
            'address' => 'المكلا',
        ]);

        $selfKeepRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'بقالة ألف المعدلة')
            ->assertJsonPath('data.phone', '967771010101');
    }

    public function test_update_customer_ignores_balance_uuid_active_and_creator_tampering(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $otherUser = User::query()->where('role', 'admin')->firstOrFail();
        $token = $distributor->createToken('tamper-guard')->plainTextToken;
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();

        $originalUuid = (string) Str::uuid();
        $customer = Customer::factory()->create([
            'client_uuid' => $originalUuid,
            'name' => 'بقالة محمية',
            'phone' => '967774040404',
            'region_id' => $mukalla->id,
            'created_by' => $distributor->id,
            'current_balance' => '9500.00',
            'is_active' => true,
        ]);

        $tamperRes = $this->withToken($token)->putJson("/api/v1/distributor/customers/{$customer->id}", [
            'name' => 'بقالة محمية معدلة',
            'phone' => '774040404',
            'region_id' => $mukalla->id,
            'address' => 'عنوان جديد',
            'current_balance' => '0.00',
            'client_uuid' => (string) Str::uuid(),
            'is_active' => false,
            'created_by' => $otherUser->id,
        ]);

        $tamperRes->assertOk()
            ->assertJsonPath('data.current_balance', '9500.00')
            ->assertJsonPath('data.client_uuid', $originalUuid);

        $fresh = $customer->fresh();
        $this->assertSame('9500.00', $fresh->current_balance);
        $this->assertSame($originalUuid, $fresh->client_uuid);
        $this->assertTrue($fresh->is_active);
        $this->assertSame($distributor->id, $fresh->created_by);
    }

    public function test_offline_customer_updates_via_batch_sync_updates_customer_and_writes_audit_log(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('sync-customer-update')->plainTextToken;
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $fuwah = Region::query()->where('name', 'فوه')->firstOrFail();

        $existingCustomer = Customer::factory()->create([
            'name' => 'بقالة قبل المزامنة',
            'phone' => '967775050505',
            'region_id' => $mukalla->id,
            'address' => 'موقع قديم',
            'created_by' => $distributor->id,
        ]);

        $offlineNewCustomerUuid = (string) Str::uuid();
        $updateExistingUuid = (string) Str::uuid();
        $updateOfflineNewUuid = (string) Str::uuid();

        $syncRes = $this->withToken($token)->postJson('/api/v1/distributor/sync', [
            'batch_uuid' => (string) Str::uuid(),
            'customers' => [
                [
                    'client_uuid' => $offlineNewCustomerUuid,
                    'name' => 'بقالة أوفلاين أولية',
                    'phone' => '776060606',
                    'region_id' => $mukalla->id,
                    'address' => 'عنوان أولي',
                ],
            ],
            'customer_updates' => [
                [
                    'update_uuid' => $updateExistingUuid,
                    'customer_id' => $existingCustomer->id,
                    'name' => 'بقالة بعد المزامنة',
                    'phone' => '0775050509',
                    'region_id' => $fuwah->id,
                    'address' => 'فوه - بجانب السوق',
                    'device_created_at' => '2026-12-08 14:15:00',
                ],
                [
                    'update_uuid' => $updateOfflineNewUuid,
                    'customer_client_uuid' => $offlineNewCustomerUuid,
                    'name' => 'بقالة أوفلاين مصححة',
                    'phone' => '776060606',
                    'region_id' => $fuwah->id,
                    'address' => 'عنوان مصحح بعد الإنشاء',
                ],
            ],
        ]);

        $syncRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.total', 3)
            ->assertJsonPath('data.summary.synced', 3)
            ->assertJsonPath('data.summary.failed', 0)
            ->assertJsonPath('data.results.customer_updates.0.update_uuid', $updateExistingUuid)
            ->assertJsonPath('data.results.customer_updates.0.status', 'synced')
            ->assertJsonPath('data.results.customer_updates.0.phone', '967775050509')
            ->assertJsonPath('data.results.customer_updates.1.update_uuid', $updateOfflineNewUuid)
            ->assertJsonPath('data.results.customer_updates.1.status', 'synced')
            ->assertJsonPath('data.results.customer_updates.1.name', 'بقالة أوفلاين مصححة');

        $this->assertDatabaseHas('customers', [
            'id' => $existingCustomer->id,
            'name' => 'بقالة بعد المزامنة',
            'phone' => '967775050509',
            'region_id' => $fuwah->id,
            'address' => 'فوه - بجانب السوق',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'customer_updated',
            'entity_type' => 'Customer',
            'entity_id' => $existingCustomer->id,
        ]);

        $offlineCustomer = Customer::query()->where('client_uuid', $offlineNewCustomerUuid)->firstOrFail();
        $this->assertSame('بقالة أوفلاين مصححة', $offlineCustomer->name);
        $this->assertSame($fuwah->id, $offlineCustomer->region_id);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'customer_updated',
            'entity_type' => 'Customer',
            'entity_id' => $offlineCustomer->id,
        ]);
    }

    public function test_customers_index_and_bootstrap_return_customers_sorted_alphabetically_by_name(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('sort-alpha')->plainTextToken;
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();

        // Create intentionally unsorted names starting with ي then ت then أ
        Customer::factory()->create([
            'name' => 'ياسمين للتجارة',
            'region_id' => $mukalla->id,
            'created_by' => $distributor->id,
        ]);
        Customer::factory()->create([
            'name' => 'أبراج حضرموت',
            'region_id' => $mukalla->id,
            'created_by' => $distributor->id,
        ]);

        $customersRes = $this->withToken($token)->getJson('/api/v1/distributor/customers');
        $customersRes->assertOk();
        $apiNames = collect($customersRes->json('data'))->pluck('name')->all();

        $this->assertSame('أبراج حضرموت', $apiNames[0]);
        $this->assertSame('ياسمين للتجارة', $apiNames[count($apiNames) - 1]);

        $bootstrapRes = $this->withToken($token)->getJson('/api/v1/distributor/bootstrap');
        $bootstrapRes->assertOk();
        $bootstrapNames = collect($bootstrapRes->json('data.customers'))->pluck('name')->all();

        $this->assertSame($apiNames, $bootstrapNames);
    }

    public function test_timestamps_use_asia_aden_explicit_offset_without_three_hour_double_shift(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('Asia/Aden', config('app.timezone'));

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('timezone-aden')->plainTextToken;
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        VanStock::query()
            ->where('distributor_id', $distributor->id)
            ->where('product_id', $ulker->id)
            ->update(['quantity_base_units' => 120]);

        $customer = Customer::query()->where('client_uuid', '22222222-2222-4222-8222-222222222201')->firstOrFail();

        // Case 1: Naive local string ("2026-12-08 14:31:00") must be interpreted directly in Asia/Aden (+03:00), NOT +3h -> 17:31
        $invoiceNaiveRes = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'paid_amount' => 5800,
            'currency_code' => 'YER',
            'device_created_at' => '2026-12-08 14:31:00',
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
        ]);

        $invoiceNaiveRes->assertStatus(201);
        $this->assertSame('2026-12-08T14:31:00+03:00', $invoiceNaiveRes->json('data.device_created_at'));
        $this->assertStringEndsWith('+03:00', (string) $invoiceNaiveRes->json('data.created_at'));

        // Case 2: ISO UTC string ("2026-12-08T11:31:00Z") corresponds to 14:31 in Yemen (+03:00)
        $paymentUtcRes = $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 1000,
            'currency_code' => 'YER',
            'device_created_at' => '2026-12-08T11:31:00Z',
        ]);

        $paymentUtcRes->assertStatus(201);
        $this->assertSame('2026-12-08T14:31:00+03:00', $paymentUtcRes->json('data.device_created_at'));
        $this->assertStringEndsWith('+03:00', (string) $paymentUtcRes->json('data.created_at'));
        $this->assertStringEndsWith('+03:00', (string) $paymentUtcRes->json('data.synced_at'));
    }

    public function test_invoice_show_always_returns_cartons_small_units_and_unit_prices_including_legacy_fallbacks(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('invoice-item-breakdown')->plainTextToken;

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail(); // 5800 carton / 500 small / 12 upc
        $rani = Product::query()->where('sku', 'JWS-JUC-001')->firstOrFail();  // 4200 carton / 400 small / 12 upc
        $galaxy = Product::query()->where('sku', 'JWS-CHC-001')->firstOrFail(); // 6000 carton / 550 small / 12 upc

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $ulker->id],
            ['quantity_base_units' => 240, 'updated_at' => now()]
        );
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $rani->id],
            ['quantity_base_units' => 240, 'updated_at' => now()]
        );
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $galaxy->id],
            ['quantity_base_units' => 240, 'updated_at' => now()]
        );

        $customer = Customer::query()->where('client_uuid', '22222222-2222-4222-8222-222222222201')->firstOrFail();

        // 1. Seeded INV-104 (2 cartons Ulker + 8 small Rani)
        $seededInv = Invoice::query()->where('invoice_number', 'INV-104')->firstOrFail();
        $seededRes = $this->withToken($token)->getJson("/api/v1/distributor/invoices/{$seededInv->id}");
        $seededRes->assertOk()
            ->assertJsonPath('data.items.0.cartons_qty', 2)
            ->assertJsonPath('data.items.0.small_units_qty', 0)
            ->assertJsonPath('data.items.0.carton_price', 5800)
            ->assertJsonPath('data.items.0.small_unit_name', 'باكت')
            ->assertJsonPath('data.items.1.cartons_qty', 0)
            ->assertJsonPath('data.items.1.small_units_qty', 8)
            ->assertJsonPath('data.items.1.small_unit_price', 425)
            ->assertJsonPath('data.items.1.small_unit_name', 'باكت');

        // 2. Live mixed-unit, carton-only, and small-unit-only invoice via POS API
        $liveRes = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'paid_amount' => 0,
            'currency_code' => 'YER',
            'items' => [
                ['product_id' => $galaxy->id, 'cartons_qty' => 5, 'small_units_qty' => 4],
                ['product_id' => $ulker->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                ['product_id' => $rani->id, 'cartons_qty' => 0, 'small_units_qty' => 6],
            ],
        ]);
        $liveRes->assertStatus(201);
        $liveId = (int) $liveRes->json('data.id');

        $liveShow = $this->withToken($token)->getJson("/api/v1/distributor/invoices/{$liveId}");
        $liveShow->assertOk();
        $liveItems = collect($liveShow->json('data.items'))->keyBy('product_id');

        $this->assertSame(5, $liveItems[$galaxy->id]['cartons_qty']);
        $this->assertSame(4, $liveItems[$galaxy->id]['small_units_qty']);
        $this->assertSame(6000, $liveItems[$galaxy->id]['carton_price']);
        $this->assertSame(550, $liveItems[$galaxy->id]['small_unit_price']);
        $this->assertSame('باكت', $liveItems[$galaxy->id]['small_unit_name']);

        $this->assertSame(2, $liveItems[$ulker->id]['cartons_qty']);
        $this->assertSame(0, $liveItems[$ulker->id]['small_units_qty']);

        $this->assertSame(0, $liveItems[$rani->id]['cartons_qty']);
        $this->assertSame(6, $liveItems[$rani->id]['small_units_qty']);

        // 3. Legacy/unmigrated DB rows with cartons_qty=0 & small_units_qty=0 MUST fall back cleanly
        $cycle = SettlementCycle::query()->where('distributor_id', $distributor->id)->where('status', 'open')->firstOrFail();
        $legacyInv = Invoice::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'invoice_number' => 'INV-LEGACY-001',
            'distributor_id' => $distributor->id,
            'customer_id' => $customer->id,
            'settlement_cycle_id' => $cycle->id,
            'payment_type' => 'credit',
            'currency_code' => 'YER',
            'exchange_rate' => '1.0000',
            'subtotal_base' => '23200.00',
            'discount_total_base' => '0.00',
            'grand_total_original' => '23200.00',
            'grand_total_base' => '23200.00',
            'paid_amount_original' => '0.00',
            'paid_amount_base' => '0.00',
            'remaining_credit_base' => '23200.00',
            'print_count' => 0,
            'reprint_count' => 0,
            'device_created_at' => now(),
            'synced_at' => now(),
        ]);

        // Legacy row A: base_units_deducted = 29 (2 cartons + 5 small), snapshot prices 0 -> fallback to base_units & product prices
        InvoiceItem::query()->create([
            'invoice_id' => $legacyInv->id,
            'product_id' => $ulker->id,
            'unit_type' => 'mixed',
            'quantity' => 0,
            'cartons_qty' => 0,
            'small_units_qty' => 0,
            'base_units_deducted' => 29,
            'unit_price_snapshot' => '0.00',
            'carton_price_snapshot' => '0.00',
            'small_unit_price_snapshot' => '0.00',
            'is_clearance' => false,
            'discount_amount_base' => '0.00',
            'line_total_base' => '14100.00',
        ]);

        // Legacy row B: quantity=0, base_units=0, snapshot prices 0, ONLY line_total_base = 8,400.00 (2 cartons * 4,200)
        InvoiceItem::query()->create([
            'invoice_id' => $legacyInv->id,
            'product_id' => $rani->id,
            'unit_type' => 'carton',
            'quantity' => 0,
            'cartons_qty' => 0,
            'small_units_qty' => 0,
            'base_units_deducted' => 0,
            'unit_price_snapshot' => '0.00',
            'carton_price_snapshot' => '0.00',
            'small_unit_price_snapshot' => '0.00',
            'is_clearance' => false,
            'discount_amount_base' => '0.00',
            'line_total_base' => '8400.00',
        ]);

        $legacyShow = $this->withToken($token)->getJson("/api/v1/distributor/invoices/{$legacyInv->id}");
        $legacyShow->assertOk();
        $legacyItems = collect($legacyShow->json('data.items'))->keyBy('product_id');

        $this->assertSame(2, $legacyItems[$ulker->id]['cartons_qty']);
        $this->assertSame(5, $legacyItems[$ulker->id]['small_units_qty']);
        $this->assertSame(5800, $legacyItems[$ulker->id]['carton_price']);
        $this->assertSame(500, $legacyItems[$ulker->id]['small_unit_price']);
        $this->assertSame('باكت', $legacyItems[$ulker->id]['small_unit_name']);

        $this->assertSame(2, $legacyItems[$rani->id]['cartons_qty']);
        $this->assertSame(0, $legacyItems[$rani->id]['small_units_qty']);
        $this->assertSame(4200, $legacyItems[$rani->id]['carton_price']);
        $this->assertSame(400, $legacyItems[$rani->id]['small_unit_price']);
    }

    public function test_statement_reconciles_opening_balance_and_seeded_store_ledger_totals(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('reconcile-statement-test')->plainTextToken;
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();

        // 1. Seeded store بقالة الريان (current_balance = 54,500) MUST have matching opening_balance entry & totals
        $rayan = Customer::query()->where('name', 'بقالة الريان')->firstOrFail();

        $this->withToken($token)
            ->getJson("/api/v1/distributor/customers/{$rayan->id}/statement")
            ->assertOk()
            ->assertJsonPath('data.summary.total_debit', '54500.00')
            ->assertJsonPath('data.summary.total_credit', '0.00')
            ->assertJsonPath('data.summary.current_balance', '54500.00')
            ->assertJsonCount(1, 'data.entries')
            ->assertJsonPath('data.entries.0.entry_type', 'opening_balance')
            ->assertJsonPath('data.entries.0.type_label', 'رصيد افتتاحي')
            ->assertJsonPath('data.entries.0.is_printable', false)
            ->assertJsonPath('data.entries.0.debit', '54500.00')
            ->assertJsonPath('data.entries.0.running_balance', '54500.00');

        // 2. Seeded store بقالة الأمل must reconcile total_debit (20,000) - total_credit (5,000) === 15,000
        $amal = Customer::query()->where('name', 'بقالة الأمل')->firstOrFail();

        $this->withToken($token)
            ->getJson("/api/v1/distributor/customers/{$amal->id}/statement")
            ->assertOk()
            ->assertJsonPath('data.summary.total_debit', '20000.00')
            ->assertJsonPath('data.summary.total_credit', '5000.00')
            ->assertJsonPath('data.summary.current_balance', '15000.00')
            ->assertJsonCount(3, 'data.entries')
            ->assertJsonPath('data.entries.0.entry_type', 'opening_balance')
            ->assertJsonPath('data.entries.0.running_balance', '5000.00')
            ->assertJsonPath('data.entries.1.entry_type', 'invoice')
            ->assertJsonPath('data.entries.1.is_printable', true)
            ->assertJsonPath('data.entries.2.entry_type', 'payment')
            ->assertJsonPath('data.entries.2.is_printable', true);

        // 3. Unreconciled customer created directly with balance 54,500 and zero ledger entries auto-reconciles idempotently
        $unreconciled = Customer::factory()->create([
            'name' => 'بقالة برصيد غير مرحل',
            'phone' => '967778889900',
            'region_id' => $mukalla->id,
            'created_by' => $distributor->id,
            'current_balance' => '54500.00',
        ]);

        $this->assertSame(0, CustomerLedgerEntry::query()->where('customer_id', $unreconciled->id)->count());

        $this->withToken($token)
            ->getJson("/api/v1/distributor/customers/{$unreconciled->id}/statement")
            ->assertOk()
            ->assertJsonPath('data.summary.total_debit', '54500.00')
            ->assertJsonPath('data.summary.total_credit', '0.00')
            ->assertJsonPath('data.summary.current_balance', '54500.00')
            ->assertJsonCount(1, 'data.entries')
            ->assertJsonPath('data.entries.0.entry_type', 'opening_balance')
            ->assertJsonPath('data.entries.0.type_label', 'رصيد افتتاحي')
            ->assertJsonPath('data.entries.0.is_printable', false);

        // Calling statement again must remain idempotent (still 1 opening_balance row)
        $this->withToken($token)
            ->getJson("/api/v1/distributor/customers/{$unreconciled->id}/statement")
            ->assertOk()
            ->assertJsonCount(1, 'data.entries');
    }

    public function test_relief_distributor_sees_full_customer_ledger_and_type_filter_preserves_summary_totals(): void
    {
        $this->seed(DatabaseSeeder::class);

        $mukallaId = Region::query()->where('name', 'المكلا')->value('id');
        $reliefDistributor = User::query()->create([
            'name' => 'موزع بديل',
            'phone' => '967770000099',
            'password' => bcrypt('password'),
            'role' => 'distributor',
            'region_id' => $mukallaId,
            'is_active' => true,
        ]);
        $reliefDistributor->assignedRegions()->sync([$mukallaId]);
        $reliefToken = $reliefDistributor->createToken('relief-test')->plainTextToken;

        $amal = Customer::query()->where('name', 'بقالة الأمل')->firstOrFail();

        $this->withToken($reliefToken)
            ->getJson("/api/v1/distributor/customers/{$amal->id}/statement?type=payment")
            ->assertOk()
            ->assertJsonCount(1, 'data.entries')
            ->assertJsonPath('data.entries.0.entry_type', 'payment')
            ->assertJsonPath('data.summary.total_debit', '20000.00')
            ->assertJsonPath('data.summary.total_credit', '5000.00')
            ->assertJsonPath('data.summary.current_balance', '15000.00');
    }

    public function test_bootstrap_preloads_customer_ledger_totals_and_embedded_receipts_and_statement_embeds_full_items(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('offline-statement-bootstrap-test')->plainTextToken;

        $bootstrap = $this->withToken($token)->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $customersByName = collect($bootstrap->json('data.customers'))->keyBy('name');

        // بقالة الأمل has opening_balance + invoice (#104 with 2 items) + payment (#52)
        $amalBoot = $customersByName->get('بقالة الأمل');
        $this->assertNotNull($amalBoot);
        $this->assertEquals(20000.0, (float) $amalBoot['total_debit']);
        $this->assertEquals(5000.0, (float) $amalBoot['total_credit']);
        $this->assertCount(3, $amalBoot['recent_ledger_entries']);

        // Ordered newest first in bootstrap.recent_ledger_entries
        $latestEntry = $amalBoot['recent_ledger_entries'][0];
        $this->assertSame('payment', $latestEntry['entry_type']);
        $this->assertNotEmpty($latestEntry['payment']);
        $this->assertSame('RCP-52', $latestEntry['payment']['receipt_number']);

        $invoiceEntry = collect($amalBoot['recent_ledger_entries'])->firstWhere('entry_type', 'invoice');
        $this->assertNotNull($invoiceEntry);
        $this->assertNotEmpty($invoiceEntry['invoice']);
        $this->assertSame('INV-104', $invoiceEntry['invoice']['invoice_number']);
        $this->assertCount(2, $invoiceEntry['invoice']['items']);
        $this->assertSame(2, $invoiceEntry['invoice']['items'][0]['cartons_qty']);
        $this->assertSame(8, $invoiceEntry['invoice']['items'][1]['small_units_qty']);

        // بقالة الريان must carry preloaded 54,500 total_debit + opening_balance entry for offline view
        $rayanBoot = $customersByName->get('بقالة الريان');
        $this->assertNotNull($rayanBoot);
        $this->assertEquals(54500.0, (float) $rayanBoot['total_debit']);
        $this->assertEquals(0.0, (float) $rayanBoot['total_credit']);
        $this->assertCount(1, $rayanBoot['recent_ledger_entries']);
        $this->assertSame('opening_balance', $rayanBoot['recent_ledger_entries'][0]['entry_type']);
        $this->assertSame('رصيد افتتاحي', $rayanBoot['recent_ledger_entries'][0]['type_label']);
        $this->assertFalse($rayanBoot['recent_ledger_entries'][0]['is_printable']);

        // Statement endpoint must also embed full invoice.items & payment directly inside each ledger entry
        $amal = Customer::query()->where('name', 'بقالة الأمل')->firstOrFail();
        $stmtRes = $this->withToken($token)
            ->getJson("/api/v1/distributor/customers/{$amal->id}/statement")
            ->assertOk();

        $stmtEntries = $stmtRes->json('data.entries');
        $this->assertCount(3, $stmtEntries);
        $this->assertSame('opening_balance', $stmtEntries[0]['entry_type']);
        $this->assertFalse($stmtEntries[0]['has_receipt']);

        $this->assertSame('invoice', $stmtEntries[1]['entry_type']);
        $this->assertTrue($stmtEntries[1]['has_receipt']);
        $this->assertCount(2, $stmtEntries[1]['invoice']['items']);
        $this->assertSame('باكت', $stmtEntries[1]['invoice']['items'][0]['small_unit_name']);

        $this->assertSame('payment', $stmtEntries[2]['entry_type']);
        $this->assertTrue($stmtEntries[2]['has_receipt']);
        $this->assertSame('5000.00', $stmtEntries[2]['payment']['amount_base']);
    }

    public function test_distributor_route_isolation_and_relief_distributor_handoff(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributorA = User::query()->where('phone', '967770000002')->firstOrFail();
        $tokenA = $distributorA->createToken('route-isolation-a')->plainTextToken;

        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $fuwah = Region::query()->where('name', 'فوه')->firstOrFail();
        $shihr = Region::query()->where('name', 'الشحر')->firstOrFail();

        $saadaShihr = Customer::query()->where('name', 'بقالة السعادة')->firstOrFail();
        $this->assertSame($shihr->id, $saadaShihr->region_id);

        // 1. Distributor A (assigned to المكلا + فوه) sees ONLY المكلا + فوه and their stores in bootstrap & GET /customers
        $bootRes = $this->withToken($tokenA)->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $bootRegionIds = collect($bootRes->json('data.regions'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$mukalla->id, $fuwah->id], $bootRegionIds);
        $this->assertNotContains($shihr->id, $bootRegionIds);

        $bootCustomerNames = collect($bootRes->json('data.customers'))->pluck('name')->all();
        $this->assertContains('بقالة الأمل', $bootCustomerNames);
        $this->assertContains('بقالة الخير', $bootCustomerNames);
        $this->assertNotContains('بقالة السعادة', $bootCustomerNames);

        $custRes = $this->withToken($tokenA)->getJson('/api/v1/distributor/customers')->assertOk();
        $this->assertNotContains('بقالة السعادة', collect($custRes->json('data'))->pluck('name')->all());

        // 2. Distributor A attempting to create a store in الشحر receives 422 via ApiResponseClass
        $this->withToken($tokenA)->postJson('/api/v1/distributor/customers', [
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة خارج الخط',
            'region_id' => $shihr->id,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['region_id']]);

        // 3. Distributor A attempting to update, view statement, invoice, or pay بقالة السعادة (الشحر) receives 403
        $this->withToken($tokenA)->putJson("/api/v1/distributor/customers/{$saadaShihr->id}", [
            'name' => 'محاولة تعديل',
            'region_id' => $mukalla->id,
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withToken($tokenA)->getJson("/api/v1/distributor/customers/{$saadaShihr->id}/statement")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();

        $this->withToken($tokenA)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $saadaShihr->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withToken($tokenA)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $saadaShihr->id,
            'amount' => 1000,
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        // 3b. Distributor 2 (no open settlement cycle, الشحر only) also receives 403 on out-of-route invoice/payment (not 422)
        $distributorShihr = User::query()->where('phone', '967770000003')->firstOrFail();
        $tokenShihr = $distributorShihr->createToken('route-isolation-shihr')->plainTextToken;
        $amalMukalla = Customer::query()->where('name', 'بقالة الأمل')->firstOrFail();

        Auth::forgetGuards();

        $this->withToken($tokenShihr)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $amalMukalla->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withToken($tokenShihr)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $amalMukalla->id,
            'amount' => 1000,
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        // 4. Relief Distributor B assigned to المكلا sees المكلا stores & existing balances/statements and issues invoices under Distributor B
        $distributorB = User::factory()->create([
            'name' => 'موزع إغاثة المكلا',
            'phone' => '967770000088',
            'role' => 'distributor',
            'region_id' => $mukalla->id,
            'is_active' => true,
        ]);
        $distributorB->assignedRegions()->sync([$mukalla->id]);

        SettlementCycle::query()->create([
            'distributor_id' => $distributorB->id,
            'status' => 'open',
            'opened_at' => now(),
            'expected_cash' => '0.00',
            'received_cash' => '0.00',
            'cash_variance' => '0.00',
        ]);
        VanStock::query()->create([
            'distributor_id' => $distributorB->id,
            'product_id' => $ulker->id,
            'quantity_base_units' => 24,
            'updated_at' => now(),
        ]);

        $tokenB = $distributorB->createToken('relief-b')->plainTextToken;
        $rayan = Customer::query()->where('name', 'بقالة الريان')->firstOrFail();

        Auth::forgetGuards();

        $this->withToken($tokenB)
            ->getJson("/api/v1/distributor/customers/{$rayan->id}/statement")
            ->assertOk()
            ->assertJsonPath('data.customer.current_balance', '54500.00')
            ->assertJsonPath('data.summary.total_debit', '54500.00');

        $invBRes = $this->withToken($tokenB)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $rayan->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
            'paid_amount' => 0,
        ])->assertStatus(201);

        $invBRes->assertJsonPath('data.distributor_id', $distributorB->id);
        $this->assertDatabaseHas('invoices', [
            'id' => $invBRes->json('data.id'),
            'distributor_id' => $distributorB->id,
            'customer_id' => $rayan->id,
        ]);

        // 5. Verify RTL right accent border CSS, 8px spacing, offline cycle guards, and sw.js v13 cache version
        $overrideCss = (string) file_get_contents(public_path('assets/css/distributor-overrides.css'));
        $this->assertStringContainsString('border-right-width: 4px !important', $overrideCss);
        $this->assertStringContainsString('margin-bottom: 8px !important', $overrideCss);
        $this->assertStringContainsString('.jawas-ledger-list > .jawas-ledger-card:last-child', $overrideCss);
        $this->assertStringContainsString('border-right-color: #f43f5e !important', $overrideCss);
        $this->assertStringContainsString('border-right-color: #10b981 !important', $overrideCss);
        $this->assertStringNotContainsString('border-left-width: 4px', $overrideCss);
        $this->assertStringContainsString('.jawas-custody-toolbar', $overrideCss);
        $this->assertStringContainsString('.jawas-custody-row-active', $overrideCss);
        $this->assertStringContainsString('jawas-distributor-pwa-v17', (string) file_get_contents(public_path('sw.js')));
        $this->assertStringContainsString('NO_OPEN_SETTLEMENT_CYCLE', (string) file_get_contents(public_path('js/jawas-offline.js')));
    }
}
