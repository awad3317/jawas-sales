<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DistributorProductClearance;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DistributorPacketClearanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{admin: User, distributor: User, customer: Customer, category: Category, cycle: SettlementCycle}
     */
    private function seedActors(): array
    {
        $this->seed(DatabaseSeeder::class);

        /** @var User $admin */
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        /** @var User $distributor */
        $distributor = User::query()->where('role', 'distributor')->orderBy('id')->firstOrFail();

        /** @var SettlementCycle|null $cycle */
        $cycle = SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->first();

        if ($cycle === null) {
            $cycle = SettlementCycle::query()->create([
                'distributor_id' => $distributor->id,
                'opened_by' => $admin->id,
                'status' => 'open',
                'opened_at' => now('Asia/Aden'),
            ]);
        }

        /** @var Customer $customer */
        $customer = Customer::query()->forDistributorRoute($distributor)->firstOrFail();

        /** @var Category $category */
        $category = Category::query()->firstOrFail();

        return compact('admin', 'distributor', 'customer', 'category', 'cycle');
    }

    private function actAs(User $user): void
    {
        Auth::forgetGuards();
        Sanctum::actingAs($user);
    }

    public function test_admin_creates_clearance_for_packet_only_van_stock_and_distributor_sells_it_auto_deactivating(): void
    {
        ['admin' => $admin, 'distributor' => $distributor, 'customer' => $customer, 'category' => $category] = $this->seedActors();

        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'PKT-CLR-SAR-01',
            'name' => 'بسكويت اختبار تصفية باكت',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'باكت',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'carton_price' => '240.00',
            'small_unit_price' => '22.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        // Exact 0 cartons and 1 packet in van stock
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 1]
        );

        $this->actAs($admin);

        // Creating packet-only clearance with unit price & max_base_units = 1 succeeds
        $createRes = $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $product->id,
            'clearance_unit_price' => 15.00,
            'max_base_units' => 1,
            'reason' => 'آخر باكت في السيارة',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.clearance_price', '180.00')
            ->assertJsonPath('data.clearance_unit_price', '15.00')
            ->assertJsonPath('data.max_cartons', 0)
            ->assertJsonPath('data.max_base_units', 1)
            ->assertJsonPath('data.used_base_units', 0)
            ->assertJsonPath('data.remaining_base_units', 1)
            ->assertJsonPath('data.max_cartons_part', 0)
            ->assertJsonPath('data.max_units_part', 1)
            ->assertJsonPath('data.remaining_cartons_part', 0)
            ->assertJsonPath('data.remaining_units_part', 1);

        $clearanceId = (int) $createRes->json('data.id');

        // Admin distributor profile exposes full packet clearance metadata
        $profileRes = $this->getJson("/api/v1/admin/distributors/{$distributor->id}/profile")
            ->assertOk();
        $stockRow = collect($profileRes->json('data.van_stocks'))->firstWhere('product_id', $product->id);
        $this->assertNotNull($stockRow);
        $this->assertSame(1, $stockRow['quantity_in_base_units']);
        $this->assertSame('15.00', $stockRow['active_clearance']['clearance_unit_price']);
        $this->assertSame(1, $stockRow['active_clearance']['remaining_base_units']);
        $this->assertSame(0, $stockRow['active_clearance']['remaining_cartons_part']);
        $this->assertSame(1, $stockRow['active_clearance']['remaining_units_part']);

        // Distributor bootstrap exposes packet-capable clearance even though remaining cartons = 0
        $this->actAs($distributor);
        $bootRes = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $bootProduct = collect($bootRes->json('data.products'))->firstWhere('id', $product->id);
        $this->assertNotNull($bootProduct);
        $this->assertTrue((bool) $bootProduct['effective_is_clearance_active']);
        $this->assertTrue((bool) $bootProduct['clearance_allows_small_units']);
        $this->assertSame('180.00', $bootProduct['effective_clearance_carton_price']);
        $this->assertSame('15.00', $bootProduct['effective_clearance_unit_price']);
        $this->assertSame(0, $bootProduct['clearance_remaining_cartons']);
        $this->assertSame(1, $bootProduct['clearance_max_base_units']);
        $this->assertSame(1, $bootProduct['clearance_remaining_base_units']);
        $this->assertSame(0, $bootProduct['clearance_remaining_cartons_part']);
        $this->assertSame(1, $bootProduct['clearance_remaining_units_part']);

        // Distributor sells 0 cartons + 1 packet at clearance price (discount = 22.00 - 15.00 = 7.00 SAR)
        $invoiceRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'paid_amount' => 15,
            'currency_code' => 'SAR',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 0,
                    'small_units_qty' => 1,
                    'apply_clearance' => true,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.grand_total_original', '15.00');

        $expectedDiscountBase = number_format(7.00 * (float) $invoiceRes->json('data.exchange_rate'), 2, '.', '');
        $invoiceRes
            ->assertJsonPath('data.discount_total_base', $expectedDiscountBase)
            ->assertJsonPath('data.discount_total', $expectedDiscountBase);

        $invoiceId = (int) $invoiceRes->json('data.id');
        $invoiceItem = InvoiceItem::query()->where('invoice_id', $invoiceId)->firstOrFail();
        $this->assertTrue((bool) $invoiceItem->is_clearance);
        $this->assertSame($clearanceId, (int) $invoiceItem->distributor_clearance_id);
        $this->assertSame('15.00', (string) $invoiceItem->small_unit_price_snapshot);
        $this->assertSame('7.00', (string) $invoiceItem->discount_amount_base);
        $this->assertSame('15.00', (string) $invoiceItem->line_total_base);

        // Clearance is automatically deactivated once used_base_units reaches max_base_units
        $clearance = DistributorProductClearance::query()->findOrFail($clearanceId);
        $this->assertSame(1, (int) $clearance->used_base_units);
        $this->assertSame(0, (int) $clearance->used_cartons);
        $this->assertFalse((bool) $clearance->is_active);
        $this->assertNotNull($clearance->deactivated_at);

        // Van stock is now 0
        $this->assertSame(
            0,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $product->id)->value('quantity_base_units')
        );

        // Bootstrap no longer advertises this clearance
        $bootAfter = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $bootProductAfter = collect($bootAfter->json('data.products'))->firstWhere('id', $product->id);
        $this->assertFalse((bool) $bootProductAfter['effective_is_clearance_active']);
        $this->assertNull($bootProductAfter['effective_clearance_unit_price']);
        $this->assertFalse((bool) $bootProductAfter['clearance_allows_small_units']);
    }

    public function test_mixed_carton_and_packet_clearance_applies_both_prices_and_supports_offline_sync(): void
    {
        ['admin' => $admin, 'distributor' => $distributor, 'customer' => $customer, 'category' => $category] = $this->seedActors();

        $upc = 12;
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'MIX-CLR-01',
            'name' => 'عصير تصفية مختلط',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'باكت',
            'units_per_carton' => $upc,
            'is_carton_only' => false,
            'carton_price' => '120.00',
            'small_unit_price' => '12.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        // 2 cartons + 5 packets = 29 base units
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 29]
        );

        // Quota = 1 carton + 4 packets = 16 base units
        $this->actAs($admin);
        $clrRes = $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $product->id,
            'clearance_price' => 96.00,
            'clearance_unit_price' => 9.00,
            'max_cartons' => 1,
            'max_units' => 4,
            'reason' => 'عرض مختلط كراتين وباكتات',
        ])->assertCreated()
            ->assertJsonPath('data.max_base_units', 16)
            ->assertJsonPath('data.max_cartons', 1)
            ->assertJsonPath('data.max_cartons_part', 1)
            ->assertJsonPath('data.max_units_part', 4);

        $clearanceId = (int) $clrRes->json('data.id');

        // Sell 1 carton + 2 packets (14 base units):
        // Regular: (1 * 120) + (2 * 12) = 144.00
        // Clearance: (1 * 96) + (2 * 9) = 114.00
        // Discount: 30.00
        $this->actAs($distributor);
        $syncRes = $this->postJson('/api/v1/distributor/sync', [
            'batch_uuid' => (string) Str::uuid(),
            'invoices' => [
                [
                    'client_uuid' => (string) Str::uuid(),
                    'customer_id' => $customer->id,
                    'paid_amount' => 114,
                    'currency_code' => 'SAR',
                    'device_created_at' => now('Asia/Aden')->toIso8601String(),
                    'items' => [
                        [
                            'product_id' => $product->id,
                            'cartons_qty' => 1,
                            'small_units_qty' => 2,
                            'apply_clearance' => true,
                        ],
                    ],
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.summary.synced', 1);

        $clearance = DistributorProductClearance::query()->findOrFail($clearanceId);
        $this->assertSame(14, (int) $clearance->used_base_units);
        $this->assertSame(1, (int) $clearance->used_cartons);
        $this->assertSame(2, $clearance->remainingBaseUnits($upc));
        $this->assertTrue((bool) $clearance->is_active);

        $item = InvoiceItem::query()->where('distributor_clearance_id', $clearanceId)->firstOrFail();
        $this->assertTrue((bool) $item->is_clearance);
        $this->assertSame('114.00', (string) $item->line_total_base);
        $this->assertSame('30.00', (string) $item->discount_amount_base);
        $this->assertSame('96.00', (string) $item->carton_price_snapshot);
        $this->assertSame('9.00', (string) $item->small_unit_price_snapshot);

        // Admin cannot shrink quota below already used base units (14)
        $this->actAs($admin);
        $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $product->id,
            'clearance_price' => 96.00,
            'clearance_unit_price' => 9.00,
            'max_base_units' => 10,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_exceeding_remaining_base_units_returns_422(): void
    {
        ['admin' => $admin, 'distributor' => $distributor, 'customer' => $customer, 'category' => $category] = $this->seedActors();

        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'CAP-CLR-01',
            'name' => 'منتج فحص سقف الباكتات',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'باكت',
            'units_per_carton' => 10,
            'is_carton_only' => false,
            'carton_price' => '100.00',
            'small_unit_price' => '11.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 20]
        );

        $this->actAs($admin);
        $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $product->id,
            'clearance_unit_price' => 8.00,
            'max_cartons' => 0,
            'max_units' => 3,
        ])->assertCreated()
            ->assertJsonPath('data.remaining_base_units', 3);

        // Requesting 4 packets (exceeds remaining 3) with clearance must fail 422
        $this->actAs($distributor);
        $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'paid_amount' => 0,
            'currency_code' => 'SAR',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 0,
                    'small_units_qty' => 4,
                    'apply_clearance' => true,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Requesting 1 carton + 0 packets (10 base units > 3 remaining) must also fail 422
        $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'paid_amount' => 0,
            'currency_code' => 'SAR',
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
    }

    public function test_carton_only_product_rejects_packet_level_clearance_cleanly(): void
    {
        ['admin' => $admin, 'distributor' => $distributor, 'customer' => $customer, 'category' => $category] = $this->seedActors();

        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'CTN-ONLY-CLR-01',
            'name' => 'أرز كيس كامل فقط',
            'major_unit_name' => 'كيس',
            'large_unit_name' => 'كيس',
            'small_unit_name' => 'كيس',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '150.00',
            'small_unit_price' => '150.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $product->id],
            ['quantity_base_units' => 5]
        );

        $this->actAs($admin);

        // Sending clearance_unit_price on carton-only product fails 422
        $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $product->id,
            'clearance_unit_price' => 120.00,
            'max_cartons' => 2,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Sending max_units > 0 on carton-only product fails 422
        $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $product->id,
            'clearance_price' => 120.00,
            'max_cartons' => 1,
            'max_units' => 1,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Valid carton-only clearance keeps clearance_unit_price = null and max_base_units = max_cartons
        $this->postJson("/api/v1/admin/distributors/{$distributor->id}/clearances", [
            'product_id' => $product->id,
            'clearance_price' => 120.00,
            'max_cartons' => 2,
        ])->assertCreated()
            ->assertJsonPath('data.clearance_unit_price', null)
            ->assertJsonPath('data.max_cartons', 2)
            ->assertJsonPath('data.max_base_units', 2);

        // Distributor bootstrap marks clearance_allows_small_units = false for carton-only product
        $this->actAs($distributor);
        $bootRes = $this->getJson('/api/v1/distributor/bootstrap')->assertOk();
        $bootProduct = collect($bootRes->json('data.products'))->firstWhere('id', $product->id);
        $this->assertTrue((bool) $bootProduct['effective_is_clearance_active']);
        $this->assertFalse((bool) $bootProduct['clearance_allows_small_units']);
        $this->assertNull($bootProduct['effective_clearance_unit_price']);

        // Selling small units on carton-only product fails 422
        $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'paid_amount' => 0,
            'currency_code' => 'SAR',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'cartons_qty' => 0,
                    'small_units_qty' => 1,
                    'apply_clearance' => true,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
