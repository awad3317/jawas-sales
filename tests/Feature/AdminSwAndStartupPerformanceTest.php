<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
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
        $this->assertStringContainsString('jawas-admin-pwa-v23', $adminSwBody);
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
        $this->assertStringContainsString('js/jawas-admin-app.js?v=23', $html);
        $this->assertStringContainsString('assets/css/admin-overrides.css?v=23', $html);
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
}
