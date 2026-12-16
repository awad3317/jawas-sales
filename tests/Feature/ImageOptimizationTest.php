<?php

namespace Tests\Feature;

use App\Models\Custody;
use App\Models\Product;
use App\Models\User;
use App\Services\ImageOptimizationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ImageOptimizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Generate a realistic high-entropy synthetic invoice image (patterned grid + simulated lines/noise)
     * whose encoded PNG/BMP-like raw PNG exceeds 400+ KB so compression savings are deterministic.
     */
    private function generateHighDetailPngBinary(int $width, int $height): string
    {
        $img = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($img, 248, 247, 242);
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);

        // Draw deterministic paper grain + horizontal invoice rows & simulated ink strokes
        $seed = 1337;
        for ($y = 0; $y < $height; $y += 3) {
            for ($x = 0; $x < $width; $x += 3) {
                $seed = ($seed * 1103515245 + 12345) & 0x7FFFFFFF;
                $shade = 150 + ($seed % 100);
                $color = ($shade << 16) | (($shade - 4) << 8) | ($shade - 8);
                imagesetpixel($img, $x, $y, $color);
            }
        }

        $ink = imagecolorallocate($img, 25, 32, 44);
        for ($rowY = 60; $rowY < $height - 60; $rowY += 45) {
            imageline($img, 50, $rowY, $width - 50, $rowY, $ink);
            imagestring($img, 5, 80, $rowY - 22, 'JAWAS WHOLESALE INVOICE #5091 - QTY 24 x 45.00 SAR', $ink);
        }

        ob_start();
        // Level 1 compression simulates a multi-hundred-KB unoptimized camera PNG
        imagepng($img, null, 1);
        $pngBytes = (string) ob_get_clean();
        unset($img);

        return $pngBytes;
    }

    /**
     * Generate a clean valid WebP binary using PHP GD.
     */
    private function generateWebpBinary(int $width, int $height, int $quality = 72): string
    {
        $img = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($img, 255, 255, 255);
        $ink = imagecolorallocate($img, 16, 85, 62);
        imagefilledrectangle($img, 0, 0, $width, $height, $bg);
        imagestring($img, 5, 24, 24, 'JAWAS WEBP RECEIPT #9001', $ink);

        ob_start();
        imagewebp($img, null, $quality);
        $webpBytes = (string) ob_get_clean();
        unset($img);

        return $webpBytes;
    }

    public function test_large_uploaded_image_is_resized_within_1280px_and_compressed_significantly(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $optimizer = app(ImageOptimizationService::class);

        // 1. Direct service call with a high-detail 2400x1800 PNG (> 400 KB) on default 'public' disk
        $largePngBytes = $this->generateHighDetailPngBinary(2400, 1800);
        $originalSize = strlen($largePngBytes);
        $this->assertGreaterThan(350 * 1024, $originalSize);

        $uploadedLarge = UploadedFile::fake()->createWithContent('camera-photo-2400x1800.png', $largePngBytes);
        $storedPath = $optimizer->storeOptimized($uploadedLarge, 'custodies');

        Storage::disk('public')->assertExists($storedPath);
        $this->assertStringEndsWith('.webp', $storedPath);

        $optimizedBytes = (string) Storage::disk('public')->get($storedPath);
        $optimizedSize = strlen($optimizedBytes);
        $dims = getimagesizefromstring($optimizedBytes);

        $this->assertIsArray($dims);
        $this->assertSame(1280, $dims[0]);
        $this->assertSame(960, $dims[1]);
        $this->assertLessThanOrEqual(1280, max($dims[0], $dims[1]));
        $this->assertLessThan($originalSize * 0.5, $optimizedSize);

        // 2. End-to-end custody endpoint with UploadedFile::fake()->image('large.jpg', 2400, 1800)
        $this->seed(DatabaseSeeder::class);
        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('img-opt-e2e')->plainTextToken;
        $product = Product::query()->where('is_active', true)->firstOrFail();
        $productCurrency = strtoupper((string) ($product->currency_code ?: 'SAR'));

        $custodyLargeFile = UploadedFile::fake()->createWithContent('warehouse-2400x1800.png', $largePngBytes);

        $response = $this->withToken($token)->post('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'currency_code' => $productCurrency,
            'paper_invoice_number' => 'OPT-2400',
            'paper_invoice_total' => (string) $product->carton_price,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo' => $custodyLargeFile,
            'items' => [
                ['product_id' => $product->id, 'cartons_qty' => 1],
            ],
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)->assertJsonPath('success', true);

        $custodyPhotoPath = (string) $response->json('data.paper_photo_path');
        Storage::disk('local')->assertExists($custodyPhotoPath);
        $this->assertStringEndsWith('.webp', $custodyPhotoPath);

        $savedCustodyBytes = (string) Storage::disk('local')->get($custodyPhotoPath);
        $savedDims = getimagesizefromstring($savedCustodyBytes);
        $this->assertIsArray($savedDims);
        $this->assertLessThanOrEqual(1280, $savedDims[0]);
        $this->assertLessThanOrEqual(1280, $savedDims[1]);
        $this->assertLessThan($originalSize * 0.5, strlen($savedCustodyBytes));
    }

    public function test_already_small_optimized_jpeg_and_webp_images_are_stored_directly_without_double_compression(): void
    {
        Storage::fake('public');
        $optimizer = app(ImageOptimizationService::class);

        // Small JPEG (640x480, << 250 KB)
        $smallJpegFile = UploadedFile::fake()->image('small-receipt.jpg', 640, 480);
        $rawJpegBytes = (string) file_get_contents($smallJpegFile->getRealPath());
        $this->assertLessThanOrEqual(ImageOptimizationService::SKIP_REENCODE_MAX_BYTES, strlen($rawJpegBytes));

        $storedJpegPath = $optimizer->storeOptimized($smallJpegFile, 'custodies', 'public');
        $this->assertStringEndsWith('.jpg', $storedJpegPath);
        Storage::disk('public')->assertExists($storedJpegPath);
        $this->assertSame($rawJpegBytes, Storage::disk('public')->get($storedJpegPath));

        // Small WebP (800x600, << 250 KB)
        $rawWebpBytes = $this->generateWebpBinary(800, 600, 72);
        $this->assertLessThanOrEqual(ImageOptimizationService::SKIP_REENCODE_MAX_BYTES, strlen($rawWebpBytes));

        $smallWebpFile = UploadedFile::fake()->createWithContent('client-compressed.webp', $rawWebpBytes);
        $storedWebpPath = $optimizer->storeOptimized($smallWebpFile, 'custodies', 'public');
        $this->assertStringEndsWith('.webp', $storedWebpPath);
        Storage::disk('public')->assertExists($storedWebpPath);
        $this->assertSame($rawWebpBytes, Storage::disk('public')->get($storedWebpPath));
    }

    public function test_store_custody_request_accepts_webp_uploads_and_up_to_10mb_ceiling(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('webp-custody-test')->plainTextToken;
        $product = Product::query()->where('is_active', true)->firstOrFail();
        $productCurrency = strtoupper((string) ($product->currency_code ?: 'SAR'));

        // 1. Direct client-compressed .webp multipart upload
        $webpBytes = $this->generateWebpBinary(1024, 768, 72);
        $webpUpload = UploadedFile::fake()->createWithContent('compressed-invoice.webp', $webpBytes);

        $resWebp = $this->withToken($token)->post('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'currency_code' => $productCurrency,
            'paper_invoice_number' => 'WEBP-101',
            'paper_invoice_total' => (string) $product->carton_price,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo' => $webpUpload,
            'items' => [
                ['product_id' => $product->id, 'cartons_qty' => 1],
            ],
        ], ['Accept' => 'application/json']);

        $resWebp->assertStatus(201)->assertJsonPath('success', true);
        $webpStoredPath = (string) $resWebp->json('data.paper_photo_path');
        $this->assertMatchesRegularExpression('#^custodies/\d{4}/\d{2}/[0-9a-f\-]{36}\.webp$#', $webpStoredPath);
        Storage::disk('local')->assertExists($webpStoredPath);

        // 2. Offline-queued Base64 WebP upload
        $resBase64Webp = $this->withToken($token)->postJson('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'currency_code' => $productCurrency,
            'paper_invoice_number' => 'WEBP-102',
            'paper_invoice_total' => (string) $product->carton_price,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo_base64' => 'data:image/webp;base64,'.base64_encode($webpBytes),
            'items' => [
                ['product_id' => $product->id, 'cartons_qty' => 1],
            ],
        ]);

        $resBase64Webp->assertStatus(201)->assertJsonPath('success', true);

        // 3. Oversized > 10 MB file is rejected cleanly with 422 via ApiResponseClass
        $tooHuge = UploadedFile::fake()->create('over-10mb.jpg', 10500, 'image/jpeg');
        $this->withToken($token)->post('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'currency_code' => $productCurrency,
            'paper_invoice_number' => 'HUGE-999',
            'paper_invoice_total' => (string) $product->carton_price,
            'device_created_at' => now()->toIso8601String(),
            'paper_photo' => $tooHuge,
            'items' => [
                ['product_id' => $product->id, 'cartons_qty' => 1],
            ],
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['paper_photo']]);
    }

    public function test_artisan_optimize_images_command_compresses_oversized_images_and_updates_custody_db_paths(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $custody = Custody::query()->firstOrFail();
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-photo-check')->plainTextToken;

        // Seed an oversized > 300 KB PNG linked to Custody on 'local' disk
        $oldLocalPath = 'custodies/2026/12/legacy-uncompressed.png';
        $heavyPngBytes = $this->generateHighDetailPngBinary(2000, 1500);
        $this->assertGreaterThan(300 * 1024, strlen($heavyPngBytes));

        Storage::disk('local')->put($oldLocalPath, $heavyPngBytes);
        $custody->update(['paper_photo_path' => $oldLocalPath]);

        // Seed an oversized > 300 KB PNG on 'public' disk as well
        $oldPublicPath = 'custodies/2026/12/public-legacy.png';
        Storage::disk('public')->put($oldPublicPath, $heavyPngBytes);

        // Seed an already-small < 300 KB WebP that must be skipped untouched
        $smallPath = 'custodies/2026/12/already-tiny.webp';
        $smallBytes = $this->generateWebpBinary(600, 400, 72);
        Storage::disk('public')->put($smallPath, $smallBytes);

        // 1. Dry-run must calculate savings without modifying files or DB records
        $dryExit = Artisan::call('jawas:optimize-images', ['--dry-run' => true]);
        $dryOutput = Artisan::output();

        $this->assertSame(0, $dryExit);
        $this->assertStringContainsString('[DRY-RUN]', $dryOutput);
        $this->assertStringContainsString('Optimized: 2', $dryOutput);
        $this->assertStringContainsString('Total saved:', $dryOutput);
        Storage::disk('local')->assertExists($oldLocalPath);
        Storage::disk('public')->assertExists($oldPublicPath);
        $this->assertSame($oldLocalPath, $custody->fresh()->paper_photo_path);

        // 2. Live execution compresses > 300 KB images, converts to .webp, removes old .png, and updates Custody DB path
        $liveExit = Artisan::call('jawas:optimize-images');
        $liveOutput = Artisan::output();

        $this->assertSame(0, $liveExit);
        $this->assertStringContainsString('Optimized: 2', $liveOutput);
        $this->assertStringContainsString('MB', $liveOutput);

        $expectedLocalWebp = 'custodies/2026/12/legacy-uncompressed.webp';
        $expectedPublicWebp = 'custodies/2026/12/public-legacy.webp';

        Storage::disk('local')->assertMissing($oldLocalPath);
        Storage::disk('local')->assertExists($expectedLocalWebp);
        Storage::disk('public')->assertMissing($oldPublicPath);
        Storage::disk('public')->assertExists($expectedPublicWebp);

        // Small image remained untouched
        $this->assertSame($smallBytes, Storage::disk('public')->get($smallPath));

        // Custody DB record points to the new .webp path and Admin photo viewer serves it with HTTP 200
        $this->assertSame($expectedLocalWebp, $custody->fresh()->paper_photo_path);
        $newLocalBytes = (string) Storage::disk('local')->get($expectedLocalWebp);
        $this->assertLessThan(strlen($heavyPngBytes) * 0.5, strlen($newLocalBytes));
        $newDims = getimagesizefromstring($newLocalBytes);
        $this->assertIsArray($newDims);
        $this->assertLessThanOrEqual(1280, max($newDims[0], $newDims[1]));

        $this->withToken($adminToken)
            ->get("/api/v1/admin/custodies/{$custody->id}/photo")
            ->assertOk();

        // 3. PWA precache & script wiring check
        $this->get('/app/custody')
            ->assertOk()
            ->assertSee('js/jawas-image.js', false)
            ->assertSee('photoSizeLabel', false);

        $this->assertStringContainsString('/js/jawas-image.js', (string) file_get_contents(public_path('sw.js')));
        $this->assertStringContainsString('/js/jawas-image.js', (string) $this->get('/admin/sw.js')->assertOk()->getContent());
    }
}
