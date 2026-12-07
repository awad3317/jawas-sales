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
            ->assertSee('overflow-hidden', false)
            ->assertSee('p-5 sm:p-6', false)
            ->assertSee('pl-4 pr-16', false)
            ->assertSee('top-1/2 -translate-y-1/2', false)
            ->assertSee('تسجيل دخول الموزع')
            ->assertSee('تسجيل الدخول وتحميل البيانات');
    }

    public function test_home_screen_renders_local_phone_landmark_address_outbox_and_fab_spacing(): void
    {
        $response = $this->get(route('distributor.home'));

        $response->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('manifest.json', false)
            ->assertSee('js/jawas-api.js?v=', false)
            ->assertSee('js/jawas-offline.js?v=', false)
            ->assertSee('window.JawasApi.requireAuth()', false)
            ->assertSee('assets/css/distributor.css?v=', false)
            ->assertSee('assets/js/alpine.min.js', false)
            ->assertDontSee('@vite', false)
            ->assertSee('pb-28', false)
            ->assertSee('pb-36', false)
            ->assertSee('بانتظار المزامنة')
            ->assertSee('+967')
            ->assertSee('77XXXXXXX', false)
            ->assertSee('وصف المكان / المعلم القريب')
            ->assertSee('ريال يمني')
            ->assertSee('تحديث البيانات')
            ->assertSee('بقالة الأمل')
            ->assertSee('771234567')
            ->assertSee('شارع الستين، بجانب مسجد الشهداء')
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
            ->assertSee('771234567')
            ->assertSee('شارع الستين، بجانب مسجد الشهداء')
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

    public function test_pos_screen_renders_mixed_unit_accordion_quick_tabs_and_phase3_banner(): void
    {
        $response = $this->get(route('distributor.pos', ['store' => 2]));

        $response->assertOk()
            ->assertSee('فاتورة بيع جديدة')
            ->assertSee('+ جديد')
            ->assertSee('✓ في السيارة')
            ->assertSee('🛒 السلة')
            ->assertSee('★ الأكثر مبيعاً')
            ->assertSee('بسكويت')
            ->assertSee('شوكولاتة')
            ->assertSee('عصائر')
            ->assertSee('زيادة الكراتين', false)
            ->assertSee('زيادة الوحدة الصغرى', false)
            ->assertSee('مسح البحث', false)
            ->assertSee('قيد التجهيز — سيتم ربط الفواتير والسندات في المرحلة القادمة')
            ->assertSee('حفظ وطباعة الفاتورة');
    }

    public function test_custody_screen_renders_mixed_units_camera_upload_offline_badges_and_history_tab(): void
    {
        $response = $this->get(route('distributor.custody'));

        $response->assertOk()
            ->assertSee('استلام بضاعة (عهدة جديدة)')
            ->assertSee('استلام عهدة جديدة')
            ->assertSee('سجل العهد المستلمة')
            ->assertSee('بانتظار المزامنة')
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

    public function test_pwa_manifest_service_worker_offline_outbox_and_local_assets_exist(): void
    {
        $this->assertFileExists(public_path('manifest.json'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('js/jawas-api.js'));
        $this->assertFileExists(public_path('js/jawas-offline.js'));
        $this->assertFileExists(public_path('assets/css/distributor.css'));
        $this->assertFileExists(public_path('assets/js/alpine.min.js'));

        $swContents = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('/js/jawas-offline.js', $swContents);
        $this->assertStringContainsString('networkFirst', $swContents);
    }
}
