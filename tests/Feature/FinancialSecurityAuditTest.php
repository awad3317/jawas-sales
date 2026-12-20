<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Region;
use App\Models\SalesReturn;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use App\Services\Distributor\CustomerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class FinancialSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{
     *     admin: User,
     *     distributorA: User,
     *     distributorB: User,
     *     regionA: Region,
     *     regionB: Region,
     *     customerA: Customer,
     *     customerB: Customer,
     *     cycleA: SettlementCycle,
     *     cycleB: SettlementCycle,
     *     product: Product
     * }
     */
    private function seedSecurityContext(): array
    {
        $this->seed(DatabaseSeeder::class);

        /** @var User $admin */
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $distributors = User::query()->where('role', 'distributor')->orderBy('id')->get();
        /** @var User $distributorA */
        $distributorA = $distributors->firstOrFail();
        /** @var User $distributorB */
        $distributorB = $distributors->count() > 1 ? $distributors->get(1) : User::query()->create([
            'name' => 'موزع عزل أمني',
            'phone' => '967770009988',
            'email' => 'security-dist-b@jawas-sales.local',
            'password' => 'SecretPass123!',
            'role' => 'distributor',
            'is_active' => true,
        ]);

        /** @var Region $regionA */
        $regionA = $distributorA->assignedRegions()->firstOrFail();
        $regionB = Region::query()->whereKeyNot($regionA->id)->first();
        if ($regionB === null) {
            $regionB = Region::query()->create([
                'name' => 'منطقة معزولة ب',
                'is_active' => true,
            ]);
        }

        // Guarantee strict non-overlapping region isolation between A and B
        $distributorA->assignedRegions()->sync([$regionA->id]);
        $distributorB->assignedRegions()->sync([$regionB->id]);

        $customerA = Customer::query()->where('region_id', $regionA->id)->where('is_active', true)->first();
        if ($customerA === null) {
            $customerA = Customer::query()->create([
                'client_uuid' => (string) Str::uuid(),
                'name' => 'بقالة ألف',
                'phone' => '967711110001',
                'region_id' => $regionA->id,
                'created_by' => $admin->id,
                'current_balance' => '0.00',
                'is_active' => true,
                'device_created_at' => now('Asia/Aden'),
            ]);
        }

        $customerB = Customer::query()->where('region_id', $regionB->id)->where('is_active', true)->first();
        if ($customerB === null) {
            $customerB = Customer::query()->create([
                'client_uuid' => (string) Str::uuid(),
                'name' => 'بقالة باء',
                'phone' => '967711110002',
                'region_id' => $regionB->id,
                'created_by' => $admin->id,
                'current_balance' => '0.00',
                'is_active' => true,
                'device_created_at' => now('Asia/Aden'),
            ]);
        }

        $cycleA = $this->ensureOpenCycle($distributorA, $admin);
        $cycleB = $this->ensureOpenCycle($distributorB, $admin);

        /** @var Category $category */
        $category = Category::query()->firstOrFail();

        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SEC-'.Str::upper(Str::random(6)),
            'name' => 'صنف اختبار أمني',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'باكت',
            'units_per_carton' => 12,
            'is_carton_only' => false,
            'carton_price' => '120.00',
            'small_unit_price' => '10.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributorA->id, 'product_id' => $product->id],
            ['quantity_base_units' => 120]
        );
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributorB->id, 'product_id' => $product->id],
            ['quantity_base_units' => 120]
        );

        return compact(
            'admin',
            'distributorA',
            'distributorB',
            'regionA',
            'regionB',
            'customerA',
            'customerB',
            'cycleA',
            'cycleB',
            'product',
        );
    }

    private function ensureOpenCycle(User $distributor, User $admin): SettlementCycle
    {
        $cycle = SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->first();

        if ($cycle !== null) {
            return $cycle;
        }

        return SettlementCycle::query()->create([
            'distributor_id' => $distributor->id,
            'opened_by' => $admin->id,
            'status' => 'open',
            'opened_at' => now('Asia/Aden'),
        ]);
    }

    private function actAs(User $user): void
    {
        Auth::forgetGuards();
        Sanctum::actingAs($user);
    }

    public function test_unauthenticated_requests_to_financial_endpoints_return_401(): void
    {
        $ctx = $this->seedSecurityContext();

        $endpoints = [
            ['GET', '/api/v1/distributor/bootstrap'],
            ['GET', '/api/v1/distributor/customers'],
            ['POST', '/api/v1/distributor/invoices'],
            ['POST', '/api/v1/distributor/payments'],
            ['POST', '/api/v1/distributor/returns'],
            ['POST', '/api/v1/distributor/custodies'],
            ['POST', '/api/v1/distributor/sync'],
            ['GET', '/api/v1/admin/bootstrap'],
            ['GET', '/api/v1/admin/dashboard'],
            ['GET', '/api/v1/admin/cycles'],
            ['POST', '/api/v1/admin/cycles/open'],
            ['POST', "/api/v1/admin/customers/{$ctx['customerA']->id}/office-payment"],
            ['GET', '/api/v1/admin/audit-logs'],
            ['POST', '/api/v1/admin/sync'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $response = $this->json($method, $uri);
            $response->assertStatus(401)
                ->assertJsonPath('success', false);
        }
    }

    public function test_distributor_token_is_forbidden_from_all_admin_endpoints_and_inactive_users_are_blocked(): void
    {
        $ctx = $this->seedSecurityContext();
        $this->actAs($ctx['distributorA']);

        $adminEndpoints = [
            ['GET', '/api/v1/admin/bootstrap'],
            ['GET', '/api/v1/admin/dashboard'],
            ['GET', '/api/v1/admin/cycles'],
            ['GET', "/api/v1/admin/cycles/{$ctx['cycleA']->id}"],
            ['POST', "/api/v1/admin/cycles/{$ctx['cycleA']->id}/close"],
            ['GET', '/api/v1/admin/customers'],
            ['POST', "/api/v1/admin/customers/{$ctx['customerA']->id}/office-payment"],
            ['GET', '/api/v1/admin/products'],
            ['GET', '/api/v1/admin/currencies'],
            ['GET', '/api/v1/admin/audit-logs'],
            ['POST', '/api/v1/admin/sync'],
        ];

        foreach ($adminEndpoints as [$method, $uri]) {
            $response = $this->json($method, $uri);
            $response->assertStatus(403)
                ->assertJsonPath('success', false);
        }

        // Disabled distributor must receive 403
        $ctx['distributorA']->update(['is_active' => false]);
        $this->actAs($ctx['distributorA']->fresh());
        $this->getJson('/api/v1/distributor/bootstrap')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        // Disabled admin must receive 403
        $ctx['admin']->update(['is_active' => false]);
        $this->actAs($ctx['admin']->fresh());
        $this->getJson('/api/v1/admin/bootstrap')
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_cross_distributor_idor_attempts_are_blocked_across_direct_and_sync_endpoints(): void
    {
        $ctx = $this->seedSecurityContext();

        // Distributor B creates invoice, custody, and sales return in their isolated route
        $this->actAs($ctx['distributorB']);
        $invoiceBRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $ctx['customerB']->id,
            'items' => [
                ['product_id' => $ctx['product']->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
            ],
            'paid_amount' => 0,
            'currency_code' => 'SAR',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
        ])->assertStatus(201);

        $invoiceBId = (int) $invoiceBRes->json('data.id');
        $invoiceB = Invoice::query()->with('items')->findOrFail($invoiceBId);
        $invoiceItemBId = (int) $invoiceB->items->firstOrFail()->id;

        $custodyB = Custody::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'distributor_id' => $ctx['distributorB']->id,
            'settlement_cycle_id' => $ctx['cycleB']->id,
            'currency_code' => 'SAR',
            'paper_invoice_number' => 'IDOR-'.Str::upper(Str::random(6)),
            'paper_invoice_total' => '120.00',
            'calculated_total' => '120.00',
            'is_matched' => true,
            'paper_photo_path' => 'custodies/missing.jpg',
            'device_created_at' => now('Asia/Aden'),
        ]);

        $returnBRes = $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceBId,
            'settlement_type' => 'credit',
            'items' => [
                ['invoice_item_id' => $invoiceItemBId, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
        ])->assertStatus(201);
        $returnBId = (int) $returnBRes->json('data.id');

        // Distributor A creates an invoice in route A to test mismatched invoice_item_id injection
        $this->actAs($ctx['distributorA']);
        $invoiceARes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $ctx['customerA']->id,
            'items' => [
                ['product_id' => $ctx['product']->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
            'paid_amount' => 0,
            'currency_code' => 'SAR',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
        ])->assertStatus(201);
        $invoiceAId = (int) $invoiceARes->json('data.id');

        // Distributor A attempts to read B's resources
        $this->getJson("/api/v1/distributor/customers/{$ctx['customerB']->id}/statement")->assertStatus(403);
        $this->getJson("/api/v1/distributor/customers/{$ctx['customerB']->id}/returnable-invoices")->assertStatus(403);
        $this->getJson("/api/v1/distributor/invoices/{$invoiceBId}")->assertStatus(403);
        $this->postJson("/api/v1/distributor/invoices/{$invoiceBId}/print")->assertStatus(403);
        $this->getJson("/api/v1/distributor/custodies/{$custodyB->id}/photo")->assertStatus(403);
        $this->getJson("/api/v1/distributor/returns/{$returnBId}")->assertStatus(403);

        // Distributor A attempts to mutate B's customer, invoice, or mix B's invoice_item_id into A's return
        $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $ctx['customerB']->id,
            'items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1]],
        ])->assertStatus(403);

        $this->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $ctx['customerB']->id,
            'amount' => 50,
            'currency_code' => 'SAR',
        ])->assertStatus(403);

        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceBId,
            'settlement_type' => 'credit',
            'items' => [['invoice_item_id' => $invoiceItemBId, 'cartons_qty' => 1]],
        ])->assertStatus(403);

        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceAId,
            'settlement_type' => 'credit',
            'items' => [['invoice_item_id' => $invoiceItemBId, 'cartons_qty' => 1]],
        ])->assertStatus(422);

        // Distributor A attempts IDOR via POST /api/v1/distributor/sync
        $syncInvUuid = (string) Str::uuid();
        $syncPayUuid = (string) Str::uuid();
        $syncRetUuid = (string) Str::uuid();

        $syncRes = $this->postJson('/api/v1/distributor/sync', [
            'include_bootstrap' => false,
            'invoices' => [[
                'client_uuid' => $syncInvUuid,
                'customer_id' => $ctx['customerB']->id,
                'items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1]],
            ]],
            'payments' => [[
                'client_uuid' => $syncPayUuid,
                'customer_id' => $ctx['customerB']->id,
                'amount' => 10,
                'currency_code' => 'SAR',
            ]],
            'returns' => [[
                'client_uuid' => $syncRetUuid,
                'invoice_id' => $invoiceBId,
                'settlement_type' => 'credit',
                'items' => [['invoice_item_id' => $invoiceItemBId, 'cartons_qty' => 1]],
            ]],
        ])->assertStatus(200);

        $this->assertSame('failed', $syncRes->json('data.results.invoices.0.status'));
        $this->assertSame('failed', $syncRes->json('data.results.payments.0.status'));
        $this->assertSame('failed', $syncRes->json('data.results.returns.0.status'));
        $this->assertFalse(Invoice::query()->where('client_uuid', $syncInvUuid)->exists());
        $this->assertFalse(SalesReturn::query()->where('client_uuid', $syncRetUuid)->exists());
    }

    public function test_client_tampered_prices_totals_and_invalid_numeric_bounds_are_rejected_or_overridden(): void
    {
        $ctx = $this->seedSecurityContext();
        $this->actAs($ctx['distributorA']);

        // 1. Tampered prices/totals are completely ignored — server enforces DB price (2 * 120 = 240.00 SAR)
        $invRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $ctx['customerA']->id,
            'grand_total_original' => 1.00,
            'total_amount' => 1.00,
            'items' => [[
                'product_id' => $ctx['product']->id,
                'cartons_qty' => 2,
                'small_units_qty' => 0,
                'unit_price' => 0.01,
                'carton_price' => 0.01,
                'line_total' => 0.02,
            ]],
            'paid_amount' => 0,
            'currency_code' => 'SAR',
        ])->assertStatus(201);

        $this->assertSame('240.00', (string) $invRes->json('data.grand_total_original'));
        $invoiceId = (int) $invRes->json('data.id');
        $invoiceItemId = (int) Invoice::query()->with('items')->findOrFail($invoiceId)->items->firstOrFail()->id;

        // 2. Negative, zero, oversized, and non-numeric values rejected with 422
        $badInvoicePayloads = [
            ['paid_amount' => -50, 'items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1]]],
            ['paid_amount' => 100000000.00, 'items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1]]],
            ['paid_amount' => 'NaN', 'items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1]]],
            ['paid_amount' => 'INF', 'items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1]]],
            ['items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => -1]]],
            ['items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1000001]]],
        ];

        foreach ($badInvoicePayloads as $bad) {
            $this->postJson('/api/v1/distributor/invoices', array_merge([
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $ctx['customerA']->id,
                'currency_code' => 'SAR',
            ], $bad))->assertStatus(422)->assertJsonPath('success', false);
        }

        // Payments negative / zero / oversized / NaN / INF
        foreach ([-10, 0, 100000000.00, 'NaN', 'INF'] as $badAmount) {
            $this->postJson('/api/v1/distributor/payments', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $ctx['customerA']->id,
                'amount' => $badAmount,
                'currency_code' => 'SAR',
            ])->assertStatus(422)->assertJsonPath('success', false);
        }

        // Sales returns negative / oversized
        foreach ([-1, 1000001] as $badQty) {
            $this->postJson('/api/v1/distributor/returns', [
                'client_uuid' => (string) Str::uuid(),
                'invoice_id' => $invoiceId,
                'settlement_type' => 'credit',
                'items' => [['invoice_item_id' => $invoiceItemId, 'cartons_qty' => $badQty]],
            ])->assertStatus(422)->assertJsonPath('success', false);
        }

        // Admin office payment & opening balance oversized bounds
        $this->actAs($ctx['admin']);
        $this->postJson("/api/v1/admin/customers/{$ctx['customerA']->id}/office-payment", [
            'amount' => 100000000.00,
            'currency_code' => 'SAR',
        ])->assertStatus(422)->assertJsonPath('success', false);

        // Distributor CustomerService ignores any injected opening/current balance directly
        /** @var CustomerService $customerService */
        $customerService = app(CustomerService::class);
        $created = $customerService->createOrGet($ctx['distributorA'], [
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة محصنة ضد الحقن',
            'region_id' => $ctx['regionA']->id,
            'opening_balance' => 999999.00,
            'current_balance' => 999999.00,
        ]);
        $this->assertSame('0.00', (string) $created['customer']->current_balance);
    }

    public function test_financial_mutations_are_rejected_when_cycle_is_closed_and_current_cycle_only_returns_empty(): void
    {
        $ctx = $this->seedSecurityContext();
        $this->actAs($ctx['distributorA']);

        // Create an invoice while cycle is open
        $invRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $ctx['customerA']->id,
            'items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1]],
            'paid_amount' => 0,
            'currency_code' => 'SAR',
        ])->assertStatus(201);

        $invoiceId = (int) $invRes->json('data.id');
        $invoiceItemId = (int) Invoice::query()->with('items')->findOrFail($invoiceId)->items->firstOrFail()->id;

        // Close distributor A's cycle
        $ctx['cycleA']->update([
            'status' => 'closed',
            'closed_by' => $ctx['admin']->id,
            'closed_at' => now('Asia/Aden'),
        ]);

        // Invoice, payment, return, and custody MUST all return 422 when no cycle is open
        $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $ctx['customerA']->id,
            'items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1]],
            'currency_code' => 'SAR',
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $ctx['customerA']->id,
            'amount' => 50,
            'currency_code' => 'SAR',
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceId,
            'settlement_type' => 'credit',
            'items' => [['invoice_item_id' => $invoiceItemId, 'cartons_qty' => 1]],
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->post('/api/v1/distributor/custodies', [
            'client_uuid' => (string) Str::uuid(),
            'currency_code' => 'SAR',
            'paper_invoice_number' => 'CLOSED-'.Str::upper(Str::random(5)),
            'paper_invoice_total' => '120',
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
            'paper_photo' => UploadedFile::fake()->image('paper.jpg', 200, 200),
            'items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1]],
        ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonPath('success', false);

        // current_cycle_only=1 MUST return empty list instead of closed-cycle records
        $this->assertSame([], $this->getJson('/api/v1/distributor/invoices?current_cycle_only=1')->assertOk()->json('data'));
        $this->assertSame([], $this->getJson('/api/v1/distributor/payments?current_cycle_only=1')->assertOk()->json('data'));
        $this->assertSame([], $this->getJson('/api/v1/distributor/returns?current_cycle_only=1')->assertOk()->json('data'));
    }

    public function test_login_endpoints_enforce_rate_limiting_with_api_response_429(): void
    {
        $ctx = $this->seedSecurityContext();
        RateLimiter::clear(md5('login'));

        // Distributor brute-force hits 429 after 6 attempts
        $distStatuses = [];
        for ($i = 0; $i < 8; $i++) {
            $res = $this->postJson('/api/v1/distributor/auth/login', [
                'phone' => $ctx['distributorA']->phone,
                'password' => 'wrong-password-'.$i,
            ]);
            $distStatuses[] = $res->status();
        }
        $this->assertContains(429, $distStatuses);
        $this->postJson('/api/v1/distributor/auth/login', [
            'phone' => $ctx['distributorA']->phone,
            'password' => 'wrong-password-final',
        ])->assertStatus(429)->assertJsonPath('success', false);

        // Admin brute-force hits 429 after 6 attempts
        $adminStatuses = [];
        for ($i = 0; $i < 8; $i++) {
            $res = $this->postJson('/api/v1/admin/auth/login', [
                'identifier' => $ctx['admin']->email,
                'password' => 'wrong-admin-'.$i,
            ]);
            $adminStatuses[] = $res->status();
        }
        $this->assertContains(429, $adminStatuses);
        $this->postJson('/api/v1/admin/auth/login', [
            'identifier' => $ctx['admin']->email,
            'password' => 'wrong-admin-final',
        ])->assertStatus(429)->assertJsonPath('success', false);
    }

    public function test_xss_payloads_like_wildcards_sensitive_fields_and_error_shapes_are_handled_safely(): void
    {
        $ctx = $this->seedSecurityContext();
        $this->actAs($ctx['distributorA']);

        $xssPayload = '<script>alert(1)</script><img src=x onerror=alert(1)>';

        // Store XSS payload in customer name & address
        $custRes = $this->postJson('/api/v1/distributor/customers', [
            'client_uuid' => (string) Str::uuid(),
            'name' => $xssPayload,
            'address' => $xssPayload,
            'region_id' => $ctx['regionA']->id,
        ])->assertStatus(201);

        $xssCustomerId = (int) $custRes->json('data.id');

        // Store XSS payload in sales return notes
        $invRes = $this->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $xssCustomerId,
            'items' => [['product_id' => $ctx['product']->id, 'cartons_qty' => 1]],
            'currency_code' => 'SAR',
        ])->assertStatus(201);
        $invoiceId = (int) $invRes->json('data.id');
        $invoiceItemId = (int) Invoice::query()->with('items')->findOrFail($invoiceId)->items->firstOrFail()->id;

        $this->postJson('/api/v1/distributor/returns', [
            'client_uuid' => (string) Str::uuid(),
            'invoice_id' => $invoiceId,
            'settlement_type' => 'credit',
            'notes' => $xssPayload,
            'items' => [['invoice_item_id' => $invoiceItemId, 'cartons_qty' => 1]],
        ])->assertStatus(201);

        // Verify Blade HTML views never echo unescaped script/onerror payloads
        $this->assertStringNotContainsString($xssPayload, (string) $this->get('/app')->assertOk()->getContent());
        $this->assertStringNotContainsString($xssPayload, (string) $this->get('/admin')->assertOk()->getContent());

        // Verify JS HTML breakdown helpers escape output
        $adminJs = (string) file_get_contents(public_path('js/jawas-admin-app.js'));
        $this->assertStringContainsString('escapeHtml', $adminJs);

        // Verify LIKE wildcard '%' does not dump unrelated invoices in returnable-invoices search
        $wildcardRes = $this->getJson("/api/v1/distributor/customers/{$xssCustomerId}/returnable-invoices?q=%25%25%25")
            ->assertOk();
        $this->assertSame([], $wildcardRes->json('data'));

        // Verify sensitive auth fields are never exposed in /auth/me
        $distMe = $this->getJson('/api/v1/distributor/auth/me')->assertOk()->json('data');
        $this->assertArrayNotHasKey('password', $distMe);
        $this->assertArrayNotHasKey('remember_token', $distMe);
        $this->assertArrayNotHasKey('password', $distMe['user'] ?? []);

        $this->actAs($ctx['admin']);
        $adminMe = $this->getJson('/api/v1/admin/auth/me')->assertOk()->json('data');
        $this->assertArrayNotHasKey('password', $adminMe);
        $this->assertArrayNotHasKey('remember_token', $adminMe);
        $this->assertArrayNotHasKey('password', $adminMe['user'] ?? []);

        // Verify AdminCycleController::custodyPhoto returns proper ApiResponseClass 404 JSON shape
        $missingCustody = Custody::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'distributor_id' => $ctx['distributorA']->id,
            'settlement_cycle_id' => $ctx['cycleA']->id,
            'currency_code' => 'SAR',
            'paper_invoice_number' => 'NO-PHOTO-'.Str::upper(Str::random(5)),
            'paper_invoice_total' => '120.00',
            'calculated_total' => '120.00',
            'is_matched' => true,
            'paper_photo_path' => 'custodies/nonexistent-security-check.jpg',
            'device_created_at' => now('Asia/Aden'),
        ]);
        $this->getJson("/api/v1/admin/custodies/{$missingCustody->id}/photo")
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message'])
            ->assertJsonMissingPath('errors');

        // Verify unexpected exception in production mode (app.debug = false) does not leak SQL or stack traces
        Route::middleware('api')->get('/api/v1/_security_test_boom', static function (): void {
            throw new RuntimeException('SQLSTATE[42S02]: sensitive internal table secret');
        });
        config()->set('app.debug', false);
        $boomRes = $this->getJson('/api/v1/_security_test_boom');
        $boomRes->assertStatus(500)
            ->assertJsonPath('success', false);
        $this->assertStringNotContainsString('SQLSTATE', (string) $boomRes->getContent());
        $this->assertStringNotContainsString('sensitive internal table secret', (string) $boomRes->getContent());
    }
}
