<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DistributorPhase2ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_create_idempotency_validation_and_query_filtering(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase2-customers')->plainTextToken;

        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $fuwah = Region::query()->where('name', 'فوه')->firstOrFail();

        // Add an inactive customer to ensure GET /customers never exposes inactive records
        Customer::factory()->create([
            'name' => 'بقالة مغلقة',
            'phone' => '967779999999',
            'region_id' => $mukalla->id,
            'created_by' => $distributor->id,
            'current_balance' => '50000.00',
            'is_active' => false,
        ]);

        $initialActiveCount = Customer::query()->where('is_active', true)->count();
        $clientUuid = (string) Str::uuid();

        // 1. First POST /customers creates the record (HTTP 201)
        $createResponse = $this->withToken($token)->postJson('/api/v1/distributor/customers', [
            'client_uuid' => $clientUuid,
            'name' => 'بقالة التوفيق الحديثة',
            'phone' => '967778887766',
            'region_id' => $fuwah->id,
            'device_created_at' => now()->subMinutes(10)->toIso8601String(),
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.client_uuid', $clientUuid)
            ->assertJsonPath('data.name', 'بقالة التوفيق الحديثة')
            ->assertJsonPath('data.phone', '967778887766')
            ->assertJsonPath('data.region_id', $fuwah->id)
            ->assertJsonPath('data.current_balance', '0.00')
            ->assertJsonPath('data.credit_limit', '0.00');

        $createdId = $createResponse->json('data.id');
        $this->assertSame($initialActiveCount + 1, Customer::query()->where('is_active', true)->count());
        $this->assertDatabaseHas('customers', [
            'id' => $createdId,
            'created_by' => $distributor->id,
            'is_active' => true,
        ]);

        // 2. Idempotent retry with same client_uuid returns HTTP 200 without duplicating
        $retryResponse = $this->withToken($token)->postJson('/api/v1/distributor/customers', [
            'client_uuid' => $clientUuid,
            'name' => 'بقالة التوفيق الحديثة',
            'phone' => '967778887766',
            'region_id' => $fuwah->id,
        ]);

        $retryResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $createdId)
            ->assertJsonPath('data.client_uuid', $clientUuid);

        $this->assertSame($initialActiveCount + 1, Customer::query()->where('is_active', true)->count());

        // 3. Validation error returns 422 via ApiResponseClass
        $this->withToken($token)->postJson('/api/v1/distributor/customers', [
            'client_uuid' => 'invalid-uuid',
            'name' => '',
            'region_id' => 999999,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['client_uuid', 'name', 'region_id'],
            ]);

        // 4. GET /customers filters: region_id, search (name & phone), and has_debt=1
        $this->withToken($token)
            ->getJson('/api/v1/distributor/customers')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(7, 'data');

        $this->withToken($token)
            ->getJson('/api/v1/distributor/customers?region_id='.$fuwah->id)
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->withToken($token)
            ->getJson('/api/v1/distributor/customers?search='.urlencode('التوفيق'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.client_uuid', $clientUuid);

        $this->withToken($token)
            ->getJson('/api/v1/distributor/customers?search=772345678')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'سوبر ماركت النور');

        $this->withToken($token)
            ->getJson('/api/v1/distributor/customers?has_debt=1')
            ->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_receive_custody_with_uploaded_file_increments_van_stock_logs_movements_and_is_idempotent(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase2-custody-file')->plainTextToken;

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail(); // 5,800 / carton (12 units), initial stock = 105
        $rani = Product::query()->where('sku', 'JWS-JUC-001')->firstOrFail();  // 4,200 / carton (12 units), initial stock = 134

        $custodyUuid = (string) Str::uuid();
        $photo = UploadedFile::fake()->image('paper-invoice-5001.jpg', 700, 900);

        // 5 * 5800 (29,000) + 5 * 4200 (21,000) = 50,000.00 YER (exact match)
        $payload = [
            'client_uuid' => $custodyUuid,
            'paper_invoice_number' => '5001',
            'paper_invoice_total' => '50000.00',
            'device_created_at' => now()->subMinutes(5)->toIso8601String(),
            'paper_photo' => $photo,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 5],
                ['product_id' => $rani->id, 'cartons_qty' => 5],
            ],
        ];

        $response = $this->withToken($token)->post('/api/v1/distributor/custodies', $payload, [
            'Accept' => 'application/json',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.client_uuid', $custodyUuid)
            ->assertJsonPath('data.paper_invoice_number', '5001')
            ->assertJsonPath('data.paper_invoice_total', '50000.00')
            ->assertJsonPath('data.calculated_total', '50000.00')
            ->assertJsonPath('data.is_matched', true)
            ->assertJsonPath('data.is_locked', true)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonCount(4, 'data.van_stocks');

        $custodyId = (int) $response->json('data.id');
        $storedPhotoPath = (string) $response->json('data.paper_photo_path');

        $this->assertMatchesRegularExpression('#^custodies/\d{4}/\d{2}/[0-9a-f\-]{36}\.jpg$#', $storedPhotoPath);
        Storage::disk('local')->assertExists($storedPhotoPath);

        // Verify van_stocks incremented in base units: Ulker 105 + 60 = 165, Rani 134 + 60 = 194
        $this->assertSame(
            165,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );
        $this->assertSame(
            194,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $rani->id)->value('quantity_base_units')
        );

        // Verify StockMovement ledger records
        $this->assertDatabaseHas('stock_movements', [
            'distributor_id' => $distributor->id,
            'product_id' => $ulker->id,
            'movement_type' => 'custody_in',
            'reference_type' => 'custody',
            'reference_id' => $custodyId,
            'quantity_change' => 60,
            'balance_after' => 165,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'distributor_id' => $distributor->id,
            'product_id' => $rani->id,
            'movement_type' => 'custody_in',
            'reference_type' => 'custody',
            'reference_id' => $custodyId,
            'quantity_change' => 60,
            'balance_after' => 194,
        ]);

        // Matched custody must NOT create a red-flag audit log
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'custody_mismatch',
            'entity_id' => $custodyId,
        ]);

        $movementsCountAfterFirst = StockMovement::query()->count();
        $filesCountAfterFirst = count(Storage::disk('local')->allFiles('custodies'));

        // Idempotent retry with the same client_uuid returns HTTP 200 without doubling stock or storing extra file
        $retryResponse = $this->withToken($token)->post('/api/v1/distributor/custodies', [
            'client_uuid' => $custodyUuid,
            'paper_invoice_number' => '5001',
            'paper_invoice_total' => '50000.00',
            'device_created_at' => now()->toIso8601String(),
            'paper_photo' => UploadedFile::fake()->image('retry.jpg', 400, 400),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 5],
                ['product_id' => $rani->id, 'cartons_qty' => 5],
            ],
        ], ['Accept' => 'application/json']);

        $retryResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $custodyId);

        $this->assertSame(
            165,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );
        $this->assertSame($movementsCountAfterFirst, StockMovement::query()->count());
        $this->assertSame($filesCountAfterFirst, count(Storage::disk('local')->allFiles('custodies')));
    }

    public function test_receive_custody_with_base64_photo_and_mismatch_logs_red_flag_audit_and_lists_custodies(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase2-custody-base64')->plainTextToken;

        $tiffany = Product::query()->where('sku', 'JWS-BSC-002')->firstOrFail(); // 4,000 / carton (12 units), initial stock = 25

        $pngTemp = UploadedFile::fake()->image('invoice-5002.png', 500, 700);
        $base64Png = 'data:image/png;base64,'.base64_encode((string) file_get_contents($pngTemp->getRealPath()));

        $custodyUuid = (string) Str::uuid();

        // Calculated: 3 * 4,000 = 12,000.00 YER vs Paper: 16,000.00 YER -> mismatch!
        $response = $this->withToken($token)->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => $custodyUuid,
            'paper_invoice_number' => '5002',
            'paper_invoice_total' => 16000,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => $base64Png,
            'items' => [
                ['product_id' => $tiffany->id, 'cartons_qty' => 3],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.paper_invoice_total', '16000.00')
            ->assertJsonPath('data.calculated_total', '12000.00')
            ->assertJsonPath('data.is_matched', false)
            ->assertJsonPath('data.is_locked', true);

        $custodyId = (int) $response->json('data.id');
        $photoPath = (string) $response->json('data.paper_photo_path');

        $this->assertMatchesRegularExpression('#^custodies/\d{4}/\d{2}/[0-9a-f\-]{36}\.png$#', $photoPath);
        Storage::disk('local')->assertExists($photoPath);

        // Tiffany stock incremented by 3 * 12 = 36 -> 25 + 36 = 61
        $this->assertSame(
            61,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $tiffany->id)->value('quantity_base_units')
        );

        // Red-flag AuditLog created
        $auditLog = AuditLog::query()
            ->where('action', 'custody_mismatch')
            ->where('entity_type', 'Custody')
            ->where('entity_id', $custodyId)
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertTrue($auditLog->is_red_flag);
        $this->assertSame($distributor->id, $auditLog->user_id);
        $this->assertSame('16000.00', $auditLog->new_values['paper_invoice_total']);
        $this->assertSame('12000.00', $auditLog->new_values['calculated_total']);

        // GET /custodies lists distributor's custodies latest first with items & product details
        $listResponse = $this->withToken($token)->getJson('/api/v1/distributor/custodies');
        $listResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $custodyId)
            ->assertJsonPath('data.0.items.0.product_name', 'ويفر تيفاني');
    }

    public function test_receive_custody_rejected_when_distributor_has_no_open_settlement_cycle(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $distributor->createToken('phase2-closed-cycle')->plainTextToken;

        // Close all open cycles for this distributor
        SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => $admin->id,
            ]);

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $initialCustodiesCount = Custody::query()->count();

        $response = $this->withToken($token)->post('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'paper_invoice_number' => '5099',
            'paper_invoice_total' => '5800.00',
            'device_created_at' => now()->toIso8601String(),
            'paper_photo' => UploadedFile::fake()->image('invoice-5099.jpg', 400, 400),
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1],
            ],
        ], ['Accept' => 'application/json']);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'لا توجد دورة تصفية مفتوحة للموزع حالياً.');

        $this->assertSame($initialCustodiesCount, Custody::query()->count());
        $this->assertCount(0, Storage::disk('local')->allFiles('custodies'));
    }
}
