<?php

namespace Tests\Feature;

use Tests\TestCase;

class DistributorPwaTest extends TestCase
{
    public function test_login_screen_renders_cleanly_without_auth_redirect_guard(): void
    {
        $response = $this->get(route('distributor.login'));

        $response->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('js/jawas-api.js', false)
            ->assertSee('assets/css/distributor.css', false)
            ->assertSee('assets/js/alpine.min.js', false)
            ->assertDontSee('window.JawasApi.requireAuth()', false)
            ->assertSee('تسجيل دخول الموزع')
            ->assertSee('تسجيل الدخول وتحميل البيانات');
    }

    public function test_home_screen_renders_successfully_with_rtl_local_assets_and_stores(): void
    {
        $response = $this->get(route('distributor.home'));

        $response->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('manifest.json', false)
            ->assertSee('js/jawas-api.js', false)
            ->assertSee('window.JawasApi.requireAuth()', false)
            ->assertSee('assets/css/distributor.css', false)
            ->assertSee('assets/js/alpine.min.js', false)
            ->assertDontSee('@vite', false)
            ->assertSee('pb-36', false)
            ->assertSee('ريال يمني')
            ->assertSee('تحديث البيانات')
            ->assertSee('بقالة الأمل')
            ->assertSee('سوبر ماركت النور')
            ->assertSee('بقالة السعادة')
            ->assertSee('تموينات البركة')
            ->assertSee('بقالة الخير')
            ->assertSee('بقالة الريان')
            ->assertSee('شركة جواس • v1.0.0 PWA')
            ->assertSee('إضافة بقالة جديدة');
    }

    public function test_statement_screen_renders_for_default_and_specific_stores(): void
    {
        $response = $this->get(route('distributor.statement', 1));

        $response->assertOk()
            ->assertSee('بقالة الأمل')
            ->assertSee('967771234567')
            ->assertSee('15,000')
            ->assertSee('40,000')
            ->assertSee('25,000')
            ->assertSee('سجل الحركات (محمي)')
            ->assertSee('غير قابل للتعديل')
            ->assertSee('عليه — فاتورة #104 (آجل جزئي)')
            ->assertSee('له — دفعة نقدية (سند #52)')
            ->assertSee('له — تسجيل دفعة نقدية')
            ->assertSee('قيد التجهيز — سيتم ربط الفواتير والسندات في المرحلة القادمة')
            ->assertSee('aria-label="واتساب"', false);

        $this->get(route('distributor.statement'))->assertOk();
        $this->get(route('distributor.statement', 6))->assertOk()->assertSee('بقالة الريان');
    }

    public function test_pos_screen_renders_compact_checkout_categories_and_phase3_banner(): void
    {
        $response = $this->get(route('distributor.pos', ['store' => 2]));

        $response->assertOk()
            ->assertSee('فاتورة بيع جديدة')
            ->assertSee('+ جديد')
            ->assertSee('بسكويت')
            ->assertSee('شوكولاتة')
            ->assertSee('عصائر')
            ->assertSee('قيد التجهيز — سيتم ربط الفواتير والسندات في المرحلة القادمة')
            ->assertSee('حفظ وطباعة الفاتورة');
    }

    public function test_custody_screen_renders_mixed_units_camera_upload_reconciliation_and_history_tab(): void
    {
        $response = $this->get(route('distributor.custody'));

        $response->assertOk()
            ->assertSee('استلام بضاعة (عهدة جديدة)')
            ->assertSee('استلام عهدة جديدة')
            ->assertSee('سجل العهد المستلمة')
            ->assertSee('تصوير الفاتورة الورقية (إجباري)')
            ->assertSee('capture="environment"', false)
            ->assertSee('مطابق للفاتورة الورقية')
            ->assertSee('اعتماد وقفل العهدة');
    }

    public function test_inventory_screen_renders_both_stock_and_invoices_tabs_with_phase3_notice(): void
    {
        $this->get(route('distributor.inventory'))
            ->assertOk()
            ->assertSee('جرد السيارة والفواتير')
            ->assertSee('تحديث البيانات')
            ->assertSee('بسكويت أولكر')
            ->assertSee('8 كرتون و 9 باكت')
            ->assertSee('عصير راني حبيبات')
            ->assertSee('شوكولاتة جالكسي ميني')
            ->assertSee('ويفر تيفاني');

        $this->get(route('distributor.inventory', ['tab' => 'invoices']))
            ->assertOk()
            ->assertSee('قيد التجهيز — سيتم ربط الفواتير والسندات في المرحلة القادمة')
            ->assertSee('فاتورة #104 — بقالة الأمل')
            ->assertSee('فاتورة #103 — بقالة السعادة')
            ->assertSee('إعادة طباعة');
    }

    public function test_pwa_manifest_service_worker_api_client_and_local_assets_exist(): void
    {
        $this->assertFileExists(public_path('manifest.json'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('js/jawas-api.js'));
        $this->assertFileExists(public_path('assets/css/distributor.css'));
        $this->assertFileExists(public_path('assets/js/alpine.min.js'));
    }
}
