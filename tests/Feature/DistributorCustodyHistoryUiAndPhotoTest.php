<?php

namespace Tests\Feature;

use App\Models\Custody;
use App\Models\Product;
use App\Models\SettlementCycle;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DistributorCustodyHistoryUiAndPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_owning_distributor_can_fetch_custody_photo_and_other_distributor_receives_403(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('phone', '967770000002')->firstOrFail();
        $other = User::query()->where('role', 'distributor')->where('id', '!=', $owner->id)->firstOrFail();
        $cycle = SettlementCycle::query()->where('distributor_id', $owner->id)->where('status', 'open')->firstOrFail();
        $product = Product::query()->where('is_active', true)->firstOrFail();
        $currencyCode = (string) ($product->currency_code ?: 'SAR');

        $ownerToken = $owner->createToken('dist-owner-photo')->plainTextToken;
        $otherToken = $other->createToken('dist-other-photo')->plainTextToken;

        $photoFile = UploadedFile::fake()->image('custody_receipt.png', 400, 400);

        $storeRes = $this->withToken($ownerToken)
            ->post('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'currency_code' => $currencyCode,
                'paper_invoice_number' => 'CUST-PHOTO-2365',
                'paper_invoice_total' => (string) $product->carton_price,
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'paper_photo' => $photoFile,
                'items' => json_encode([
                    ['product_id' => $product->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.has_photo', true);

        $custodyId = (int) $storeRes->json('data.id');
        $this->assertNotEmpty($storeRes->json('data.photo_url'));
        $this->assertSame((int) $cycle->id, (int) $storeRes->json('data.settlement_cycle_id'));

        $listRes = $this->withToken($ownerToken)
            ->getJson('/api/v1/distributor/custodies')
            ->assertOk()
            ->assertJsonPath('success', true);

        $listed = collect($listRes->json('data'))->firstWhere('id', $custodyId);
        $this->assertNotNull($listed);
        $this->assertTrue((bool) $listed['has_photo']);
        $this->assertSame("/api/v1/distributor/custodies/{$custodyId}/photo", $listed['photo_url']);

        // 1. Owning distributor gets HTTP 200 image response with private cache header
        $ownerPhotoRes = $this->withToken($ownerToken)
            ->get("/api/v1/distributor/custodies/{$custodyId}/photo")
            ->assertOk();

        $contentType = (string) $ownerPhotoRes->headers->get('Content-Type', '');
        $this->assertStringStartsWith('image/', $contentType);
        $cacheControl = (string) $ownerPhotoRes->headers->get('Cache-Control', '');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('max-age=3600', $cacheControl);

        // 2. Another distributor attempting to access the photo gets HTTP 403
        Auth::forgetGuards();
        $this->withToken($otherToken)
            ->getJson("/api/v1/distributor/custodies/{$custodyId}/photo")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        // 3. Custody with no photo returns 404 when queried directly
        Auth::forgetGuards();
        Custody::query()->where('id', $custodyId)->update(['paper_photo_path' => '']);
        $this->withToken($ownerToken)
            ->getJson("/api/v1/distributor/custodies/{$custodyId}/photo")
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_custody_pwa_page_renders_compact_menu_and_photo_and_details_modals(): void
    {
        $this->get('/app')
            ->assertOk()
            ->assertSee('js/jawas-distributor-app.js?v=34', false)
            ->assertSee('assets/css/distributor-overrides.css?v=34', false);

        $distributorAppJs = (string) file_get_contents(public_path('js/jawas-distributor-app.js'));
        $this->assertStringContainsString('getCustodyPhotoBlob', $distributorAppJs);
        $this->assertStringContainsString('URL.revokeObjectURL', $distributorAppJs);

        $this->get('/app/custody')
            ->assertOk()
            ->assertSee('openCustodyMenuId', false)
            ->assertSee('عرض صورة السند', false)
            ->assertSee('عرض التفاصيل', false)
            ->assertSee('photoModalOpen', false)
            ->assertSee('detailModalOpen', false)
            ->assertSee('صورة سند فاتورة #', false)
            ->assertSee('المنتجات والبضاعة المستلمة', false);

        $this->assertStringContainsString('تعذر تحميل الصورة في وضع عدم الاتصال', $distributorAppJs);
    }
}
