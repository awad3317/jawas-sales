<?php

namespace Tests\Feature;

use Tests\TestCase;

class DistributorPwaTest extends TestCase
{
    public function test_login_screen_renders_cleanly_with_rtl_card_fix_and_cache_busted_assets(): void
    {
        $response = $this->get(route('distributor.login'));

        $response->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('assets/css/distributor.css?v=', false)
            ->assertSee('js/jawas-api.js?v=', false)
            ->assertSee('js/jawas-offline.js?v=', false)
            ->assertSee('assets/js/alpine.min.js', false)
            ->assertDontSee('window.JawasApi.requireAuth()', false)
            ->assertDontSee('قيد التجهيز')
            ->assertSee('overflow-hidden', false)
            ->assertSee('p-5 sm:p-6', false)
            ->assertSee('pl-4 pr-16', false)
            ->assertSee('top-1/2 -translate-y-1/2', false)
            ->assertSee('تسجيل دخول الموزع')
            ->assertSee('تسجيل الدخول وتحميل البيانات');
    }

    public function test_home_screen_renders_live_kpis_quick_collect_payment_modal_and_receipt_modal_without_placeholders(): void
    {
        $response = $this->get(route('distributor.home'));

        $response->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('manifest.json', false)
            ->assertSee('js/jawas-api.js?v=', false)
            ->assertSee('js/jawas-offline.js?v=', false)
            ->assertSee('window.JawasApi.requireAuth()', false)
            ->assertSee('assets/css/distributor.css?v=', false)
            ->assertSee('assets/css/distributor-overrides.css?v=35', false)
            ->assertSee('js/jawas-distributor-app.js?v=35', false)
            ->assertSee('defer src=', false)
            ->assertSee('assets/js/alpine.min.js', false)
            ->assertSee('apple-touch-icon.png', false)
            ->assertSee('jawas-status-pill', false)
            ->assertSee('jawas-skeleton', false)
            ->assertSee('promptInstall', false)
            ->assertDontSee('@vite', false)
            ->assertDontSee('قيد التجهيز')
            ->assertDontSee('85,000')
            ->assertDontSee('140,000')
            ->assertSee('pb-28', false)
            ->assertSee('jawas-home-list', false)
            ->assertSee('jawas-fab-stack', false)
            ->assertSee('+ بقالة جديدة')
            ->assertSee('بانتظار المزامنة')
            ->assertSee('صندوق المزامنة الموحد')
            ->assertSee('سند قبض جديد — له')
            ->assertSee('حفظ وطباعة سند قبض')
            ->assertSee('thermal-receipt-paper', false)
            ->assertSee('طباعة الإيصال')
            ->assertSee('نسخة معاد طباعتها')
            ->assertSee('+967')
            ->assertSee('77XXXXXXX', false)
            ->assertSee('وصف المكان / المعلم القريب')
            ->assertSee('الكاش المتوقع')
            ->assertSee('كراتين السيارة')
            ->assertSee('الآجل بالسوق')
            ->assertSee('تحديث البيانات')
            ->assertSee('شركة جواس • v1.0.0 PWA')
            ->assertSee('إضافة بقالة جديدة');

        $distributorAppJs = (string) file_get_contents(public_path('js/jawas-distributor-app.js'));
        $this->assertStringContainsString('JawasBalance', $distributorAppJs);
        $this->assertStringContainsString('jawasHaptic', $distributorAppJs);
        $this->assertStringContainsString('sortCustomersArabic', $distributorAppJs);
        $this->assertStringContainsString('printThermalReceiptElement', $distributorAppJs);

        $homeHtml = (string) $response->getContent();
        $this->assertSame(
            2,
            preg_match_all('/class="jawas-fab-btn\b/', $homeHtml),
            'Home screen must render at most 2 floating action buttons.'
        );
    }

    public function test_statement_screen_renders_live_ledger_filters_payment_actions_and_zero_placeholders(): void
    {
        $response = $this->get(route('distributor.statement', 1));

        $response->assertOk()
            ->assertDontSee('قيد التجهيز')
            ->assertDontSee('سجل الحركات (محمي)')
            ->assertDontSee('اضغط على أي حركة لعرض وطباعة الإيصال')
            ->assertSee('بقالة الأمل')
            ->assertSee('771234567')
            ->assertSee('شارع الستين، بجانب مسجد الشهداء')
            ->assertSee('الرصيد الحالي')
            ->assertSee('إجمالي عليه')
            ->assertSee('إجمالي له')
            ->assertSee('فواتير المبيعات (عليه)')
            ->assertSee('سندات قبض (له)')
            ->assertSee('isEntryPrintable', false)
            ->assertSee('عليه (فاتورة مبيعات)')
            ->assertSee('له (تسجيل دفعة)')
            ->assertSee('thermal-receipt-paper', false)
            ->assertSee('title="تعديل بيانات البقالة"', false)
            ->assertSee('تعديل بيانات البقالة')
            ->assertSee('حفظ التعديلات')
            ->assertSee('submitEditCustomer', false)
            ->assertSee('aria-label="واتساب"', false);

        $this->get(route('distributor.statement'))->assertOk()->assertDontSee('قيد التجهيز');
        $this->get(route('distributor.statement', 6))->assertOk()->assertSee('بقالة الريان');
    }

    public function test_pos_screen_renders_mixed_unit_accordion_multi_currency_checkout_and_zero_placeholders(): void
    {
        $response = $this->get(route('distributor.pos', ['store' => 2]));

        $response->assertOk()
            ->assertDontSee('قيد التجهيز')
            ->assertSee('فاتورة مبيعات جديدة')
            ->assertSee('+ جديد')
            ->assertSee('✓ في السيارة')
            ->assertSee('🛒 السلة')
            ->assertSee('★ الأكثر مبيعاً')
            ->assertSee('بسكويت')
            ->assertSee('شوكولاتة')
            ->assertSee('عصائر')
            ->assertSee('كاش')
            ->assertSee('جزئي')
            ->assertSee('آجل')
            ->assertSee('عملة الدفع', false)
            ->assertSee('زيادة الكراتين', false)
            ->assertSee('زيادة الوحدة الصغرى', false)
            ->assertSee('مسح البحث', false)
            ->assertSee('thermal-receipt-paper', false)
            ->assertSee('حفظ وطباعة فاتورة المبيعات');
    }

    public function test_custody_screen_renders_mixed_units_camera_upload_offline_badges_and_history_tab(): void
    {
        $response = $this->get(route('distributor.custody'));

        $response->assertOk()
            ->assertDontSee('قيد التجهيز')
            ->assertSee('استلام بضاعة (عهدة جديدة)')
            ->assertSee('استلام عهدة جديدة')
            ->assertSee('سجل العهد المستلمة')
            ->assertSee('بانتظار المزامنة')
            ->assertSee('تصوير الفاتورة الورقية (إجباري)')
            ->assertSee('capture="environment"', false)
            ->assertSee('مطابق للفاتورة الورقية')
            ->assertSee('اعتماد وقفل العهدة')
            ->assertSee('jawas-custody-toolbar', false)
            ->assertSee('ابحث باسم الصنف أو الرمز...')
            ->assertSee('المُدخَلة فقط')
            ->assertSee('مسح البحث')
            ->assertSee('jawas-custody-row', false)
            ->assertSee('toggleEnteredReview', false)
            ->assertSee('عملة فاتورة العهدة')
            ->assertSee('selectCustodyCurrency', false)
            ->assertDontSee('إجمالي الفاتورة الورقية (ر.ي)');
    }

    public function test_inventory_screen_renders_live_stock_quick_links_and_invoices_tab_without_placeholders(): void
    {
        $this->get(route('distributor.inventory'))
            ->assertOk()
            ->assertDontSee('قيد التجهيز')
            ->assertSee('جرد السيارة وفواتير المبيعات')
            ->assertSee('تحديث البيانات')
            ->assertSee('فاتورة مبيعات جديدة')
            ->assertSee('استلام عهدة جديدة')
            ->assertSee('الأصناف المتوفرة')
            ->assertSee('إجمالي الكراتين')
            ->assertSee('الوحدات المفتوحة');

        $this->get(route('distributor.inventory', ['tab' => 'invoices']))
            ->assertOk()
            ->assertDontSee('قيد التجهيز')
            ->assertSee('فواتير المبيعات')
            ->assertSee('إعادة طباعة');
    }

    public function test_pwa_manifest_service_worker_unified_sync_and_print_css_exist(): void
    {
        $this->assertFileExists(public_path('manifest.json'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('js/jawas-api.js'));
        $this->assertFileExists(public_path('js/jawas-offline.js'));
        $this->assertFileExists(public_path('assets/css/distributor.css'));
        $this->assertFileExists(public_path('assets/css/distributor-overrides.css'));
        $this->assertFileExists(public_path('assets/js/alpine.min.js'));

        $swContents = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('jawas-distributor-pwa-v35', $swContents);
        $this->assertStringContainsString('/assets/icons/icon-192.png', $swContents);
        $this->assertStringContainsString('/assets/icons/icon-512.png', $swContents);
        $this->assertStringContainsString('/assets/icons/icon-maskable-512.png', $swContents);
        $this->assertStringContainsString('/assets/icons/apple-touch-icon.png', $swContents);
        $this->assertStringContainsString('/assets/css/distributor-overrides.css', $swContents);
        $this->assertStringContainsString('/js/jawas-offline.js', $swContents);
        $this->assertStringContainsString('/js/jawas-distributor-app.js', $swContents);
        $this->assertStringContainsString('handleStaleWhileRevalidate', $swContents);
        $this->assertStringContainsString('cacheFirst', $swContents);
        $this->assertStringContainsString("url.pathname === '/sw.js'", $swContents);

        $iconFiles = [
            public_path('assets/icons/icon-192.png') => [192, 192],
            public_path('assets/icons/icon-512.png') => [512, 512],
            public_path('assets/icons/icon-maskable-512.png') => [512, 512],
            public_path('assets/icons/apple-touch-icon.png') => [180, 180],
        ];
        foreach ($iconFiles as $iconPath => [$expectedW, $expectedH]) {
            $this->assertFileExists($iconPath);
            $this->assertGreaterThan(0, filesize($iconPath));
            $dim = @getimagesize($iconPath);
            $this->assertIsArray($dim);
            $this->assertSame($expectedW, $dim[0]);
            $this->assertSame($expectedH, $dim[1]);
        }
        $this->assertFileExists(public_path('assets/icons/jawas-logo.svg'));
        $this->assertFileExists(public_path('favicon.svg'));
        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));

        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true);
        $this->assertIsArray($manifest);
        $this->assertSame('/app', $manifest['id'] ?? null);
        $this->assertSame('/app?source=pwa', $manifest['start_url'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('rtl', $manifest['dir'] ?? null);
        $this->assertSame('#065f46', $manifest['theme_color'] ?? null);
        $this->assertCount(3, $manifest['icons'] ?? []);
        $this->assertCount(2, $manifest['shortcuts'] ?? []);
        $this->assertSame('/app/pos?source=shortcut', $manifest['shortcuts'][0]['url'] ?? null);
        $this->assertSame('/app/custody?source=shortcut', $manifest['shortcuts'][1]['url'] ?? null);

        $offlineJs = (string) file_get_contents(public_path('js/jawas-offline.js'));
        $this->assertStringContainsString('syncBatch', $offlineJs);
        $this->assertStringContainsString('enqueuePrint', $offlineJs);
        $this->assertStringContainsString('hasOpenSettlementCycle', $offlineJs);
        $this->assertStringContainsString('NO_OPEN_SETTLEMENT_CYCLE', $offlineJs);
        $this->assertStringContainsString('getPendingCustomerEntries', $offlineJs);
        $this->assertStringContainsString('customer_client_uuid', $offlineJs);
        $this->assertStringContainsString('customer_updates', $offlineJs);

        $apiJs = (string) file_get_contents(public_path('js/jawas-api.js'));
        $this->assertStringContainsString('/sync', $apiJs);
        $this->assertStringContainsString('/invoices', $apiJs);
        $this->assertStringContainsString('/payments', $apiJs);
        $this->assertStringContainsString('/statement', $apiJs);
        $this->assertStringContainsString('updateCustomer', $apiJs);
        $this->assertStringContainsString('getCachedCustomerStatement', $apiJs);
        $this->assertStringContainsString('setCachedCustomerStatement', $apiJs);
        $this->assertStringContainsString('fetchCustomerStatement', $apiJs);
        $this->assertStringContainsString('jawas_statement_v1_', $apiJs);

        $overrideCss = (string) file_get_contents(public_path('assets/css/distributor-overrides.css'));
        $this->assertStringContainsString('@media print', $overrideCss);
        $this->assertStringContainsString('overscroll-behavior-y: contain', $overrideCss);
        $this->assertStringContainsString('.jawas-sheet-panel', $overrideCss);
        $this->assertStringContainsString('.jawas-skeleton', $overrideCss);
        $this->assertStringContainsString('.jawas-tap', $overrideCss);
        $this->assertStringContainsString('.jawas-fab-stack', $overrideCss);
        $this->assertStringContainsString('.jawas-badge-credit', $overrideCss);
        $this->assertStringContainsString('.jawas-modal-actions', $overrideCss);
        $this->assertStringContainsString('.jawas-modal-btn-primary', $overrideCss);
        $this->assertStringContainsString('.jawas-modal-btn-secondary', $overrideCss);
        $this->assertStringContainsString('.jawas-bidi-ltr', $overrideCss);
        $this->assertStringContainsString('#thermal-receipt-paper', $overrideCss);
        $this->assertStringContainsString('.tr-paper', $overrideCss);
        $this->assertStringContainsString('.jawas-ledger-card', $overrideCss);
        $this->assertStringContainsString('.jawas-ledger-invoice', $overrideCss);
        $this->assertStringContainsString('.dark .jawas-ledger-invoice', $overrideCss);
        $this->assertStringContainsString('.jawas-ledger-payment', $overrideCss);
        $this->assertStringContainsString('.dark .jawas-ledger-payment', $overrideCss);
        $this->assertStringContainsString('.jawas-ledger-opening', $overrideCss);
        $this->assertStringContainsString('border-right-width: 4px !important', $overrideCss);
        $this->assertStringContainsString('margin-bottom: 8px !important', $overrideCss);
        $this->assertStringContainsString('.jawas-ledger-list > .jawas-ledger-card:last-child', $overrideCss);
        $this->assertStringContainsString('border-right-color: #f43f5e !important', $overrideCss);
        $this->assertStringContainsString('border-right-color: #10b981 !important', $overrideCss);
        $this->assertStringNotContainsString('border-left-width: 4px', $overrideCss);
        $this->assertStringContainsString('.jawas-custody-toolbar', $overrideCss);
        $this->assertStringContainsString('.jawas-custody-row', $overrideCss);
        $this->assertStringContainsString('.jawas-custody-row-active', $overrideCss);
        $this->assertStringContainsString('html.dark .jawas-custody-row-active', $overrideCss);
        $this->assertStringContainsString('.dark .jawas-custody-row-active', $overrideCss);

        $layoutContents = (string) file_get_contents(resource_path('views/distributor/layouts/app.blade.php'));
        $this->assertStringContainsString('assets/css/distributor-overrides.css', $layoutContents);
        $this->assertStringContainsString('?v=35', $layoutContents);
        $this->assertStringContainsString("asset('js/jawas-distributor-app.js') }}?v=35", $layoutContents);
        $this->assertStringContainsString('apple-touch-icon.png', $layoutContents);

        $distributorAppJs = (string) file_get_contents(public_path('js/jawas-distributor-app.js'));
        $this->assertStringContainsString('filteredLines', $distributorAppJs);
        $this->assertStringContainsString('enteredCount', $distributorAppJs);
        $this->assertStringContainsString('sanitizeLineQty', $distributorAppJs);
        $this->assertStringContainsString('focusSmallUnitInput', $distributorAppJs);
        $this->assertStringContainsString('handleSmallUnitEnter', $distributorAppJs);
        $this->assertStringContainsString('this.$store.ui.hasOpenCycle', $distributorAppJs);
        $this->assertStringContainsString('!this.hasOpenCycle', $distributorAppJs);
        $this->assertStringContainsString('getCachedCustomerStatement', $distributorAppJs);
        $this->assertStringContainsString('fetchCustomerStatement', $distributorAppJs);
        $this->assertStringContainsString('getPendingCustomerEntries', $distributorAppJs);
        $this->assertStringContainsString('jawasHaptic', $distributorAppJs);
        $this->assertStringContainsString('beforeinstallprompt', $distributorAppJs);
        $this->assertStringContainsString('border-bottom: 1px dashed #4b5563', $distributorAppJs);
        $this->assertStringNotContainsString('border-style: dashed !important', $distributorAppJs);

        $statementView = (string) file_get_contents(resource_path('views/distributor/screens/statement.blade.php'));
        $this->assertStringNotContainsString('سجل الحركات (محمي)', $statementView);
        $this->assertStringNotContainsString('اضغط على أي حركة لعرض وطباعة الإيصال', $statementView);
        $this->assertStringContainsString('isEntryPrintable', $statementView);
        $this->assertStringContainsString('jawas-ledger-card', $statementView);
        $this->assertStringContainsString('jawas-ledger-list', $statementView);
        $this->assertStringContainsString('jawas-ledger-invoice', $statementView);
        $this->assertStringContainsString('jawas-ledger-payment', $statementView);
        $this->assertStringContainsString('jawas-ledger-opening', $statementView);
        $this->assertStringContainsString('border-r-4', $statementView);
        $this->assertStringNotContainsString('border-l-4', $statementView);

        $receiptModal = (string) file_get_contents(resource_path('views/distributor/partials/receipt-modal.blade.php'));
        $this->assertStringNotContainsString('📍', $receiptModal);
        $this->assertStringNotContainsString('📄', $receiptModal);
        $this->assertStringNotContainsString('✅', $receiptModal);
        $this->assertStringNotContainsString('🖨', $receiptModal);
        $this->assertStringContainsString('class="tr-paper"', $receiptModal);
        $this->assertStringContainsString('item.breakdown_text', $receiptModal);

        $paymentModal = (string) file_get_contents(resource_path('views/distributor/partials/payment-modal.blade.php'));
        $this->assertStringContainsString('jawas-modal-actions', $paymentModal);
        $this->assertStringContainsString('jawas-modal-btn-primary', $paymentModal);
        $this->assertStringContainsString('jawas-modal-btn-secondary', $paymentModal);
        $this->assertStringContainsString('jawas-sheet-panel', $paymentModal);
        $this->assertStringContainsString('inputmode="decimal"', $paymentModal);
        $this->assertStringContainsString('jawas-bidi-ltr', $paymentModal);
        $this->assertStringContainsString('dir="ltr"', $paymentModal);
        $this->assertStringContainsString('!$store.ui.hasOpenCycle', $paymentModal);

        $posScreen = (string) file_get_contents(resource_path('views/distributor/screens/pos.blade.php'));
        $this->assertStringContainsString('inputmode="search"', $posScreen);
        $this->assertStringContainsString('inputmode="numeric"', $posScreen);
        $this->assertStringContainsString('inputmode="decimal"', $posScreen);
        $this->assertStringContainsString('!$store.ui.hasOpenCycle', $posScreen);

        $custodyScreen = (string) file_get_contents(resource_path('views/distributor/screens/custody.blade.php'));
        $this->assertStringContainsString('!$store.ui.hasOpenCycle', $custodyScreen);
        $this->assertStringContainsString('x-ref="custodySearchInput"', $custodyScreen);
        $this->assertStringContainsString('inputmode="search"', $custodyScreen);
        $this->assertStringContainsString('enterkeyhint="search"', $custodyScreen);
        $this->assertStringContainsString('inputmode="numeric"', $custodyScreen);
        $this->assertStringContainsString('enterkeyhint="next"', $custodyScreen);
        $this->assertStringContainsString('enterkeyhint="done"', $custodyScreen);
        $this->assertStringContainsString('$event.target.select()', $custodyScreen);
        $this->assertStringContainsString('clearSearch()', $custodyScreen);
        $this->assertStringContainsString('toggleEnteredReview()', $custodyScreen);
        $this->assertStringContainsString('لم يتم إدخال كميات بعد', $custodyScreen);
        $this->assertStringContainsString('لا توجد أصناف مطابقة', $custodyScreen);
        $this->assertStringContainsString('displayedLines', $custodyScreen);
        $this->assertStringContainsString('عرض المزيد', $custodyScreen);
        $this->assertStringContainsString('custodyCurrencies', $custodyScreen);
        $this->assertStringContainsString('currencyLines', $custodyScreen);

        // Phase 3 Multi-Currency & Performance Contracts
        $this->assertStringContainsString('displayedProducts', $posScreen);
        $this->assertStringContainsString('عرض المزيد (+20)', $posScreen);
        $this->assertStringContainsString('missingAccountConflicts', $posScreen);
        $this->assertStringContainsString('ensureCustomerCanAddProduct', $distributorAppJs);
        $this->assertStringContainsString('payments_by_currency', $distributorAppJs);
        $this->assertStringContainsString('roundYerCashHalfDown', $distributorAppJs);
        $this->assertStringContainsString('customerCurrencyBadges', $distributorAppJs);
        $this->assertStringContainsString('split_receipts', $distributorAppJs);
        $this->assertStringContainsString('visibleAccountTabs', $statementView);
        $this->assertStringContainsString('shareReceiptWhatsApp', $receiptModal);

        // Route Guardrail: Add Store modal auto-select & 0-region hint
        $addStoreModal = (string) file_get_contents(resource_path('views/distributor/partials/add-store-modal.blade.php'));
        $this->assertStringContainsString('activeAddStoreRegions', $addStoreModal);
        $this->assertStringContainsString('لم يتم تعيين خط سير لحسابك بعد — تواصل مع الإدارة لتعيين منطقتك ثم اضغط تحديث.', $addStoreModal);
        $this->assertStringContainsString('syncNewStoreDefaultRegion', $distributorAppJs);
    }

    public function test_sales_return_receipt_modal_print_whatsapp_and_redesigned_return_sheet(): void
    {
        $this->get(route('distributor.inventory', ['tab' => 'returns']))
            ->assertOk()
            ->assertSee('openReturnReceipt', false)
            ->assertSee('معاينة / طباعة السند', false)
            ->assertSee('معاينة وطباعة سند مرتجع مبيعات', false)
            ->assertSee('سند مرتجع مبيعات ميداني', false)
            ->assertSee('thermal-return-receipt-paper', false)
            ->assertSee('jawas-return-receipt-root', false)
            ->assertSee('jawas-sales-return-root', false)
            ->assertSee('printActiveReturnReceipt', false)
            ->assertSee('shareReturnReceiptWhatsApp', false)
            ->assertSee('openReturnFromReceipt', false)
            ->assertSee('تأكيد وإصدار سند المرتجع', false)
            ->assertSee('إرجاع كامل الفاتورة', false)
            ->assertSee('إرجاع المتاح', false)
            ->assertSee('+ إضافة ملاحظة (اختياري)', false)
            ->assertDontSee('السعر المقفول', false)
            ->assertDontSee('(إلزامي)', false);

        $this->get(route('distributor.statement', 1))
            ->assertOk()
            ->assertSee('openReturnEntryReceipt', false)
            ->assertSee('سند مرتجع مبيعات', false)
            ->assertSee('ابحث برقم الفاتورة أو اسم المنتج...', false)
            ->assertSee('المتاحة فقط', false)
            ->assertSee('آخر 7 أيام', false)
            ->assertSee('آخر 30 يوماً', false)
            ->assertSee('تحميل المزيد من الفواتير', false)
            ->assertSee('formatInvoiceProductPreview', false)
            ->assertSee('loadMoreReturnableInvoices', false);

        $overrideCss = (string) file_get_contents(public_path('assets/css/distributor-overrides.css'));
        $this->assertStringContainsString('#jawas-return-receipt-root', $overrideCss);
        $this->assertStringContainsString('#thermal-return-receipt-paper', $overrideCss);
        $this->assertStringContainsString('#jawas-sales-return-root', $overrideCss);

        $sourceCss = (string) file_get_contents(resource_path('css/distributor.css'));
        $this->assertStringContainsString('#jawas-return-receipt-root', $sourceCss);
        $this->assertStringContainsString('#thermal-return-receipt-paper', $sourceCss);
    }

    public function test_shareable_customer_statement_modal_and_png_generator_asset(): void
    {
        $this->assertFileExists(public_path('js/jawas-statement-image.js'));

        $swContents = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('/js/jawas-statement-image.js', $swContents);

        $this->get(route('distributor.statement', 1))
            ->assertOk()
            ->assertSee('js/jawas-statement-image.js', false)
            ->assertSee('openStatementShareDocument', false)
            ->assertSee('سند كشف الحساب', false)
            ->assertSee('سند كشف حساب عميل', false)
            ->assertSee('jawas-statement-share-root', false)
            ->assertSee('thermal-statement-paper', false)
            ->assertSee('مشاركة (واتساب / بلوتوث)', false)
            ->assertSee('حفظ بالجوال', false)
            ->assertSee('واتساب (نص)', false)
            ->assertSee('طباعة / PDF', false)
            ->assertSee('شكراً لتعاملكم مع شركة جواس — كشف حساب للمراجعة والمطابقة', false);
    }

    public function test_custody_redirect_statement_auto_currency_and_return_sync_ux_contracts(): void
    {
        $distributorAppJs = (string) file_get_contents(public_path('js/jawas-distributor-app.js'));
        $statementView = (string) file_get_contents(resource_path('views/distributor/screens/statement.blade.php'));

        // Fix 1: custody commit redirects to /app with flash toast (online & offline)
        $this->assertStringContainsString("sessionStorage.setItem('jawas_flash_toast'", $distributorAppJs);
        $this->assertSame(2, substr_count($distributorAppJs, "window.location.href = '/app';"));

        // Fix 2: smart default currency selection + movement counts + cache invalidation
        $this->assertStringContainsString('pickSmartDefaultTab', $distributorAppJs);
        $this->assertStringContainsString('movementMetaByCurrency', $distributorAppJs);
        $this->assertStringContainsString('userSelectedAccountTab', $distributorAppJs);
        $this->assertStringContainsString('invalidateCustomerStatementCache', $distributorAppJs);
        $this->assertStringContainsString('jawas:invoice-saved', $distributorAppJs);
        $this->assertStringContainsString('tab.entries_count', $statementView);

        // Fix 3: live refresh on return modal open + double-tap guard + 422 refresh + insufficient cash UX guard
        $this->assertStringContainsString('refreshReturnModalFromServer', $distributorAppJs);
        $this->assertStringContainsString('if (m.submitting)', $distributorAppJs);
        $this->assertStringContainsString('availableReturnCashForCurrency', $distributorAppJs);
        $this->assertStringContainsString('canRefundReturnAsCash', $distributorAppJs);
        $this->assertStringContainsString('syncReturnSettlementWithCashAvailability', $distributorAppJs);

        $returnModalBlade = (string) file_get_contents(resource_path('views/distributor/partials/sales-return-modal.blade.php'));
        $this->assertStringContainsString('قيد في حساب البقالة', $returnModalBlade);
        $this->assertStringContainsString('يُخصم من الدين أو يُسجَّل رصيداً له', $returnModalBlade);
        $this->assertStringContainsString('المتاح بصندوقك:', $returnModalBlade);
        $this->assertStringContainsString('سيتم تسجيله تلقائياً كرصيد في حساب البقالة.', $returnModalBlade);
    }

    public function test_distributor_lie_fi_resilience_timeouts_cooldown_and_non_blocking_ux_contracts(): void
    {
        $swContents = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('jawas-distributor-pwa-v35', $swContents);
        $this->assertStringContainsString("'/js/jawas-distributor-app.js?v=35'", $swContents);
        $this->assertStringContainsString("'/assets/css/distributor-overrides.css?v=35'", $swContents);
        $this->assertStringContainsString('NAV_BACKGROUND_TIMEOUT_MS = 4000', $swContents);
        $this->assertStringContainsString('NAV_UNCACHED_TIMEOUT_MS = 3000', $swContents);
        $this->assertStringContainsString('fetchWithTimeout', $swContents);
        $this->assertStringContainsString('handleStaleWhileRevalidate', $swContents);
        $this->assertStringContainsString("cache.match('/app/statement/1')", $swContents);

        $layoutContents = (string) file_get_contents(resource_path('views/distributor/layouts/app.blade.php'));
        $this->assertStringNotContainsString('fonts.googleapis.com', $layoutContents);
        $this->assertStringNotContainsString('controllerchange', $layoutContents);

        $apiJs = (string) file_get_contents(public_path('js/jawas-api.js'));
        $this->assertStringContainsString('READ_TIMEOUT_MS = 5000', $apiJs);
        $this->assertStringContainsString('WRITE_TIMEOUT_MS = 15000', $apiJs);
        $this->assertStringContainsString('UPLOAD_TIMEOUT_MS = 25000', $apiJs);
        $this->assertStringContainsString('SLOW_COOLDOWN_MS = 25000', $apiJs);
        $this->assertStringContainsString('fetchWithTimeout', $apiJs);
        $this->assertStringContainsString('isSlowCooldown', $apiJs);
        $this->assertStringContainsString('getNetworkQuality', $apiJs);
        $this->assertStringContainsString('clearSlowCooldown', $apiJs);
        $this->assertStringContainsString('isTimeout = true', $apiJs);

        $offlineJs = (string) file_get_contents(public_path('js/jawas-offline.js'));
        $this->assertStringContainsString('SYNC_BACKOFF_STEPS_MS = [15000, 30000, 60000]', $offlineJs);
        $this->assertStringContainsString('scheduleSyncBackoff', $offlineJs);
        $this->assertStringContainsString('nextSyncAllowedAt', $offlineJs);

        $appJs = (string) file_get_contents(public_path('js/jawas-distributor-app.js'));
        $this->assertStringContainsString('retryNetworkNow', $appJs);
        $this->assertStringContainsString('timeoutMs: 4500', $appJs);
        $this->assertStringContainsString('customersAbortController', $appJs);
        $this->assertStringContainsString('statementAbortController', $appJs);
        $this->assertStringContainsString('returnableAbortController', $appJs);
        $this->assertStringContainsString('اتصال ضعيف — تم عرض آخر نسخة محفوظة', $appJs);
        $this->assertStringContainsString('تعذّر تحديث الكميات لضعف الاتصال — البيانات المحلية معروضة', $appJs);

        $homeHtml = (string) $this->get(route('distributor.home'))->assertOk()->getContent();
        $this->assertStringContainsString('اتصال ضعيف • عرض محفوظ', $homeHtml);
        $this->assertStringContainsString('جرّب التحديث', $homeHtml);
        $this->assertStringContainsString('is-slow', $homeHtml);

        $overrideCss = (string) file_get_contents(public_path('assets/css/distributor-overrides.css'));
        $this->assertStringContainsString('.jawas-status-pill.is-slow', $overrideCss);

        $stmtHtml = (string) $this->get(route('distributor.statement', 1))->assertOk()->getContent();
        $this->assertStringContainsString('statementSlowNote', $stmtHtml);
        $this->assertStringContainsString('returnModal.slowNote', $stmtHtml);
    }
}
