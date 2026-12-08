<?php

namespace Tests\Feature;

use App\Models\ClearanceDiscount;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use App\Models\VanStock;
use App\Services\ImageStorageService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class DistributorPhase1ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_distributor_can_login_update_device_id_fetch_me_and_revoke_token_on_logout(): void
    {
        $this->seed(DatabaseSeeder::class);

        $loginResponse = $this->postJson('/api/v1/distributor/auth/login', [
            'phone' => '967770000002',
            'password' => 'password',
            'device_id' => 'POSTMAN-ANDROID-99',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.distributor.name', 'أحمد باوزير')
            ->assertJsonPath('data.distributor.phone', '967770000002')
            ->assertJsonPath('data.distributor.device_id', 'POSTMAN-ANDROID-99')
            ->assertJsonPath('data.settlement_cycle.status', 'open')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'token_type',
                    'distributor' => ['id', 'name', 'phone', 'role', 'region_id', 'region_name', 'device_id', 'is_active'],
                    'settlement_cycle' => ['id', 'distributor_id', 'status', 'opened_at', 'expected_cash'],
                ],
            ]);

        $token = (string) $loginResponse->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseHas('users', [
            'phone' => '967770000002',
            'device_id' => 'POSTMAN-ANDROID-99',
        ]);

        // GET /auth/me with Bearer token
        $this->withToken($token)
            ->getJson('/api/v1/distributor/auth/me')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.distributor.phone', '967770000002')
            ->assertJsonPath('data.settlement_cycle.status', 'open');

        // POST /auth/logout revokes the token
        $this->withToken($token)
            ->postJson('/api/v1/distributor/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(0, DB::table('personal_access_tokens')->count());

        Auth::forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/distributor/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_login_rejects_invalid_credentials_inactive_users_non_distributors_and_invalid_payloads(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. Invalid password -> 401
        $this->postJson('/api/v1/distributor/auth/login', [
            'phone' => '967770000002',
            'password' => 'wrong-password',
        ])->assertStatus(401)
            ->assertJsonPath('success', false);

        // 2. Admin user -> 403
        $this->postJson('/api/v1/distributor/auth/login', [
            'phone' => '967770000001',
            'password' => 'password',
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        // 3. Inactive distributor -> 403
        $inactiveDistributor = User::factory()->create([
            'phone' => '967770000999',
            'role' => 'distributor',
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/distributor/auth/login', [
            'phone' => $inactiveDistributor->phone,
            'password' => 'password',
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        // 4. Validation failure -> 422 via ApiResponseClass
        $this->postJson('/api/v1/distributor/auth/login', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['phone', 'password'],
            ]);

        // 5. EnsureDistributor blocks admin token & deactivated distributor token on protected endpoints
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-test')->plainTextToken;

        $this->withToken($adminToken)
            ->getJson('/api/v1/distributor/bootstrap')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        // 6. Unknown API endpoint returns 404 via ApiResponseClass
        $this->getJson('/api/v1/distributor/unknown-route')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_bootstrap_requires_bearer_token_and_returns_complete_scoped_payload_with_zero_n_plus_one_queries(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Unauthenticated requests (even without Accept: application/json header like raw Postman) return 401 JSON
        $this->get('/api/v1/distributor/bootstrap')
            ->assertStatus(401)
            ->assertJsonPath('success', false);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $otherDistributor = User::factory()->create(['role' => 'distributor', 'is_active' => true]);

        // Add an inactive region, an exhausted discount, a discount for another distributor, and a global discount
        Region::factory()->create(['name' => 'منطقة غير نشطة', 'is_active' => false]);

        $rani = Product::query()->where('sku', 'JWS-JUC-001')->firstOrFail();
        $galaxy = Product::query()->where('sku', 'JWS-CHC-001')->firstOrFail();

        // Global active clearance discount (distributor_id IS NULL) -> MUST be included
        ClearanceDiscount::query()->create([
            'product_id' => $rani->id,
            'distributor_id' => null,
            'clearance_carton_price' => '3800.00',
            'max_base_units' => 24,
            'used_base_units' => 12,
            'is_active' => true,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'created_by' => $admin->id,
        ]);

        // Exhausted clearance discount (used_base_units == max_base_units) -> MUST be excluded
        ClearanceDiscount::query()->create([
            'product_id' => $galaxy->id,
            'distributor_id' => $distributor->id,
            'clearance_carton_price' => '4900.00',
            'max_base_units' => 12,
            'used_base_units' => 12,
            'is_active' => true,
            'starts_at' => now()->subHour(),
            'created_by' => $admin->id,
        ]);

        // Other distributor's clearance discount -> MUST be excluded
        ClearanceDiscount::query()->create([
            'product_id' => $galaxy->id,
            'distributor_id' => $otherDistributor->id,
            'clearance_carton_price' => '4800.00',
            'max_base_units' => 24,
            'used_base_units' => 0,
            'is_active' => true,
            'starts_at' => now()->subHour(),
            'created_by' => $admin->id,
        ]);

        $token = $distributor->createToken('postman-test')->plainTextToken;

        Model::preventLazyLoading(true);

        try {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $response = $this->withToken($token)->getJson('/api/v1/distributor/bootstrap');
            $baselineQueryCount = count(DB::getQueryLog());

            $response->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.distributor.name', 'أحمد باوزير')
                ->assertJsonPath('data.settlement_cycle.status', 'open')
                ->assertJsonCount(3, 'data.currencies')
                ->assertJsonCount(2, 'data.regions')
                ->assertJsonCount(3, 'data.categories')
                ->assertJsonCount(4, 'data.products')
                ->assertJsonCount(4, 'data.van_stocks')
                ->assertJsonCount(5, 'data.customers')
                ->assertJsonPath('data.currencies.0.code', 'YER')
                ->assertJsonPath('data.currencies.0.is_base', true)
                ->assertJsonPath('data.van_stocks.0.quantity_base_units', 105)
                ->assertJsonPath('data.van_stocks.0.cartons', 8)
                ->assertJsonPath('data.van_stocks.0.packets', 9)
                ->assertJsonPath('data.van_stocks.0.formatted', '8 كرتون و 9 باكت')
                ->assertJsonStructure([
                    'success',
                    'message',
                    'data' => [
                        'server_time',
                        'rates_version',
                        'distributor',
                        'settlement_cycle',
                        'currencies',
                        'regions',
                        'categories',
                        'products',
                        'van_stocks',
                        'customers',
                    ],
                ]);

            $this->assertNotEmpty($response->json('data.rates_version'));

            $productsPayload = collect($response->json('data.products'))->keyBy('sku');
            $this->assertCount(1, $productsPayload['JWS-BSC-001']['clearance_discounts']);
            $this->assertCount(1, $productsPayload['JWS-JUC-001']['clearance_discounts']);
            $this->assertCount(0, $productsPayload['JWS-CHC-001']['clearance_discounts']);

            // Scale dataset and verify query count remains strictly constant (zero N+1)
            $extraProducts = Product::factory()->count(15)->create([
                'category_id' => $rani->category_id,
                'is_active' => true,
            ]);

            foreach ($extraProducts as $extraProduct) {
                VanStock::query()->create([
                    'distributor_id' => $distributor->id,
                    'product_id' => $extraProduct->id,
                    'quantity_base_units' => 30,
                    'updated_at' => now(),
                ]);

                ClearanceDiscount::query()->create([
                    'product_id' => $extraProduct->id,
                    'distributor_id' => null,
                    'clearance_carton_price' => '3900.00',
                    'max_base_units' => 24,
                    'used_base_units' => 0,
                    'is_active' => true,
                    'starts_at' => now()->subHour(),
                    'created_by' => $admin->id,
                ]);
            }

            Customer::factory()->count(15)->create([
                'region_id' => $distributor->region_id,
                'created_by' => $distributor->id,
                'is_active' => true,
            ]);

            Auth::forgetGuards();
            DB::flushQueryLog();

            $scaledResponse = $this->withToken($token)->getJson('/api/v1/distributor/bootstrap');
            $scaledQueryCount = count(DB::getQueryLog());

            $scaledResponse->assertOk()
                ->assertJsonCount(19, 'data.products')
                ->assertJsonCount(19, 'data.van_stocks')
                ->assertJsonCount(20, 'data.customers');

            $this->assertLessThanOrEqual(
                $baselineQueryCount,
                $scaledQueryCount,
                'Bootstrap endpoint triggered N+1 queries when dataset scaled.'
            );
            $this->assertLessThanOrEqual(13, $scaledQueryCount);
        } finally {
            Model::preventLazyLoading(false);
            DB::disableQueryLog();
        }
    }

    public function test_image_storage_service_handles_uploaded_files_base64_validation_and_deletion(): void
    {
        Storage::fake('local');
        $service = app(ImageStorageService::class);

        // 1. Store UploadedFile (JPEG)
        $uploadedJpeg = UploadedFile::fake()->image('custody-invoice.jpg', 600, 800);
        $storedPath = $service->storeUploadedFile($uploadedJpeg, 'custodies');

        $this->assertMatchesRegularExpression('#^custodies/\d{4}/\d{2}/[0-9a-f\-]{36}\.jpg$#', $storedPath);
        $this->assertTrue($service->exists($storedPath));
        Storage::disk('local')->assertExists($storedPath);

        // 2. Store Base64 PNG (with data URI header)
        $pngFile = UploadedFile::fake()->image('receipt.png', 200, 200);
        $pngBinary = (string) file_get_contents($pngFile->getRealPath());
        $dataUri = 'data:image/png;base64,'.base64_encode($pngBinary);

        $base64StoredPath = $service->storeBase64Image($dataUri, 'custodies');
        $this->assertMatchesRegularExpression('#^custodies/\d{4}/\d{2}/[0-9a-f\-]{36}\.png$#', $base64StoredPath);
        $this->assertTrue($service->exists($base64StoredPath));

        // 3. Delete existing and non-existing paths
        $this->assertTrue($service->delete($storedPath));
        $this->assertFalse($service->exists($storedPath));
        $this->assertFalse($service->delete($storedPath));
        $this->assertFalse($service->delete(null));

        // 4. Reject invalid MIME UploadedFile
        $invalidPdf = UploadedFile::fake()->create('document.pdf', 120, 'application/pdf');
        $rejectedUpload = false;
        try {
            $service->storeUploadedFile($invalidPdf, 'custodies');
        } catch (InvalidArgumentException) {
            $rejectedUpload = true;
        }
        $this->assertTrue($rejectedUpload, 'Non-image UploadedFile must be rejected.');

        // 5. Reject invalid MIME Base64
        $rejectedBase64 = false;
        try {
            $service->storeBase64Image('data:application/pdf;base64,'.base64_encode('%PDF-1.4 fake pdf'), 'custodies');
        } catch (InvalidArgumentException) {
            $rejectedBase64 = true;
        }
        $this->assertTrue($rejectedBase64, 'Non-image Base64 payload must be rejected.');

        // 6. Reject oversized (> 5 MB) file
        $oversizedFile = UploadedFile::fake()->create('huge.jpg', 5500, 'image/jpeg');
        $rejectedOversize = false;
        try {
            $service->storeUploadedFile($oversizedFile, 'custodies');
        } catch (InvalidArgumentException) {
            $rejectedOversize = true;
        }
        $this->assertTrue($rejectedOversize, 'Files exceeding 5 MB must be rejected.');
    }
}
