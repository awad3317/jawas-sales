<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUxPolishV3Test extends TestCase
{
    use RefreshDatabase;

    public function test_unified_sales_invoice_terminology_across_admin_and_distributor_views(): void
    {
        $adminHtml = (string) $this->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('فواتير المبيعات وسندات القبض', $adminHtml);
        $this->assertStringContainsString('فواتير المبيعات', $adminHtml);
        $this->assertStringContainsString('فاتورة مبيعات', $adminHtml);
        $this->assertStringNotContainsString('فواتير الدورة', $adminHtml);
        $this->assertStringNotContainsString('فواتير البيع فقط', $adminHtml);
        $this->assertStringNotContainsString("'فاتورة بيع'", $adminHtml);

        $appHtml = (string) $this->get('/app')->assertOk()->getContent();
        $this->assertStringContainsString('فواتير المبيعات', $appHtml);
        $this->assertStringContainsString('فاتورة مبيعات', $appHtml);

        $posHtml = (string) $this->get('/app/pos')->assertOk()->getContent();
        $this->assertStringContainsString('فاتورة مبيعات جديدة', $posHtml);
        $this->assertStringContainsString('حفظ وطباعة فاتورة المبيعات', $posHtml);
        $this->assertStringNotContainsString('فاتورة بيع جديدة', $posHtml);

        $inventoryHtml = (string) $this->get('/app/inventory')->assertOk()->getContent();
        $this->assertStringContainsString('جرد السيارة وفواتير المبيعات', $inventoryHtml);
        $this->assertStringNotContainsString('جرد السيارة والفواتير', $inventoryHtml);
        $this->assertStringNotContainsString('فواتير الفترة', $inventoryHtml);

        $statementHtml = (string) $this->get('/app/statement/1')->assertOk()->getContent();
        $this->assertStringContainsString('فواتير المبيعات (عليه)', $statementHtml);
        $this->assertStringContainsString('عليه (فاتورة مبيعات)', $statementHtml);
        $this->assertStringNotContainsString('فواتير (عليه)', $statementHtml);
        $this->assertStringNotContainsString('عليه (فاتورة بيع)', $statementHtml);

        $custodyHtml = (string) $this->get('/app/custody')->assertOk()->getContent();
        $this->assertStringContainsString('الفاتورة الورقية', $custodyHtml);
    }

    public function test_admin_lifetime_customer_statement_api_returns_untruncated_history_and_opening_balance(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var User $admin */
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        /** @var User $distributor */
        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        /** @var SettlementCycle $cycle */
        $cycle = SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->firstOrFail();
        /** @var Region $region */
        $region = Region::query()->firstOrFail();
        $createdAt = now('Asia/Aden')->subDays(30);
        /** @var Customer $customer */
        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'region_id' => $region->id,
            'name' => 'بقالة اختبار الكشف الدائم',
            'phone' => '967779998887',
            'address' => 'شارع الستين',
            'created_by' => $admin->id,
            'current_balance' => 0,
            'is_active' => true,
            'device_created_at' => $createdAt,
            'synced_at' => $createdAt,
        ]);

        $running = 0.0;
        for ($i = 1; $i <= 55; $i++) {
            $ts = $i <= 30
                ? now('Asia/Aden')->subDays(20)->addMinutes($i)
                : now('Asia/Aden')->subDays(2)->addMinutes($i);
            $amount = 1000.0;
            $running += $amount;

            $invoice = Invoice::query()->create([
                'client_uuid' => (string) Str::uuid(),
                'invoice_number' => sprintf('INV-TEST-%03d', $i),
                'distributor_id' => $distributor->id,
                'customer_id' => $customer->id,
                'settlement_cycle_id' => $cycle->id,
                'payment_type' => 'credit',
                'currency_code' => 'YER',
                'exchange_rate' => 1.0,
                'subtotal_base' => $amount,
                'discount_total_base' => 0,
                'grand_total_original' => $amount,
                'grand_total_base' => $amount,
                'paid_amount_original' => 0,
                'paid_amount_base' => 0,
                'remaining_credit_base' => $amount,
                'device_created_at' => $ts,
                'synced_at' => $ts,
            ]);

            CustomerLedgerEntry::query()->create([
                'customer_id' => $customer->id,
                'distributor_id' => $distributor->id,
                'settlement_cycle_id' => $cycle->id,
                'entry_type' => 'invoice',
                'reference_id' => $invoice->id,
                'currency_code' => 'YER',
                'exchange_rate' => 1.0,
                'amount_original' => $amount,
                'debit' => $amount,
                'credit' => 0,
                'balance_after' => $running,
                'device_created_at' => $ts,
                'created_at' => $ts,
            ]);
        }

        $customer->update(['current_balance' => $running]);

        Sanctum::actingAs($admin);

        $this->postJson("/api/v1/admin/customers/{$customer->id}/office-payment", [
            'amount' => 5000,
            'currency_code' => 'YER',
            'notes' => 'سداد مكتبي لاختبار الصلاحية الكاملة',
        ])->assertStatus(201);

        // Full lifetime history (no pagination truncation when per_page is omitted)
        $fullRes = $this->getJson("/api/v1/admin/customers/{$customer->id}/statement")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.customer.id', $customer->id)
            ->assertJsonPath('data.summary.invoices_count', 55)
            ->assertJsonPath('data.summary.payments_count', 1);

        $this->assertNotEmpty($fullRes->json('data.customer.created_at'));
        $this->assertCount(56, $fullRes->json('data.ledger'));
        $this->assertCount(56, $fullRes->json('data.entries'));
        $this->assertCount(55, $fullRes->json('data.invoices'));
        $this->assertCount(1, $fullRes->json('data.payments'));
        $this->assertSame('فاتورة مبيعات', $fullRes->json('data.ledger.0.type_label'));
        $this->assertSame('admin', $fullRes->json('data.payments.0.collected_by_type'));
        $this->assertNotEmpty($fullRes->json('data.summary.first_transaction_at'));
        $this->assertNotEmpty($fullRes->json('data.summary.last_transaction_at'));

        // Date-filtered statement computes exact opening_balance prior to from_date
        $fromDate = now('Asia/Aden')->subDays(5)->toDateString();
        $filteredRes = $this->getJson("/api/v1/admin/customers/{$customer->id}/statement?from_date={$fromDate}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEquals(30000.0, (float) $filteredRes->json('data.summary.opening_balance'));
        $this->assertEquals(50000.0, (float) $filteredRes->json('data.summary.closing_balance'));
        $this->assertCount(26, $filteredRes->json('data.entries'));
    }

    public function test_admin_full_page_customer_profile_and_styled_confirm_modals_replace_native_confirms(): void
    {
        $adminHtml = (string) $this->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString("activeTab === 'customer-profile'", $adminHtml);
        $this->assertStringContainsString('backFromCustomerProfile', $adminHtml);
        $this->assertStringContainsString('statementCustomerInvoices', $adminHtml);
        $this->assertStringContainsString('statementCustomerPayments', $adminHtml);
        $this->assertStringContainsString('كشف الحساب الكامل (منذ التسجيل)', $adminHtml);
        $adminAppJs = (string) file_get_contents(public_path('js/jawas-admin-app.js'));
        $this->assertStringContainsString('openConfirm(', $adminAppJs);
        $this->assertStringContainsString('executeConfirm()', $adminHtml);
        $this->assertStringContainsString('closeConfirm(', $adminHtml);
        $this->assertStringContainsString('confirmModal.open', $adminHtml);
        $this->assertStringNotContainsString('customerStatementModalOpen', $adminHtml);
        $this->assertStringNotContainsString('resetDeviceModalOpen', $adminHtml);

        $appHtml = (string) $this->get('/app')->assertOk()->getContent();
        $this->assertStringContainsString('js/jawas-distributor-app.js?v=36', $appHtml);
        $distributorAppJs = (string) file_get_contents(public_path('js/jawas-distributor-app.js'));
        $this->assertStringContainsString('$store.ui.confirmModal.open', $appHtml);
        $this->assertStringContainsString('openConfirm:', $distributorAppJs);
        $this->assertStringContainsString('$store.ui.executeConfirm()', $appHtml);

        $posHtml = (string) $this->get('/app/pos')->assertOk()->getContent();
        $this->assertStringContainsString('confirmResetCart()', $posHtml);

        $custodyHtml = (string) $this->get('/app/custody')->assertOk()->getContent();
        $this->assertStringContainsString('confirmResetCustodyForm()', $custodyHtml);

        $scanDirs = [
            resource_path('views'),
            public_path('js'),
            resource_path('js'),
        ];

        foreach ($scanDirs as $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            foreach (File::allFiles($dir) as $file) {
                $content = (string) File::get($file->getPathname());
                $this->assertSame(
                    0,
                    preg_match('/(?<![\w.$])(?:window\.)?confirm\s*\(/', $content),
                    "Native confirm() found in {$file->getPathname()}"
                );
            }
        }
    }

    public function test_sw_and_css_versions_are_bumped_and_no_physical_public_admin_dir_exists(): void
    {
        $this->assertFalse(is_dir(public_path('admin')));

        $this->get('/admin')
            ->assertOk()
            ->assertSee('assets/css/admin-overrides.css?v=27', false)
            ->assertSee('js/jawas-admin-app.js?v=27', false);
        $this->assertStringContainsString(
            'jawas-admin-pwa-v27',
            (string) $this->get('/admin/sw.js')->assertOk()->getContent()
        );

        $this->get('/app')
            ->assertOk()
            ->assertSee('assets/css/distributor-overrides.css?v=36', false);
        $this->assertStringContainsString(
            'jawas-distributor-pwa-v36',
            (string) File::get(public_path('sw.js'))
        );

        $this->assertFileExists(public_path('assets/css/admin.css'));
        $this->assertGreaterThan(1000, File::size(public_path('assets/css/admin.css')));
        $adminCompiledCss = (string) File::get(public_path('assets/css/admin.css'));
        $this->assertStringContainsString('cursor:pointer', $adminCompiledCss);
        $this->assertStringContainsString('cursor:not-allowed', $adminCompiledCss);
        $this->assertStringContainsString('button:not(:disabled)', $adminCompiledCss);

        $this->assertFileExists(public_path('assets/css/distributor.css'));
        $this->assertGreaterThan(1000, File::size(public_path('assets/css/distributor.css')));
        $distCompiledCss = (string) File::get(public_path('assets/css/distributor.css'));
        $this->assertStringContainsString('cursor:pointer', $distCompiledCss);
        $this->assertStringContainsString('cursor:not-allowed', $distCompiledCss);
        $this->assertStringContainsString('button:not(:disabled)', $distCompiledCss);
    }
}
