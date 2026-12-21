<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminSwAndStartupPerformanceTest extends TestCase
{
    public function test_admin_sw_registered_url_returns_200_js_and_distributor_sw_skips_admin(): void
    {
        $html = (string) $this->get('/admin')->assertOk()->getContent();

        $matched = preg_match(
            "/navigator\.serviceWorker\.register\(\s*'([^']+)'\s*,\s*\{\s*scope:\s*'([^']+)'\s*\}\s*\)/",
            $html,
            $matches
        );

        $this->assertSame(1, $matched, 'Admin shell must register a Service Worker explicitly.');

        $swUrl = $matches[1];
        $scope = $matches[2];
        $this->assertSame('/admin/sw.js', $swUrl);
        $this->assertSame('/admin/', $scope);

        $swRes = $this->get($swUrl)->assertOk();
        $this->assertStringContainsString('application/javascript', strtolower((string) $swRes->headers->get('Content-Type')));
        $this->assertStringContainsString('no-cache', strtolower((string) $swRes->headers->get('Cache-Control')));
        $this->assertSame('/admin/', $swRes->headers->get('Service-Worker-Allowed'));

        $adminSwBody = (string) $swRes->getContent();
        $this->assertStringContainsString('jawas-admin-pwa-v27', $adminSwBody);
        $this->assertStringContainsString('/js/jawas-admin-app.js', $adminSwBody);
        $this->assertStringContainsString('handleStaleWhileRevalidate', $adminSwBody);
        $this->assertStringContainsString("url.pathname.startsWith('/api/')", $adminSwBody);
        $this->assertStringContainsString("url.pathname === '/admin/sw.js'", $adminSwBody);

        $rootSwBody = (string) File::get(public_path('sw.js'));
        $this->assertStringContainsString("url.pathname === '/admin'", $rootSwBody);
        $this->assertStringContainsString("url.pathname.startsWith('/admin/')", $rootSwBody);
        $this->assertStringContainsString("url.pathname.startsWith('/assets/css/admin')", $rootSwBody);
        $this->assertStringContainsString("url.pathname.startsWith('/assets/admin-icons/')", $rootSwBody);
        $this->assertStringContainsString("url.pathname.startsWith('/js/jawas-admin-')", $rootSwBody);
    }

    public function test_admin_js_is_externalized_and_heavy_tabs_and_modals_are_lazy_mounted(): void
    {
        $adminAppJsPath = public_path('js/jawas-admin-app.js');
        $this->assertFileExists($adminAppJsPath);

        $adminAppJs = (string) File::get($adminAppJsPath);
        $this->assertStringContainsString("document.addEventListener('alpine:init'", $adminAppJs);
        $this->assertStringContainsString('_serverSnapshotApplied', $adminAppJs);
        $this->assertStringContainsString('getSnapshot()', $adminAppJs);

        $html = (string) $this->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('js/jawas-admin-app.js?v=27', $html);
        $this->assertStringContainsString('assets/css/admin-overrides.css?v=27', $html);
        $this->assertStringNotContainsString("document.addEventListener('alpine:init'", $html);

        // Inactive heavy tabs are wrapped in <template x-if="...">
        foreach (['cycles', 'cycle-details', 'transactions', 'customers', 'customer-profile', 'distributors', 'distributor-profile', 'regions', 'products', 'currencies', 'auditLogs'] as $tab) {
            $this->assertStringContainsString('<template x-if="activeTab === \''.$tab.'\'">', $html);
        }

        // Closed heavy modals are wrapped in <template x-if="...">
        foreach (['regionModalOpen', 'distributorModalOpen', 'outboxModalOpen', 'productModalOpen', 'currencyModalOpen', 'openCycleModalOpen', 'distributorClearanceModalOpen', 'photoLightboxOpen', 'customerModalOpen', 'openAccountModalOpen', 'officePaymentModalOpen', 'archiveDetailModalOpen'] as $modalFlag) {
            $this->assertStringContainsString('<template x-if="'.$modalFlag.'">', $html);
        }
    }

    public function test_distributor_js_is_externalized_precached_and_uses_non_blocking_boot_with_composite_indexes(): void
    {
        $appJsPath = public_path('js/jawas-distributor-app.js');
        $this->assertFileExists($appJsPath);
        $appJs = (string) File::get($appJsPath);

        $this->assertStringContainsString("document.addEventListener('alpine:init'", $appJs);
        $this->assertStringContainsString('hasPendingOutbox', $appJs);
        $this->assertStringContainsString('outboxReady', $appJs);

        $html = (string) $this->get('/app')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<script\s+defer\s+src="[^"]*js\/jawas-distributor-app\.js\?v=36"><\/script>/', $html);
        $this->assertStringContainsString('assets/css/distributor-overrides.css?v=36', $html);
        $this->assertStringNotContainsString("document.addEventListener('alpine:init'", $html);
        $this->assertLessThan(30 * 1024, filesize(resource_path('views/distributor/layouts/app.blade.php')), 'Externalized distributor layout must stay lean (<30 KB).');
        $this->assertLessThan(200 * 1024, strlen($html), 'Externalized /app HTML response must drop dramatically from ~600 KB.');

        $swBody = (string) File::get(public_path('sw.js'));
        $this->assertStringContainsString('jawas-distributor-pwa-v36', $swBody);
        $this->assertStringContainsString("'/js/jawas-distributor-app.js?v=36'", $swBody);
        $this->assertStringContainsString('handleStaleWhileRevalidate', $swBody);
        $this->assertStringContainsString('cacheFirst', $swBody);
        $this->assertStringContainsString("url.pathname.startsWith('/api/')", $swBody);
        $this->assertStringContainsString("!key.startsWith('jawas-admin-pwa-')", $swBody);

        // Verify composite indexes were safely created for existing columns
        $expectedIndexes = [
            'invoices' => [
                'invoices_customer_created_idx',
                'invoices_cycle_created_idx',
                'invoices_distributor_created_idx',
            ],
            'invoice_items' => [
                'invoice_items_invoice_product_idx',
            ],
            'payments' => [
                'payments_customer_created_idx',
                'payments_cycle_created_idx',
            ],
            'sales_returns' => [
                'sr_cycle_returned_idx',
            ],
            'customer_ledger_entries' => [
                'cle_customer_type_created_idx',
            ],
        ];

        foreach ($expectedIndexes as $table => $names) {
            $indexNames = array_map(
                static fn (array $index): string => strtolower((string) $index['name']),
                Schema::getIndexes($table)
            );
            foreach ($names as $name) {
                $this->assertContains(strtolower($name), $indexNames, "Missing index {$name} on {$table}");
            }
        }
    }

    public function test_admin_printable_cycle_audit_report_shows_negative_expected_cash_and_sales_returns_section(): void
    {
        $adminHtml = (string) $this->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString(
            "expected_cash_by_currency : null), '0', true)",
            $adminHtml
        );
        $this->assertStringContainsString('مرتجعات المبيعات في الدورة', $adminHtml);
        $this->assertStringContainsString('رد كاش (يُخصم من الصندوق)', $adminHtml);
        $this->assertStringContainsString('خصم مديونية', $adminHtml);
        $this->assertStringContainsString('إجمالي المرتجعات', $adminHtml);
        $this->assertStringContainsString('printDocument.data.sales_returns', $adminHtml);
        $this->assertStringContainsString('formatReturnSettlementLabel(pr.settlement_type)', $adminHtml);
        $this->assertStringContainsString('formatReturnItemsSummary(pr)', $adminHtml);
        $this->assertStringContainsString('المصروف للموزع (تسوية رصيد سالب سابق)', $adminHtml);
    }
}
