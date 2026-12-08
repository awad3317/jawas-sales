<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $shihr = Region::query()->where('name', 'الشحر')->firstOrFail();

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
                    'region_id' => $shihr->id,
                    'address' => 'الشحر - بجانب السوق',
                    'device_created_at' => '2026-12-08 14:15:00',
                ],
                [
                    'update_uuid' => $updateOfflineNewUuid,
                    'customer_client_uuid' => $offlineNewCustomerUuid,
                    'name' => 'بقالة أوفلاين مصححة',
                    'phone' => '776060606',
                    'region_id' => $shihr->id,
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
            'region_id' => $shihr->id,
            'address' => 'الشحر - بجانب السوق',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'customer_updated',
            'entity_type' => 'Customer',
            'entity_id' => $existingCustomer->id,
        ]);

        $offlineCustomer = Customer::query()->where('client_uuid', $offlineNewCustomerUuid)->firstOrFail();
        $this->assertSame('بقالة أوفلاين مصححة', $offlineCustomer->name);
        $this->assertSame($shihr->id, $offlineCustomer->region_id);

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
}
