<?php

namespace Tests\Feature;

use App\Exceptions\DomainValidationException;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CycleCashBox;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use App\Services\CurrencyExchangeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiCurrencyApiPhase2Test extends TestCase
{
    use RefreshDatabase;

    private function fakeBase64Png(): string
    {
        $png = UploadedFile::fake()->image('custody.png', 200, 200);

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($png->getRealPath()));
    }

    /**
     * @return array{admin: User, distributor: User, customer: Customer, cycle: SettlementCycle, sarProduct: Product, yerProduct: Product, usdProduct: Product}
     */
    private function seedMultiCurrencyScenario(): array
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $cycle = SettlementCycle::query()->where('distributor_id', $distributor->id)->where('status', 'open')->firstOrFail();
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $category = Category::query()->firstOrFail();

        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة التعدد النقدي',
            'phone' => '967778112233',
            'region_id' => $mukalla->id,
            'address' => 'المكلا - الشارع العام',
            'created_by' => $distributor->id,
            'credit_limit' => '500000.00',
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        $sarProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'MC-SAR-01',
            'name' => 'زيت عافية سعودي',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'حبة',
            'units_per_carton' => 10,
            'is_carton_only' => false,
            'carton_price' => '100.00',
            'small_unit_price' => '10.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        $yerProduct = Product::query()->where('sku', 'JWS-JUC-001')->firstOrFail(); // 4200 YER carton

        $usdProduct = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'MC-USD-01',
            'name' => 'حليب مستورد دولار',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'علبة',
            'units_per_carton' => 10,
            'is_carton_only' => false,
            'carton_price' => '50.00',
            'small_unit_price' => '5.00',
            'currency_code' => 'USD',
            'is_active' => true,
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $sarProduct->id],
            ['quantity_base_units' => 100]
        );
        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $usdProduct->id],
            ['quantity_base_units' => 50]
        );

        return compact('admin', 'distributor', 'customer', 'cycle', 'sarProduct', 'yerProduct', 'usdProduct');
    }

    public function test_currency_exchange_service_handles_rates_conversions_and_half_down_rounding(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var CurrencyExchangeService $service */
        $service = app(CurrencyExchangeService::class);

        $this->assertEqualsWithDelta(1.0, $service->getRate('SAR', 'SAR'), 0.0001);
        $this->assertEqualsWithDelta(530.0, $service->getRate('SAR', 'YER'), 0.0001);
        $this->assertEqualsWithDelta(1.0 / 530.0, $service->getRate('YER', 'SAR'), 0.00001);
        $this->assertEqualsWithDelta(2000.0 / 530.0, $service->getRate('USD', 'SAR'), 0.0001);

        $this->assertSame(100.0, $service->convert(53000.0, 'YER', 'SAR'));
        $this->assertSame(53000.0, $service->convert(100.0, 'SAR', 'YER'));

        $this->assertSame(51900.0, $service->roundYerCashHalfDown(51940.0));
        $this->assertSame(51900.0, $service->roundYerCashHalfDown(51950.0));
        $this->assertSame(52000.0, $service->roundYerCashHalfDown(51951.0));
        $this->assertSame(51900.0, $service->roundYerCashHalfDown(51900.0));
        $this->assertSame(0.0, $service->roundYerCashHalfDown(0.0));

        Currency::query()->where('code', 'USD')->update(['is_active' => false]);

        $this->expectException(DomainValidationException::class);
        $service->getRate('USD', 'SAR');
    }

    public function test_auto_split_multi_currency_checkout_creates_separate_invoices_and_is_idempotent(): void
    {
        $ctx = $this->seedMultiCurrencyScenario();
        $distributor = $ctx['distributor'];
        $customer = $ctx['customer'];
        $cycle = $ctx['cycle'];
        $sarProduct = $ctx['sarProduct'];
        $yerProduct = $ctx['yerProduct'];

        $token = $distributor->createToken('dist-split')->plainTextToken;
        $checkoutUuid = (string) Str::uuid();

        $sarAccount = $customer->accountFor('SAR');
        $yerAccount = $customer->accountFor('YER');
        $this->assertNotNull($sarAccount);
        $this->assertNotNull($yerAccount);

        $initialExpectedCash = (float) $cycle->expected_cash;

        // Cart contains BOTH 1 carton SAR (100 SAR) AND 2 cartons YER (8,400 YER)
        // Pay 40 SAR on SAR invoice (leaving 60 SAR debt) + 8,400 YER on YER invoice (paid in full)
        $payload = [
            'client_uuid' => $checkoutUuid,
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ['product_id' => $yerProduct->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
            ],
            'payments_by_currency' => [
                'SAR' => ['paid_amount' => 40, 'paid_currency_code' => 'SAR'],
                'YER' => ['paid_amount' => 8400, 'paid_currency_code' => 'YER'],
            ],
            'device_created_at' => now('Asia/Aden')->toIso8601String(),
        ];

        $res = $this->withToken($token)
            ->postJson('/api/v1/distributor/invoices', $payload)
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_split', true)
            ->assertJsonPath('data.checkout_group_uuid', $checkoutUuid)
            ->assertJsonPath('data.invoices_count', 2)
            ->assertJsonPath('data.invoices.0.currency_code', 'SAR')
            ->assertJsonPath('data.invoices.0.grand_total_original', '100.00')
            ->assertJsonPath('data.invoices.0.grand_total_base', '53000.00')
            ->assertJsonPath('data.invoices.0.paid_amount_original', '40.00')
            ->assertJsonPath('data.invoices.0.payment_type', 'partial')
            ->assertJsonPath('data.invoices.0.customer_account_id', $sarAccount->id)
            ->assertJsonPath('data.invoices.1.currency_code', 'YER')
            ->assertJsonPath('data.invoices.1.grand_total_original', '8400.00')
            ->assertJsonPath('data.invoices.1.paid_amount_original', '8400.00')
            ->assertJsonPath('data.invoices.1.payment_type', 'cash')
            ->assertJsonPath('data.invoices.1.customer_account_id', $yerAccount->id);

        // Verify strict ledger isolation per customer account
        $this->assertSame('60.00', $sarAccount->fresh()->current_balance);
        $this->assertSame('0.00', $yerAccount->fresh()->current_balance);

        // Customer aggregate YER balance: 60 SAR * 530 = 31,800.00 YER
        $this->assertSame('31800.00', $customer->fresh()->current_balance);

        // Verify CycleCashBoxes track physical cash received by currency
        $sarBox = CycleCashBox::query()->where('settlement_cycle_id', $cycle->id)->where('currency_code', 'SAR')->firstOrFail();
        $yerBox = CycleCashBox::query()->where('settlement_cycle_id', $cycle->id)->where('currency_code', 'YER')->firstOrFail();
        $this->assertSame('40.00', $sarBox->expected_amount);
        $this->assertSame('8400.00', $yerBox->expected_amount);

        // Cycle expected_cash += (40 * 530) + 8400 = 21200 + 8400 = 29600
        $this->assertSame(
            number_format($initialExpectedCash + 29600.00, 2, '.', ''),
            $cycle->fresh()->expected_cash
        );

        // Idempotent replay with same client_uuid returns 200 OK without duplicating invoices or stock/balance deductions
        $replay = $this->withToken($token)
            ->postJson('/api/v1/distributor/invoices', $payload)
            ->assertOk()
            ->assertJsonPath('data.is_split', true)
            ->assertJsonPath('data.invoices_count', 2)
            ->assertJsonPath('data.invoices.0.id', $res->json('data.invoices.0.id'))
            ->assertJsonPath('data.invoices.1.id', $res->json('data.invoices.1.id'));

        $this->assertSame(2, Invoice::query()->where('checkout_group_uuid', $checkoutUuid)->count());
        $this->assertSame('60.00', $sarAccount->fresh()->current_balance);
        $this->assertSame(90, (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $sarProduct->id)->value('quantity_base_units'));
    }

    public function test_selling_usd_product_without_usd_account_rejects_with_422_until_admin_opens_it(): void
    {
        $ctx = $this->seedMultiCurrencyScenario();
        $admin = $ctx['admin'];
        $distributor = $ctx['distributor'];
        $customer = $ctx['customer'];
        $sarProduct = $ctx['sarProduct'];
        $usdProduct = $ctx['usdProduct'];

        $distToken = $distributor->createToken('dist-usd-guard')->plainTextToken;
        $adminToken = $admin->createToken('admin-usd-open')->plainTextToken;

        // 1. Direct USD invoice rejected with 422 before USD account exists
        $this->withToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'items' => [
                    ['product_id' => $usdProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
                'paid_amount' => 0,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['customer_id']]);

        // 2. Mixed SAR + USD cart must ALSO fail atomically without creating SAR split or deducting SAR van stock
        $invoicesBefore = Invoice::query()->count();
        $this->withToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'items' => [
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                    ['product_id' => $usdProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame($invoicesBefore, Invoice::query()->count());
        $this->assertSame(100, (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $sarProduct->id)->value('quantity_base_units'));
        $this->assertSame(50, (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $usdProduct->id)->value('quantity_base_units'));

        // 3. Admin opens USD account with opening balance 25.00 USD
        Auth::forgetGuards();
        $openRes = $this->withToken($adminToken)
            ->postJson("/api/v1/admin/customers/{$customer->id}/accounts", [
                'currency_code' => 'usd',
                'opening_balance' => 25.00,
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.account.currency_code', 'USD')
            ->assertJsonPath('data.account.opening_balance', '25.00')
            ->assertJsonPath('data.account.current_balance', '25.00');

        $usdAccountId = (int) $openRes->json('data.account.id');

        // Duplicate account opening fails 422
        $this->withToken($adminToken)
            ->postJson("/api/v1/admin/customers/{$customer->id}/accounts", [
                'currency_code' => 'USD',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('customer_ledger_entries', [
            'customer_id' => $customer->id,
            'customer_account_id' => $usdAccountId,
            'entry_type' => 'opening_balance',
            'currency_code' => 'USD',
            'debit' => '25.00',
            'balance_after' => '25.00',
        ]);

        // 4. Distributor can now sell USD product to this customer
        Auth::forgetGuards();
        $this->withToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'items' => [
                    ['product_id' => $usdProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
                'paid_amount' => 0,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.currency_code', 'USD')
            ->assertJsonPath('data.customer_account_id', $usdAccountId)
            ->assertJsonPath('data.grand_total_original', '50.00');

        $this->assertSame('75.00', CustomerAccount::query()->findOrFail($usdAccountId)->current_balance);
        $this->assertSame('0.00', $customer->accountFor('SAR')->fresh()->current_balance);
        $this->assertSame('0.00', $customer->accountFor('YER')->fresh()->current_balance);
    }

    public function test_cross_currency_payment_and_half_down_yer_full_settlement_closes_sar_debt_cleanly(): void
    {
        $ctx = $this->seedMultiCurrencyScenario();
        $distributor = $ctx['distributor'];
        $customer = $ctx['customer'];
        $cycle = $ctx['cycle'];
        $token = $distributor->createToken('dist-half-down')->plainTextToken;

        // Create a 98.00 SAR product (98 * 530 = 51,940.00 YER -> half-down rounds to 51,900.00 YER)
        $prod98 = Product::query()->create([
            'category_id' => Category::query()->firstOrFail()->id,
            'sku' => 'SAR-98-TEST',
            'name' => 'صنف تسوية 98 سعودي',
            'major_unit_name' => 'كرتون',
            'large_unit_name' => 'كرتون',
            'small_unit_name' => 'كرتون',
            'units_per_carton' => 1,
            'is_carton_only' => true,
            'carton_price' => '98.00',
            'small_unit_price' => '98.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);

        VanStock::query()->updateOrCreate(
            ['distributor_id' => $distributor->id, 'product_id' => $prod98->id],
            ['quantity_base_units' => 10]
        );

        // Credit invoice for 98.00 SAR
        $invRes = $this->withToken($token)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'items' => [['product_id' => $prod98->id, 'cartons_qty' => 1]],
                'paid_amount' => 0,
            ])
            ->assertStatus(201);

        $invoiceId = (int) $invRes->json('data.id');
        $sarAccount = $customer->accountFor('SAR');
        $this->assertSame('98.00', $sarAccount->fresh()->current_balance);

        // Reject wrong rounded amount under is_full_settlement = true
        $this->withToken($token)
            ->postJson('/api/v1/distributor/payments', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'invoice_id' => $invoiceId,
                'paid_currency_code' => 'YER',
                'paid_amount' => 51800,
                'is_full_settlement' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Settle 98.00 SAR completely using 51,900.00 YER cash (half-down rounding at 51,940 -> 51,900)
        // Also send stale client_exchange_rate = 525 to verify FX red-flag audit
        $payRes = $this->withToken($token)
            ->postJson('/api/v1/distributor/payments', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'invoice_id' => $invoiceId,
                'paid_currency_code' => 'YER',
                'paid_amount' => 51900,
                'is_full_settlement' => true,
                'client_exchange_rate' => 525,
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.paid_currency_code', 'YER')
            ->assertJsonPath('data.account_currency_code', 'SAR')
            ->assertJsonPath('data.paid_amount', '51900.00')
            ->assertJsonPath('data.account_amount', '98.00')
            ->assertJsonPath('data.amount_base', '51900.00');

        $receiptSummary = (string) $payRes->json('data.receipt_summary');
        $this->assertStringContainsString('51,900.00', $receiptSummary);
        $this->assertStringContainsString('98.00', $receiptSummary);

        $closedInvoice = Invoice::query()->findOrFail($invoiceId);
        $this->assertSame('cash', $closedInvoice->payment_type);
        $this->assertSame('98.00', $closedInvoice->paid_amount_original);
        $this->assertSame('0.00', $closedInvoice->remaining_credit_base);

        // SAR account reaches exact 0.00 (no lingering 0.08 SAR fraction!)
        $this->assertSame('0.00', $sarAccount->fresh()->current_balance);
        $this->assertSame('0.00', $customer->fresh()->current_balance);

        // Physical cash recorded inside YER box ONLY
        $this->assertSame('51900.00', CycleCashBox::query()->where('settlement_cycle_id', $cycle->id)->where('currency_code', 'YER')->value('expected_amount'));
        $this->assertNull(CycleCashBox::query()->where('settlement_cycle_id', $cycle->id)->where('currency_code', 'SAR')->first());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'exchange_rate_mismatch',
            'entity_type' => 'Payment',
            'entity_id' => (int) $payRes->json('data.id'),
            'is_red_flag' => true,
        ]);
    }

    public function test_office_payment_and_account_scoped_customer_statements_work_across_currencies(): void
    {
        $ctx = $this->seedMultiCurrencyScenario();
        $admin = $ctx['admin'];
        $distributor = $ctx['distributor'];
        $customer = $ctx['customer'];
        $cycle = $ctx['cycle'];
        $sarProduct = $ctx['sarProduct'];
        $yerProduct = $ctx['yerProduct'];

        $distToken = $distributor->createToken('dist-stmt-scope')->plainTextToken;
        $adminToken = $admin->createToken('admin-office-multi')->plainTextToken;

        // Create 100 SAR credit + 4200 YER credit via split invoice
        $this->withToken($distToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'items' => [
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 1],
                    ['product_id' => $yerProduct->id, 'cartons_qty' => 1],
                ],
                'paid_amount' => 0,
            ])
            ->assertStatus(201);

        $sarAcc = $customer->accountFor('SAR');
        $yerAcc = $customer->accountFor('YER');
        $initialCycleExpectedCash = $cycle->fresh()->expected_cash;

        // Admin direct office payment targeting SAR account for 50.00 SAR
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->postJson("/api/v1/admin/customers/{$customer->id}/office-payment", [
                'account_currency_code' => 'SAR',
                'paid_currency_code' => 'SAR',
                'paid_amount' => 50,
                'notes' => 'سداد جزء من حساب السعودي',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.payment.account_currency_code', 'SAR')
            ->assertJsonPath('data.payment.paid_currency_code', 'SAR')
            ->assertJsonPath('data.payment.account_amount', 50);

        $this->assertSame('50.00', $sarAcc->fresh()->current_balance);
        $this->assertSame('4200.00', $yerAcc->fresh()->current_balance);
        // Office payment never touches distributor open cycle cash
        $this->assertSame($initialCycleExpectedCash, $cycle->fresh()->expected_cash);

        // Admin scoped statement by currency_code=SAR shows ONLY SAR entries (1 invoice debit 100 + 1 office payment credit 50)
        $adminSarStmt = $this->withToken($adminToken)
            ->getJson("/api/v1/admin/customers/{$customer->id}/statement?currency_code=SAR")
            ->assertOk()
            ->assertJsonPath('data.summary.currency_code', 'SAR')
            ->assertJsonPath('data.summary.total_debit', '100.00')
            ->assertJsonPath('data.summary.total_credit', '50.00')
            ->assertJsonPath('data.summary.current_balance', '50.00')
            ->assertJsonCount(2, 'data.entries');
        $this->assertCount(1, $adminSarStmt->json('data.invoices'));
        $this->assertCount(1, $adminSarStmt->json('data.payments'));

        // Distributor scoped statement by customer_account_id=$yerAcc->id shows ONLY YER entries
        Auth::forgetGuards();
        $this->withToken($distToken)
            ->getJson("/api/v1/distributor/customers/{$customer->id}/statement?customer_account_id={$yerAcc->id}")
            ->assertOk()
            ->assertJsonPath('data.summary.currency_code', 'YER')
            ->assertJsonPath('data.summary.total_debit', '4200.00')
            ->assertJsonPath('data.summary.total_credit', '0.00')
            ->assertJsonPath('data.summary.current_balance', '4200.00')
            ->assertJsonCount(1, 'data.entries')
            ->assertJsonPath('data.entries.0.customer_account_id', $yerAcc->id);

        // Requesting non-existent USD account on statement returns 422 cleanly
        $this->withToken($distToken)
            ->getJson("/api/v1/distributor/customers/{$customer->id}/statement?currency_code=USD")
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_admin_product_currency_crud_and_immutability_after_stock_history(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $category = Category::query()->firstOrFail();

        $adminToken = $admin->createToken('admin-prod-curr')->plainTextToken;
        $distToken = $distributor->createToken('dist-prod-curr')->plainTextToken;

        $createRes = $this->withToken($adminToken)
            ->postJson('/api/v1/admin/products', [
                'category_id' => $category->id,
                'sku' => 'CUR-USD-99',
                'name' => 'صنف بعملة الدولار',
                'units_per_carton' => 10,
                'carton_price' => 20,
                'small_unit_price' => 2,
                'currency_code' => 'USD',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.currency_code', 'USD');

        $productId = (int) $createRes->json('data.id');

        // Can change currency while product has zero stock or history
        $this->withToken($adminToken)
            ->putJson("/api/v1/admin/products/{$productId}", [
                'name' => 'صنف بعملة السعودي',
                'units_per_carton' => 10,
                'carton_price' => 75,
                'small_unit_price' => 8,
                'currency_code' => 'SAR',
            ])
            ->assertOk()
            ->assertJsonPath('data.currency_code', 'SAR');

        // Verify Distributor /bootstrap exposes product currency_code
        Auth::forgetGuards();
        $bootRes = $this->withToken($distToken)
            ->getJson('/api/v1/distributor/bootstrap')
            ->assertOk();
        $bootProduct = collect($bootRes->json('data.products'))->firstWhere('id', $productId);
        $this->assertSame('SAR', $bootProduct['currency_code']);

        // Add active VanStock -> changing product currency_code must now be blocked with 422
        VanStock::query()->create([
            'distributor_id' => $distributor->id,
            'product_id' => $productId,
            'quantity_base_units' => 10,
        ]);

        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->putJson("/api/v1/admin/products/{$productId}", [
                'name' => 'صنف محاولة تغيير عملة',
                'carton_price' => 75,
                'currency_code' => 'YER',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors' => ['currency_code']]);
    }

    public function test_admin_cycle_closure_with_delivered_cash_boxes_and_bootstrap_query_count(): void
    {
        $ctx = $this->seedMultiCurrencyScenario();
        $admin = $ctx['admin'];
        $distributor = $ctx['distributor'];
        $customer = $ctx['customer'];
        $cycle = $ctx['cycle'];
        $sarProduct = $ctx['sarProduct'];
        $yerProduct = $ctx['yerProduct'];

        $distToken = $distributor->createToken('dist-boxes')->plainTextToken;
        $adminToken = $admin->createToken('admin-boxes')->plainTextToken;

        // Open a clean fresh cycle for Distributor #2 (who starts with zero open cycle / zero seeded payments)
        $cleanDist = User::query()->where('phone', '967770000003')->firstOrFail();
        $cleanDistToken = $cleanDist->createToken('dist2-boxes')->plainTextToken;
        $shihrRegionId = $cleanDist->assignedRegionIds()[0];
        $shihrCustomer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة الصناديق بالشحر',
            'phone' => '967779001122',
            'region_id' => $shihrRegionId,
            'created_by' => $cleanDist->id,
            'current_balance' => '0.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        SettlementCycle::query()->where('distributor_id', $cleanDist->id)->where('status', 'open')->update(['status' => 'closed', 'closed_at' => now('Asia/Aden')]);
        $openCycleRes = $this->withToken($adminToken)
            ->postJson('/api/v1/admin/cycles/open', [
                'distributor_id' => $cleanDist->id,
                'notes' => 'دورة اختبار الصناديق متعددة العملات',
            ])
            ->assertStatus(201);
        $cleanCycleId = (int) $openCycleRes->json('data.id');

        VanStock::query()->where('distributor_id', $cleanDist->id)->update(['quantity_base_units' => 0]);
        VanStock::query()->updateOrCreate(['distributor_id' => $cleanDist->id, 'product_id' => $sarProduct->id], ['quantity_base_units' => 10]);
        VanStock::query()->updateOrCreate(['distributor_id' => $cleanDist->id, 'product_id' => $yerProduct->id], ['quantity_base_units' => 12]);

        // Sell all stock for 100 SAR cash + 4,200 YER cash -> zero remaining van stock
        Auth::forgetGuards();
        $this->withToken($cleanDistToken)
            ->postJson('/api/v1/distributor/invoices', [
                'client_uuid' => (string) Str::uuid(),
                'customer_id' => $shihrCustomer->id,
                'items' => [
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 1],
                    ['product_id' => $yerProduct->id, 'cartons_qty' => 1],
                ],
                'payments_by_currency' => [
                    'SAR' => ['paid_amount' => 100, 'paid_currency_code' => 'SAR'],
                    'YER' => ['paid_amount' => 4200, 'paid_currency_code' => 'YER'],
                ],
            ])
            ->assertStatus(201);

        // Verify /distributor/bootstrap passes preventLazyLoading + <= 13 SQL queries and includes accounts & cash_boxes!
        Model::preventLazyLoading(true);
        try {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $boot = $this->withToken($cleanDistToken)->getJson('/api/v1/distributor/bootstrap');
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            Model::preventLazyLoading(false);
        }

        $boot->assertOk()
            ->assertJsonPath('success', true);
        $this->assertLessThanOrEqual(13, count($queries), 'Bootstrap query count regressed beyond 13 queries.');

        $cashBoxes = collect($boot->json('data.settlement_cycle.cash_boxes'));
        $this->assertEquals(100.0, (float) ($cashBoxes->firstWhere('currency_code', 'SAR')['expected_amount'] ?? 0));
        $this->assertEquals(4200.0, (float) ($cashBoxes->firstWhere('currency_code', 'YER')['expected_amount'] ?? 0));

        $bootCustomer = collect($boot->json('data.customers'))->firstWhere('id', $shihrCustomer->id);
        $this->assertNotEmpty($bootCustomer['accounts']);

        // Admin inspects cycle cash boxes and closes with SAR variance (-10.00 SAR short)
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->getJson("/api/v1/admin/cycles/{$cleanCycleId}")
            ->assertOk()
            ->assertJsonCount(2, 'data.cash_boxes');

        $closeRes = $this->withToken($adminToken)
            ->postJson("/api/v1/admin/cycles/{$cleanCycleId}/close", [
                'delivered_cash_boxes' => [
                    ['currency_code' => 'SAR', 'delivered_amount' => 90.00],
                    ['currency_code' => 'YER', 'delivered_amount' => 4200.00],
                ],
                'notes' => 'إغلاق بصناديق متعددة العملات مع عجز 10 سعودي',
            ])
            ->assertOk()
            ->assertJsonPath('data.cycle.status', 'closed');

        $sarClosedBox = CycleCashBox::query()->where('settlement_cycle_id', $cleanCycleId)->where('currency_code', 'SAR')->firstOrFail();
        $yerClosedBox = CycleCashBox::query()->where('settlement_cycle_id', $cleanCycleId)->where('currency_code', 'YER')->firstOrFail();
        $this->assertSame('100.00', $sarClosedBox->expected_amount);
        $this->assertSame('90.00', $sarClosedBox->delivered_amount);
        $this->assertSame('4200.00', $yerClosedBox->expected_amount);
        $this->assertSame('4200.00', $yerClosedBox->delivered_amount);

        $audit = AuditLog::query()
            ->where('action', 'cycle_closed')
            ->where('entity_id', $cleanCycleId)
            ->latest('id')
            ->firstOrFail();
        $this->assertTrue((bool) $audit->is_red_flag);
    }

    public function test_offline_sync_supports_split_invoices_and_cross_currency_linked_payments(): void
    {
        Storage::fake('local');
        $ctx = $this->seedMultiCurrencyScenario();
        $distributor = $ctx['distributor'];
        $sarProduct = $ctx['sarProduct'];
        $yerProduct = $ctx['yerProduct'];
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();

        $token = $distributor->createToken('dist-sync-multi')->plainTextToken;

        $customerUuid = (string) Str::uuid();
        $sarCustodyUuid = (string) Str::uuid();
        $yerCustodyUuid = (string) Str::uuid();
        $invoiceUuid = (string) Str::uuid();
        $paymentUuid = (string) Str::uuid();

        $sarCustodyTotal = 2 * (float) $sarProduct->carton_price;
        $yerCustodyTotal = 2 * (float) $yerProduct->carton_price;

        $syncRes = $this->withToken($token)
            ->postJson('/api/v1/distributor/sync', [
                'batch_uuid' => (string) Str::uuid(),
                'include_bootstrap' => true,
                'customers' => [
                    [
                        'client_uuid' => $customerUuid,
                        'name' => 'بقالة المزامنة متعددة العملات',
                        'phone' => '771122334',
                        'region_id' => $mukalla->id,
                        'device_created_at' => now('Asia/Aden')->subMinutes(30)->toIso8601String(),
                    ],
                ],
                'custodies' => [
                    [
                        'client_uuid' => $sarCustodyUuid,
                        'currency_code' => 'SAR',
                        'paper_invoice_number' => 'MC-SYNC-9001-SAR',
                        'paper_invoice_total' => $sarCustodyTotal,
                        'paper_photo_base64' => $this->fakeBase64Png(),
                        'device_created_at' => now('Asia/Aden')->subMinutes(21)->toIso8601String(),
                        'items' => [
                            ['product_id' => $sarProduct->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                        ],
                    ],
                    [
                        'client_uuid' => $yerCustodyUuid,
                        'currency_code' => 'YER',
                        'paper_invoice_number' => 'MC-SYNC-9001-YER',
                        'paper_invoice_total' => $yerCustodyTotal,
                        'paper_photo_base64' => $this->fakeBase64Png(),
                        'device_created_at' => now('Asia/Aden')->subMinutes(20)->toIso8601String(),
                        'items' => [
                            ['product_id' => $yerProduct->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                        ],
                    ],
                ],
                'invoices' => [
                    [
                        'client_uuid' => $invoiceUuid,
                        'customer_client_uuid' => $customerUuid,
                        'items' => [
                            ['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                            ['product_id' => $yerProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                        ],
                        'payments_by_currency' => [
                            'SAR' => ['paid_amount' => 40, 'paid_currency_code' => 'SAR'],
                            'YER' => ['paid_amount' => 0, 'paid_currency_code' => 'YER'],
                        ],
                        'device_created_at' => now('Asia/Aden')->subMinutes(10)->toIso8601String(),
                    ],
                ],
                'payments' => [
                    [
                        'client_uuid' => $paymentUuid,
                        'customer_client_uuid' => $customerUuid,
                        'invoice_client_uuid' => $invoiceUuid,
                        'account_currency_code' => 'YER',
                        'paid_currency_code' => 'YER',
                        'paid_amount' => 4200,
                        'device_created_at' => now('Asia/Aden')->subMinutes(5)->toIso8601String(),
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.failed', 0)
            ->assertJsonPath('data.summary.synced', 5)
            ->assertJsonPath('data.results.custodies.0.currency_code', 'SAR')
            ->assertJsonPath('data.results.custodies.1.currency_code', 'YER')
            ->assertJsonPath('data.results.invoices.0.is_split', true)
            ->assertJsonPath('data.results.invoices.0.invoices_count', 2)
            ->assertJsonPath('data.results.payments.0.paid_currency_code', 'YER')
            ->assertJsonPath('data.results.payments.0.account_amount', '4200.00');

        $syncedCustomer = Customer::query()->where('client_uuid', $customerUuid)->firstOrFail();
        $this->assertSame('60.00', $syncedCustomer->accountFor('SAR')->current_balance);
        $this->assertSame('0.00', $syncedCustomer->accountFor('YER')->current_balance);
    }

    public function test_multi_currency_custodies_persist_currency_code_and_reject_mixed_currency_items(): void
    {
        Storage::fake('local');
        $ctx = $this->seedMultiCurrencyScenario();
        $admin = $ctx['admin'];
        $distributor = $ctx['distributor'];
        $cycle = $ctx['cycle'];
        $sarProduct = $ctx['sarProduct'];
        $yerProduct = $ctx['yerProduct'];

        $distToken = $distributor->createToken('dist-custody-curr')->plainTextToken;
        $adminToken = $admin->createToken('admin-custody-curr')->plainTextToken;

        $initialSarStock = (int) (VanStock::query()
            ->where('distributor_id', $distributor->id)
            ->where('product_id', $sarProduct->id)
            ->value('quantity_base_units') ?? 0);
        $initialYerStock = (int) (VanStock::query()
            ->where('distributor_id', $distributor->id)
            ->where('product_id', $yerProduct->id)
            ->value('quantity_base_units') ?? 0);

        // 1. Creating a SAR custody with SAR products succeeds and persists currency_code = 'SAR'
        $sarCustodyRes = $this->withToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'currency_code' => 'SAR',
                'paper_invoice_number' => 'CUST-SAR-101',
                'paper_invoice_total' => 2 * (float) $sarProduct->carton_price,
                'paper_photo_base64' => $this->fakeBase64Png(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 2, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.currency_code', 'SAR')
            ->assertJsonPath('data.is_matched', true)
            ->assertJsonPath('data.items.0.currency_code', 'SAR');

        $this->assertDatabaseHas('custodies', [
            'id' => (int) $sarCustodyRes->json('data.id'),
            'paper_invoice_number' => 'CUST-SAR-101',
            'currency_code' => 'SAR',
        ]);

        // 2. Creating a YER custody with YER products succeeds and persists currency_code = 'YER'
        $yerCustodyRes = $this->withToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'currency_code' => 'YER',
                'paper_invoice_number' => 'CUST-YER-102',
                'paper_invoice_total' => 3 * (float) $yerProduct->carton_price,
                'paper_photo_base64' => $this->fakeBase64Png(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [
                    ['product_id' => $yerProduct->id, 'cartons_qty' => 3, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.currency_code', 'YER')
            ->assertJsonPath('data.is_matched', true)
            ->assertJsonPath('data.items.0.currency_code', 'YER');

        $this->assertDatabaseHas('custodies', [
            'id' => (int) $yerCustodyRes->json('data.id'),
            'paper_invoice_number' => 'CUST-YER-102',
            'currency_code' => 'YER',
        ]);

        $stockAfterValidCustodiesSar = (int) VanStock::query()
            ->where('distributor_id', $distributor->id)
            ->where('product_id', $sarProduct->id)
            ->value('quantity_base_units');
        $stockAfterValidCustodiesYer = (int) VanStock::query()
            ->where('distributor_id', $distributor->id)
            ->where('product_id', $yerProduct->id)
            ->value('quantity_base_units');

        $this->assertSame($initialSarStock + (2 * (int) $sarProduct->units_per_carton), $stockAfterValidCustodiesSar);
        $this->assertSame($initialYerStock + (3 * (int) $yerProduct->units_per_carton), $stockAfterValidCustodiesYer);

        // 3a. Submitting a YER product inside a SAR custody fails with 422
        $this->withToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'currency_code' => 'SAR',
                'paper_invoice_number' => 'CUST-MIX-FAIL-01',
                'paper_invoice_total' => (float) $yerProduct->carton_price,
                'paper_photo_base64' => $this->fakeBase64Png(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [
                    ['product_id' => $yerProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'لا يمكن خلط أصناف بعملات مختلفة داخل نفس فاتورة العهدة.');

        // 3b. Submitting mixed SAR + YER items together in a single custody fails with 422 and leaves van stock unchanged
        $this->withToken($distToken)
            ->postJson('/api/v1/distributor/custodies', [
                'client_uuid' => (string) Str::uuid(),
                'currency_code' => 'SAR',
                'paper_invoice_number' => 'CUST-MIX-FAIL-02',
                'paper_invoice_total' => (float) $sarProduct->carton_price + (float) $yerProduct->carton_price,
                'paper_photo_base64' => $this->fakeBase64Png(),
                'device_created_at' => now('Asia/Aden')->toIso8601String(),
                'items' => [
                    ['product_id' => $sarProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                    ['product_id' => $yerProduct->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'لا يمكن خلط أصناف بعملات مختلفة داخل نفس فاتورة العهدة.');

        $this->assertDatabaseMissing('custodies', ['paper_invoice_number' => 'CUST-MIX-FAIL-01']);
        $this->assertDatabaseMissing('custodies', ['paper_invoice_number' => 'CUST-MIX-FAIL-02']);

        $this->assertSame(
            $stockAfterValidCustodiesSar,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $sarProduct->id)->value('quantity_base_units')
        );
        $this->assertSame(
            $stockAfterValidCustodiesYer,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $yerProduct->id)->value('quantity_base_units')
        );

        // 4. Verify Admin cycle details & distributor profile expose custody currency_code
        Auth::forgetGuards();
        $cycleDetail = $this->withToken($adminToken)
            ->getJson("/api/v1/admin/cycles/{$cycle->id}")
            ->assertOk();

        $custodiesByNum = collect($cycleDetail->json('data.custodies'))->keyBy('paper_invoice_number');
        $this->assertSame('SAR', $custodiesByNum->get('CUST-SAR-101')['currency_code'] ?? null);
        $this->assertSame('YER', $custodiesByNum->get('CUST-YER-102')['currency_code'] ?? null);
    }
}
