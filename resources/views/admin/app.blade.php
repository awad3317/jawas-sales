<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="جواس الإدارة">

    <title>جواس الإدارة — لوحة التحكم التنفيذية</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/admin-icons/icon.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/admin-icons/icon-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/admin-icons/icon-192.png') }}">
    <link rel="manifest" href="/admin/manifest.json?v=1">

    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('jawas_admin_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (err) {}
        })();
    </script>

    @php
        $adminCssPath = public_path('assets/css/admin.css');
        $adminOverridesPath = public_path('assets/css/admin-overrides.css');
        $adminApiJsPath = public_path('js/jawas-admin-api.js');
        $adminOfflineJsPath = public_path('js/jawas-admin-offline.js');
        $adminCssVersion = is_file($adminCssPath) ? filemtime($adminCssPath) : time();
        $adminOverridesVersion = is_file($adminOverridesPath) ? filemtime($adminOverridesPath) : 1;
        $adminApiVersion = is_file($adminApiJsPath) ? filemtime($adminApiJsPath) : time();
        $adminOfflineVersion = is_file($adminOfflineJsPath) ? filemtime($adminOfflineJsPath) : time();
    @endphp
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ $adminCssVersion }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-overrides.css') }}?v={{ $adminOverridesVersion }}">
    <script src="{{ asset('js/jawas-admin-api.js') }}?v={{ $adminApiVersion }}"></script>
    <script src="{{ asset('js/jawas-admin-offline.js') }}?v={{ $adminOfflineVersion }}"></script>
    <script defer src="{{ asset('assets/js/alpine.min.js') }}"></script>
</head>
<body class="bg-slate-100 dark:bg-slate-950 text-slate-900 dark:text-dark-on-surface antialiased selection:bg-emerald-600 selection:text-white">
<div x-data="adminApp()" class="min-h-screen flex flex-col">

    {{-- Toast Notification --}}
    <div
        x-cloak
        x-show="toast.visible"
        x-transition.opacity.duration.200ms
        class="fixed top-4 left-4 right-4 sm:left-6 sm:right-auto sm:w-96 z-50 rounded-xl px-4 py-3 text-xs font-extrabold shadow-xl border"
        :class="{
            'bg-emerald-600 text-white border-emerald-500': toast.type === 'success',
            'bg-amber-500 text-slate-950 border-amber-400': toast.type === 'warning',
            'bg-rose-600 text-white border-rose-500': toast.type === 'error'
        }"
        x-text="toast.message"
    ></div>

    {{-- Login Gate --}}
    @include('admin.partials.login')

    {{-- Authenticated Admin Shell --}}
    <div x-cloak x-show="authenticated" class="min-h-screen flex flex-col lg:flex-row">

        {{-- Desktop Fixed RTL Right Sidebar (lg+) --}}
        <aside class="hidden lg:flex lg:flex-col lg:w-72 lg:fixed lg:inset-y-0 lg:right-0 bg-[#0F172A] text-white border-l border-slate-800 z-30">
            <div class="px-5 py-5 border-b border-slate-800 flex items-center gap-3">
                <img
                    src="{{ asset('assets/admin-icons/icon-192.png') }}"
                    alt="جواس الإدارة"
                    class="w-11 h-11 rounded-xl border border-emerald-500/40 shrink-0"
                >
                <div class="min-w-0">
                    <div class="text-base font-extrabold leading-tight">جواس الإدارة</div>
                    <div class="text-[11px] text-slate-400 truncate mt-0.5" x-text="adminProfile ? adminProfile.name : 'مدير النظام'"></div>
                </div>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1.5 overflow-y-auto">
                <button
                    type="button"
                    @click="activeTab = 'dashboard'"
                    class="w-full px-3.5 py-2.5 rounded-xl text-xs font-extrabold flex items-center justify-between transition"
                    :class="activeTab === 'dashboard' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800/80'"
                >
                    <span>الرئيسية والمؤشرات</span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'regions'"
                    class="w-full px-3.5 py-2.5 rounded-xl text-xs font-extrabold flex items-center justify-between transition"
                    :class="activeTab === 'regions' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800/80'"
                >
                    <span>المناطق وخطوط السير</span>
                    <span class="px-2 py-0.5 rounded-md bg-white/10 text-[10px] tabular-nums" x-text="regions.length">0</span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'distributors'"
                    class="w-full px-3.5 py-2.5 rounded-xl text-xs font-extrabold flex items-center justify-between transition"
                    :class="activeTab === 'distributors' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800/80'"
                >
                    <span>الموزعون الميدانيون</span>
                    <span class="px-2 py-0.5 rounded-md bg-white/10 text-[10px] tabular-nums" x-text="distributors.length">0</span>
                </button>

                <div class="pt-4 mt-4 border-t border-slate-800/90 space-y-1">
                    <div class="px-3 text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">قريباً — الدفعة 2 / 3</div>
                    <div class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-500 flex items-center justify-between cursor-not-allowed">
                        <span>المنتجات والعُهد</span>
                        <span class="px-1.5 py-0.5 rounded bg-slate-800 text-[10px]">قريباً</span>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-500 flex items-center justify-between cursor-not-allowed">
                        <span>المديونيات والتسويات</span>
                        <span class="px-1.5 py-0.5 rounded bg-slate-800 text-[10px]">قريباً</span>
                    </div>
                </div>
            </nav>

            <div class="p-3.5 border-t border-slate-800 space-y-2">
                <button
                    type="button"
                    @click="openOutboxModal()"
                    class="w-full px-3.5 py-2.5 rounded-xl text-xs font-extrabold flex items-center justify-between border transition"
                    :class="outboxItems.length > 0
                        ? 'bg-amber-500/15 border-amber-500/50 text-amber-300'
                        : 'bg-slate-800/70 border-slate-700 text-slate-300'"
                >
                    <span>مزامنة الأوفلاين</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] tabular-nums" :class="outboxItems.length > 0 ? 'bg-amber-500 text-slate-950' : 'bg-slate-700 text-slate-200'" x-text="outboxItems.length">0</span>
                </button>

                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="toggleDarkMode()"
                        class="h-9 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-200"
                        x-text="darkMode ? 'الوضع الفاتح' : 'الوضع الداكن'"
                    ></button>
                    <button
                        type="button"
                        @click="submitLogout()"
                        class="h-9 rounded-xl bg-rose-600/20 hover:bg-rose-600/35 text-rose-300 text-xs font-extrabold border border-rose-500/30"
                    >خروج</button>
                </div>

                <button
                    type="button"
                    x-cloak
                    x-show="canInstallPwa"
                    @click="promptInstallPwa()"
                    class="w-full h-9 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/30 border border-emerald-500/40 text-emerald-300 text-xs font-extrabold"
                >تثبيت جواس الإدارة كتطبيق</button>
            </div>
        </aside>

        {{-- Main Responsive Workspace --}}
        <div class="flex-1 lg:pr-72 flex flex-col min-h-screen">
            {{-- Mobile / Tablet Top Sticky Header --}}
            <header class="lg:hidden admin-safe-header sticky top-0 z-20 bg-[#0F172A] text-white px-4 pb-3 shadow-md flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <img
                        src="{{ asset('assets/admin-icons/icon-192.png') }}"
                        alt="جواس الإدارة"
                        class="w-9 h-9 rounded-xl border border-emerald-500/40 shrink-0"
                    >
                    <div class="min-w-0">
                        <div class="text-sm font-extrabold truncate">جواس الإدارة</div>
                        <div class="text-[10px] text-slate-300 truncate" x-text="isOnline ? 'متصل • مزامنة حية' : 'أوفلاين • IndexedDB'"></div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    <button
                        type="button"
                        x-cloak
                        x-show="canInstallPwa"
                        @click="promptInstallPwa()"
                        class="px-2.5 h-8 rounded-lg bg-emerald-600 text-white text-[11px] font-extrabold"
                    >تثبيت</button>

                    <button
                        type="button"
                        @click="openOutboxModal()"
                        class="px-2.5 h-8 rounded-lg text-[11px] font-extrabold tabular-nums border"
                        :class="outboxItems.length > 0
                            ? 'bg-amber-500 text-slate-950 border-amber-400'
                            : 'bg-slate-800 text-slate-200 border-slate-700'"
                    >
                        <span x-text="outboxItems.length > 0 ? ('معلق: ' + outboxItems.length) : 'متزامن'"></span>
                    </button>

                    <button
                        type="button"
                        @click="toggleDarkMode()"
                        class="w-8 h-8 rounded-lg bg-slate-800 border border-slate-700 text-slate-200 flex items-center justify-center text-xs font-extrabold"
                        aria-label="تبديل المظهر"
                    >
                        <span x-text="darkMode ? '☀' : '☾'"></span>
                    </button>

                    <button
                        type="button"
                        @click="submitLogout()"
                        class="px-2 h-8 rounded-lg bg-rose-600/25 border border-rose-500/40 text-rose-200 text-[11px] font-extrabold"
                    >خروج</button>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 pb-24 lg:pb-8 max-w-6xl w-full mx-auto">
                @include('admin.partials.dashboard')
                @include('admin.partials.regions')
                @include('admin.partials.distributors')
            </main>

            {{-- Mobile Bottom Navigation Bar (<lg) --}}
            <nav class="lg:hidden admin-safe-bottom-nav fixed bottom-0 inset-x-0 z-30 bg-white dark:bg-dark-surface-container border-t border-slate-200 dark:border-dark-outline grid grid-cols-4 shadow-2xl">
                <button
                    type="button"
                    @click="activeTab = 'dashboard'"
                    class="py-2 flex flex-col items-center justify-center gap-0.5 text-[11px] font-extrabold transition"
                    :class="activeTab === 'dashboard' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'"
                >
                    <span>الرئيسية</span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'regions'"
                    class="py-2 flex flex-col items-center justify-center gap-0.5 text-[11px] font-extrabold transition"
                    :class="activeTab === 'regions' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'"
                >
                    <span>المناطق</span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'distributors'"
                    class="py-2 flex flex-col items-center justify-center gap-0.5 text-[11px] font-extrabold transition"
                    :class="activeTab === 'distributors' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'"
                >
                    <span>الموزعون</span>
                </button>
                <button
                    type="button"
                    @click="openOutboxModal()"
                    class="py-2 flex flex-col items-center justify-center gap-0.5 text-[11px] font-extrabold transition"
                    :class="outboxItems.length > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400'"
                >
                    <span>المزامنة (<span class="tabular-nums" x-text="outboxItems.length">0</span>)</span>
                </button>
            </nav>
        </div>
    </div>

    {{-- Modal: Create / Edit Region --}}
    <div x-cloak x-show="regionModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
        <div @click="regionModalOpen = false" class="fixed inset-0 bg-black/55 admin-modal-backdrop"></div>
        <div class="relative z-10 w-full sm:max-w-md bg-white dark:bg-dark-surface-container rounded-t-2xl sm:rounded-2xl border border-slate-200 dark:border-dark-outline shadow-2xl p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white" x-text="regionForm.id ? 'تعديل بيانات المنطقة' : 'إضافة منطقة جديدة'"></h3>
                <button type="button" @click="regionModalOpen = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-dark-surface-high text-slate-500 font-extrabold">×</button>
            </div>

            <div x-show="regionFormError !== ''" class="rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 px-3 py-2 text-xs font-extrabold text-rose-700 dark:text-rose-300" x-text="regionFormError"></div>

            <form @submit.prevent="submitSaveRegion()" class="space-y-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-200">اسم المنطقة</label>
                    <input
                        type="text"
                        x-model="regionForm.name"
                        required
                        placeholder="مثال: المكلا، فوه، غيل باوزير"
                        class="w-full h-11 rounded-xl border border-slate-300 dark:border-dark-outline bg-slate-50 dark:bg-slate-900 px-3.5 text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:border-emerald-600"
                    >
                </div>

                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" x-model="regionForm.is_active" class="w-4 h-4 rounded text-emerald-600">
                    <span class="text-xs font-extrabold text-slate-700 dark:text-slate-200">المنطقة مفعّلة ونشطة في التطبيق</span>
                </label>

                <div class="flex items-center gap-2 pt-1">
                    <button
                        type="submit"
                        :disabled="regionSubmitting"
                        class="admin-tap flex-1 h-11 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold disabled:opacity-60"
                        x-text="regionSubmitting ? 'جاري الحفظ...' : (regionForm.id ? 'حفظ التعديلات' : 'إضافة المنطقة')"
                    ></button>
                    <button
                        type="button"
                        @click="regionModalOpen = false"
                        class="h-11 px-4 rounded-xl bg-slate-100 dark:bg-dark-surface-high text-slate-700 dark:text-slate-200 text-xs font-extrabold"
                    >إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Create / Edit Distributor & Assign Regions (distributor_region) --}}
    <div x-cloak x-show="distributorModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
        <div @click="distributorModalOpen = false" class="fixed inset-0 bg-black/55 admin-modal-backdrop"></div>
        <div class="relative z-10 w-full sm:max-w-lg max-h-[88vh] flex flex-col bg-white dark:bg-dark-surface-container rounded-t-2xl sm:rounded-2xl border border-slate-200 dark:border-dark-outline shadow-2xl p-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-dark-outline shrink-0">
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white" x-text="distributorForm.id ? 'تعديل الموزع وتعيين خط السير' : 'إضافة موزع ميداني جديد'"></h3>
                <button type="button" @click="distributorModalOpen = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-dark-surface-high text-slate-500 font-extrabold">×</button>
            </div>

            <div x-show="distributorFormError !== ''" class="mt-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 px-3 py-2 text-xs font-extrabold text-rose-700 dark:text-rose-300 shrink-0" x-text="distributorFormError"></div>

            <form @submit.prevent="submitSaveDistributor()" class="flex-1 overflow-y-auto py-3 space-y-3.5">
                <div class="space-y-1">
                    <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-200">اسم الموزع الكامل</label>
                    <input
                        type="text"
                        x-model="distributorForm.name"
                        required
                        placeholder="مثال: سالمين باعشن"
                        class="w-full h-10 rounded-xl border border-slate-300 dark:border-dark-outline bg-slate-50 dark:bg-slate-900 px-3 text-sm font-bold"
                    >
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-200">رقم الهاتف (9 أرقام يمنية)</label>
                        <input
                            type="tel"
                            inputmode="numeric"
                            maxlength="9"
                            dir="ltr"
                            x-model="distributorForm.phone_local"
                            @input="distributorForm.phone_local = window.JawasAdminApi.sanitizeLocalPhoneInput(distributorForm.phone_local)"
                            required
                            placeholder="77XXXXXXX"
                            class="w-full h-10 rounded-xl border border-slate-300 dark:border-dark-outline bg-slate-50 dark:bg-slate-900 px-3 text-sm font-bold tabular-nums text-left"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-200" x-text="distributorForm.id ? 'كلمة مرور جديدة (اختياري)' : 'كلمة المرور'"></label>
                        <input
                            type="password"
                            dir="ltr"
                            x-model="distributorForm.password"
                            :required="!distributorForm.id"
                            placeholder="••••••"
                            class="w-full h-10 rounded-xl border border-slate-300 dark:border-dark-outline bg-slate-50 dark:bg-slate-900 px-3 text-sm font-bold"
                        >
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-200">البريد الإلكتروني (اختياري)</label>
                    <input
                        type="email"
                        dir="ltr"
                        x-model="distributorForm.email"
                        placeholder="distributor@jawas-sales.local"
                        class="w-full h-10 rounded-xl border border-slate-300 dark:border-dark-outline bg-slate-50 dark:bg-slate-900 px-3 text-sm font-bold text-left"
                    >
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-200">
                        مناطق خط السير المعيّنة (distributor_region)
                    </label>
                    <div class="grid grid-cols-2 gap-2 max-h-40 overflow-y-auto p-2 rounded-xl border border-slate-200 dark:border-dark-outline bg-slate-50 dark:bg-dark-surface">
                        <template x-for="reg in regions" :key="reg.id">
                            <label class="flex items-center gap-2 p-2 rounded-lg bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline cursor-pointer text-xs font-bold">
                                <input
                                    type="checkbox"
                                    :checked="isRegionSelectedForDistributor(reg.id)"
                                    @change="toggleDistributorRegionSelection(reg.id)"
                                    class="w-4 h-4 rounded text-emerald-600"
                                >
                                <span class="truncate" x-text="reg.name"></span>
                            </label>
                        </template>
                    </div>
                </div>

                <label class="flex items-center gap-2.5 cursor-pointer select-none pt-1">
                    <input type="checkbox" x-model="distributorForm.is_active" class="w-4 h-4 rounded text-emerald-600">
                    <span class="text-xs font-extrabold text-slate-700 dark:text-slate-200">الحساب نشط ويسمح له بالمزامنة</span>
                </label>

                <div class="flex items-center gap-2 pt-3 border-t border-slate-100 dark:border-dark-outline">
                    <button
                        type="submit"
                        :disabled="distributorSubmitting"
                        class="admin-tap flex-1 h-11 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold disabled:opacity-60"
                        x-text="distributorSubmitting ? 'جاري الحفظ...' : (distributorForm.id ? 'حفظ التعديلات وخط السير' : 'إنشاء حساب الموزع')"
                    ></button>
                    <button
                        type="button"
                        @click="distributorModalOpen = false"
                        class="h-11 px-4 rounded-xl bg-slate-100 dark:bg-dark-surface-high text-slate-700 dark:text-slate-200 text-xs font-extrabold"
                    >إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Confirm Device Lock Reset --}}
    <div x-cloak x-show="resetDeviceModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="resetDeviceModalOpen = false" class="fixed inset-0 bg-black/55 admin-modal-backdrop"></div>
        <div class="relative z-10 w-full max-w-sm bg-white dark:bg-dark-surface-container rounded-2xl border border-slate-200 dark:border-dark-outline shadow-2xl p-5 space-y-4">
            <h3 class="text-base font-extrabold text-slate-900 dark:text-white">تأكيد تصفير قفل الجهاز</h3>
            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                هل تريد تصفير قفل الجهاز للموزع
                <strong class="text-slate-900 dark:text-white" x-text="resetTargetDistributor ? resetTargetDistributor.name : ''"></strong>؟
                سيؤدي هذا إلى إلغاء جميع جلسات الدخول السابقة ليتمكن من تسجيل الدخول بهاتفه الجديد فوراً.
            </p>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="confirmResetDevice()"
                    :disabled="resetSubmitting"
                    class="admin-tap flex-1 h-10 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-extrabold"
                >تأكيد التصفير</button>
                <button
                    type="button"
                    @click="resetDeviceModalOpen = false"
                    class="h-10 px-4 rounded-xl bg-slate-100 dark:bg-dark-surface-high text-slate-700 dark:text-slate-200 text-xs font-extrabold"
                >إلغاء</button>
            </div>
        </div>
    </div>

    {{-- Modal: Offline Outbox Drawer --}}
    <div x-cloak x-show="outboxModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
        <div @click="outboxModalOpen = false" class="fixed inset-0 bg-black/55 admin-modal-backdrop"></div>
        <div class="relative z-10 w-full sm:max-w-lg max-h-[82vh] flex flex-col bg-white dark:bg-dark-surface-container rounded-t-2xl sm:rounded-2xl border border-slate-200 dark:border-dark-outline shadow-2xl p-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-dark-outline">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">صندوق مزامنة الإدارة (الأوفلاين)</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">عمليات الإدارة المحفوظة محلياً في IndexedDB بانتظار الاتصال</p>
                </div>
                <button type="button" @click="outboxModalOpen = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-dark-surface-high text-slate-500 font-extrabold">×</button>
            </div>

            <div class="flex-1 overflow-y-auto py-3 space-y-2">
                <div x-show="outboxItems.length === 0" class="py-8 text-center text-xs font-bold text-slate-400">
                    ✓ لا توجد عمليات معلقة — كل التغييرات متزامنة مع السيرفر.
                </div>

                <template x-for="item in outboxItems" :key="item.client_uuid">
                    <div class="rounded-xl border border-slate-200 dark:border-dark-outline bg-slate-50 dark:bg-dark-surface p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-slate-900 dark:text-white" x-text="item.summary_label"></span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                                :class="item.status === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800'"
                                x-text="item.status === 'failed' ? 'فشل' : 'بانتظار المزامنة'"
                            ></span>
                        </div>
                        <div x-show="item.error_message" class="text-[11px] font-bold text-rose-600" x-text="item.error_message"></div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                x-show="item.status === 'failed'"
                                @click="retryOutboxItem(item.client_uuid)"
                                class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-extrabold"
                            >إعادة المحاولة</button>
                            <button
                                type="button"
                                @click="removeOutboxItem(item.client_uuid)"
                                class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 text-[11px] font-extrabold"
                            >حذف</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-dark-outline flex items-center gap-2">
                <button
                    type="button"
                    @click="syncNow(true)"
                    :disabled="syncing || !isOnline || outboxItems.length === 0"
                    class="admin-tap flex-1 h-10 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold disabled:opacity-50"
                >
                    <span x-show="!syncing">مزامنة الكل الآن</span>
                    <span x-cloak x-show="syncing">جاري المزامنة...</span>
                </button>
                <button
                    type="button"
                    @click="outboxModalOpen = false"
                    class="h-10 px-4 rounded-xl bg-slate-100 dark:bg-dark-surface-high text-slate-700 dark:text-slate-200 text-xs font-extrabold"
                >إغلاق</button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/admin/sw.js', { scope: '/admin/' }).catch(function () {});
            });
        }
    })();

    document.addEventListener('alpine:init', function () {
        Alpine.data('adminApp', function () {
            return {
                authenticated: Boolean(window.JawasAdminApi && window.JawasAdminApi.getToken()),
                adminProfile: window.JawasAdminApi ? window.JawasAdminApi.getStoredProfile() : null,
                isOnline: typeof navigator !== 'undefined' ? navigator.onLine !== false : true,
                darkMode: document.documentElement.classList.contains('dark'),
                activeTab: 'dashboard',
                canInstallPwa: false,
                deferredInstallPrompt: null,

                loginForm: { identifier: '', password: '' },
                loginSubmitting: false,
                loginError: '',

                hasSnapshot: false,
                loadingBootstrap: false,
                syncedAt: '',
                kpis: {},
                regions: [],
                distributors: [],
                recentActivity: [],

                outboxItems: [],
                syncing: false,
                outboxModalOpen: false,

                regionSearch: '',
                regionFilter: 'all',
                regionModalOpen: false,
                regionSubmitting: false,
                regionFormError: '',
                regionForm: { id: null, name: '', is_active: true },

                distributorSearch: '',
                distributorFilter: 'all',
                distributorModalOpen: false,
                distributorSubmitting: false,
                distributorFormError: '',
                distributorForm: { id: null, name: '', phone_local: '', password: '', email: '', is_active: true, region_ids: [] },

                resetDeviceModalOpen: false,
                resetTargetDistributor: null,
                resetSubmitting: false,

                toast: { visible: false, message: '', type: 'success', timer: null },

                init: function () {
                    var self = this;

                    window.addEventListener('online', function () {
                        self.isOnline = true;
                        self.syncNow(false);
                    });
                    window.addEventListener('offline', function () {
                        self.isOnline = false;
                    });

                    window.addEventListener('beforeinstallprompt', function (e) {
                        e.preventDefault();
                        self.deferredInstallPrompt = e;
                        self.canInstallPwa = true;
                    });
                    window.addEventListener('appinstalled', function () {
                        self.canInstallPwa = false;
                        self.deferredInstallPrompt = null;
                    });

                    window.addEventListener('jawas-admin:outbox-changed', function () {
                        self.loadOutbox();
                    });
                    window.addEventListener('jawas-admin:snapshot-updated', function (e) {
                        if (e.detail) {
                            self.applySnapshot(e.detail);
                        }
                    });
                    window.addEventListener('jawas-admin:auth-expired', function () {
                        self.authenticated = false;
                        self.notify('انتهت الجلسة أو تم إيقاف الصلاحية، يرجى تسجيل الدخول.', 'warning');
                    });

                    this.loadOutbox();
                    if (this.authenticated) {
                        window.JawasAdminOffline.getSnapshot().then(function (snap) {
                            if (snap) {
                                self.applySnapshot(snap);
                            }
                            if (self.isOnline) {
                                window.JawasAdminOffline.flushOutbox(false).then(function () {
                                    self.refreshBootstrap(false);
                                });
                            }
                        });
                    }
                },

                notify: function (message, type) {
                    var self = this;
                    if (this.toast.timer) {
                        clearTimeout(this.toast.timer);
                    }
                    this.toast.message = message;
                    this.toast.type = type || 'success';
                    this.toast.visible = true;
                    this.toast.timer = setTimeout(function () {
                        self.toast.visible = false;
                    }, 3400);
                },

                toggleDarkMode: function () {
                    this.darkMode = !this.darkMode;
                    document.documentElement.classList.toggle('dark', this.darkMode);
                    try {
                        localStorage.setItem('jawas_admin_theme', this.darkMode ? 'dark' : 'light');
                    } catch (err) {}
                },

                promptInstallPwa: function () {
                    if (!this.deferredInstallPrompt) {
                        return;
                    }
                    var self = this;
                    this.deferredInstallPrompt.prompt();
                    this.deferredInstallPrompt.userChoice.finally(function () {
                        self.canInstallPwa = false;
                        self.deferredInstallPrompt = null;
                    });
                },

                loadOutbox: function () {
                    var self = this;
                    return window.JawasAdminOffline.getOutbox().then(function (items) {
                        self.outboxItems = items || [];
                    });
                },

                applySnapshot: function (snap) {
                    if (!snap) {
                        return;
                    }
                    this.hasSnapshot = true;
                    if (snap.admin) {
                        this.adminProfile = snap.admin;
                    }
                    this.syncedAt = snap.synced_at || '';
                    this.kpis = snap.kpis || {};
                    this.regions = Array.isArray(snap.regions) ? snap.regions : [];
                    this.distributors = Array.isArray(snap.distributors) ? snap.distributors : [];
                    this.recentActivity = Array.isArray(snap.recent_activity) ? snap.recent_activity : [];
                },

                persistLocalSnapshot: function () {
                    var snap = {
                        admin: this.adminProfile,
                        synced_at: this.syncedAt,
                        kpis: this.kpis,
                        regions: this.regions,
                        distributors: this.distributors,
                        recent_activity: this.recentActivity
                    };
                    return window.JawasAdminOffline.saveSnapshot(snap);
                },

                refreshBootstrap: function (showToast) {
                    var self = this;
                    if (!this.authenticated) {
                        return Promise.resolve();
                    }
                    this.loadingBootstrap = true;
                    return window.JawasAdminApi.fetchBootstrap().then(function (res) {
                        self.loadingBootstrap = false;
                        if (res.ok && res.data) {
                            self.applySnapshot(res.data);
                            window.JawasAdminOffline.saveSnapshot(res.data);
                            if (showToast) {
                                self.notify('تم تحديث بيانات الإدارة بنجاح ✓', 'success');
                            }
                        } else if (showToast && !res.isNetworkError) {
                            self.notify(res.message || 'تعذر تحديث البيانات.', 'error');
                        }
                    });
                },

                submitLogin: function () {
                    var self = this;
                    this.loginError = '';
                    this.loginSubmitting = true;

                    window.JawasAdminApi.login(this.loginForm.identifier, this.loginForm.password).then(function (res) {
                        self.loginSubmitting = false;
                        if (!res.ok) {
                            self.loginError = res.message || 'بيانات الدخول غير صحيحة.';
                            return;
                        }
                        self.authenticated = true;
                        self.adminProfile = res.data ? res.data.admin : null;
                        self.loginForm.password = '';
                        self.refreshBootstrap(false);
                    });
                },

                submitLogout: function () {
                    var self = this;
                    window.JawasAdminApi.logout().finally(function () {
                        self.authenticated = false;
                        self.adminProfile = null;
                        self.notify('تم تسجيل الخروج بأمان.', 'success');
                    });
                },

                get formattedSyncTime() {
                    return this.syncedAt ? this.formatDateTime(this.syncedAt) : 'لم يُحدّث بعد';
                },

                get filteredRegions() {
                    var q = window.JawasAdminApi.normalizeArabicText(this.regionSearch || '');
                    var filter = this.regionFilter;
                    return (this.regions || []).filter(function (r) {
                        if (filter === 'active' && !r.is_active) {
                            return false;
                        }
                        if (q !== '' && window.JawasAdminApi.normalizeArabicText(r.name || '').indexOf(q) === -1) {
                            return false;
                        }
                        return true;
                    });
                },

                get filteredDistributors() {
                    var q = window.JawasAdminApi.normalizeArabicText(this.distributorSearch || '');
                    var filter = this.distributorFilter;
                    return (this.distributors || []).filter(function (d) {
                        if (filter === 'active' && !d.is_active) {
                            return false;
                        }
                        if (q !== '') {
                            var regionText = (d.assigned_regions || []).map(function (r) { return r.name; }).join(' ');
                            var hay = window.JawasAdminApi.normalizeArabicText((d.name || '') + ' ' + (d.phone || '') + ' ' + (d.phone_local || '') + ' ' + regionText);
                            if (hay.indexOf(q) === -1) {
                                return false;
                            }
                        }
                        return true;
                    });
                },

                openOutboxModal: function () {
                    this.loadOutbox();
                    this.outboxModalOpen = true;
                },

                syncNow: function (showFeedback) {
                    var self = this;
                    if (!this.isOnline) {
                        if (showFeedback) {
                            this.notify('لا يوجد اتصال بالإنترنت حالياً.', 'warning');
                        }
                        return Promise.resolve();
                    }
                    this.syncing = true;
                    return window.JawasAdminOffline.flushOutbox(true).then(function (res) {
                        self.syncing = false;
                        self.loadOutbox();
                        if (res && res.ok && (res.synced > 0 || res.duplicate > 0)) {
                            if (showFeedback) {
                                self.notify('تمت مزامنة ' + res.synced + ' عملية بنجاح.', 'success');
                            }
                        } else if (res && res.failed > 0 && showFeedback) {
                            self.notify('تعذر مزامنة بعض العمليات، يرجى المراجعة في الصندوق.', 'warning');
                        }
                    });
                },

                retryOutboxItem: function (uuid) {
                    var self = this;
                    window.JawasAdminOffline.retryFailedItem(uuid).then(function () {
                        self.loadOutbox();
                    });
                },

                removeOutboxItem: function (uuid) {
                    window.JawasAdminOffline.removeOperation(uuid);
                },

                /* ---------------- Regions CRUD (Online + Offline) ---------------- */
                openCreateRegionModal: function () {
                    this.regionFormError = '';
                    this.regionForm = { id: null, name: '', is_active: true };
                    this.regionModalOpen = true;
                },

                openEditRegionModal: function (region) {
                    this.regionFormError = '';
                    this.regionForm = { id: region.id, name: region.name, is_active: Boolean(region.is_active) };
                    this.regionModalOpen = true;
                },

                submitSaveRegion: function () {
                    var self = this;
                    var cleanName = String(this.regionForm.name || '').trim();
                    if (cleanName.length < 2) {
                        this.regionFormError = 'اسم المنطقة يجب ألا يقل عن حرفين.';
                        return;
                    }

                    var queueRegionOffline = function () {
                        var isEdit = Boolean(self.regionForm.id);
                        var clientUuid = window.JawasAdminApi.generateUuid();
                        if (!isEdit) {
                            var offlineId = 'offline_' + clientUuid;
                            self.regions.unshift({
                                id: offlineId,
                                client_uuid: clientUuid,
                                name: cleanName,
                                is_active: Boolean(self.regionForm.is_active),
                                customers_count: 0,
                                distributors_count: 0,
                                pending_sync: true
                            });
                            window.JawasAdminOffline.enqueueOperation(
                                'region.create',
                                { name: cleanName, is_active: Boolean(self.regionForm.is_active) },
                                'إضافة منطقة: ' + cleanName,
                                clientUuid
                            );
                        } else {
                            var target = self.regions.find(function (r) { return String(r.id) === String(self.regionForm.id); });
                            if (target) {
                                target.name = cleanName;
                                target.is_active = Boolean(self.regionForm.is_active);
                                target.pending_sync = true;
                            }
                            var payload = { name: cleanName, is_active: Boolean(self.regionForm.is_active) };
                            if (String(self.regionForm.id).indexOf('offline_') === 0) {
                                payload.region_client_uuid = String(self.regionForm.id).slice('offline_'.length);
                            } else {
                                payload.region_id = Number(self.regionForm.id);
                            }
                            window.JawasAdminOffline.enqueueOperation('region.update', payload, 'تعديل منطقة: ' + cleanName, clientUuid);
                        }
                        self.persistLocalSnapshot();
                        self.regionSubmitting = false;
                        self.regionModalOpen = false;
                        self.notify('تم حفظ المنطقة أوفلاين وستُزامن عند عودة الاتصال.', 'warning');
                    };

                    this.regionFormError = '';
                    this.regionSubmitting = true;

                    if (!this.isOnline) {
                        queueRegionOffline();
                        return;
                    }

                    var promise = this.regionForm.id
                        ? window.JawasAdminApi.updateRegion(this.regionForm.id, {
                            name: cleanName,
                            is_active: Boolean(this.regionForm.is_active),
                            device_created_at: window.JawasAdminApi.nowAdenIso()
                        })
                        : window.JawasAdminApi.createRegion({
                            client_uuid: window.JawasAdminApi.generateUuid(),
                            name: cleanName,
                            is_active: Boolean(this.regionForm.is_active),
                            device_created_at: window.JawasAdminApi.nowAdenIso()
                        });

                    promise.then(function (res) {
                        if (!res.ok && res.isNetworkError) {
                            queueRegionOffline();
                            return;
                        }
                        self.regionSubmitting = false;
                        if (!res.ok) {
                            self.regionFormError = res.message;
                            return;
                        }
                        self.regionModalOpen = false;
                        self.notify(self.regionForm.id ? 'تم تحديث المنطقة بنجاح ✓' : 'تمت إضافة المنطقة بنجاح ✓', 'success');
                        self.refreshBootstrap(false);
                    });
                },

                submitToggleRegion: function (region) {
                    var self = this;
                    var queueToggleOffline = function () {
                        region.is_active = !region.is_active;
                        region.pending_sync = true;
                        var payload = {};
                        if (String(region.id).indexOf('offline_') === 0) {
                            payload.region_client_uuid = String(region.id).slice('offline_'.length);
                        } else {
                            payload.region_id = Number(region.id);
                        }
                        window.JawasAdminOffline.enqueueOperation('region.toggle', payload, 'تغيير حالة منطقة: ' + region.name);
                        self.persistLocalSnapshot();
                        self.notify('تم حفظ تغيير حالة المنطقة أوفلاين.', 'warning');
                    };

                    if (!this.isOnline || String(region.id).indexOf('offline_') === 0) {
                        queueToggleOffline();
                        return;
                    }

                    window.JawasAdminApi.toggleRegion(region.id).then(function (res) {
                        if (!res.ok && res.isNetworkError) {
                            queueToggleOffline();
                            return;
                        }
                        if (!res.ok) {
                            self.notify(res.message, 'error');
                            return;
                        }
                        self.notify(res.data && res.data.is_active ? 'تم تفعيل المنطقة ✓' : 'تم تعطيل المنطقة ✓', 'success');
                        self.refreshBootstrap(false);
                    });
                },

                /* ---------------- Distributors CRUD & Route Assignment (Online + Offline) ---------------- */
                openCreateDistributorModal: function () {
                    this.distributorFormError = '';
                    this.distributorForm = {
                        id: null,
                        name: '',
                        phone_local: '',
                        password: '',
                        email: '',
                        is_active: true,
                        region_ids: []
                    };
                    this.distributorModalOpen = true;
                },

                openEditDistributorModal: function (dist) {
                    this.distributorFormError = '';
                    this.distributorForm = {
                        id: dist.id,
                        name: dist.name,
                        phone_local: dist.phone_local || window.JawasAdminApi.formatLocalPhone(dist.phone),
                        password: '',
                        email: dist.email || '',
                        is_active: Boolean(dist.is_active),
                        region_ids: Array.isArray(dist.assigned_region_ids) ? dist.assigned_region_ids.slice() : []
                    };
                    this.distributorModalOpen = true;
                },

                isRegionSelectedForDistributor: function (regionId) {
                    return this.distributorForm.region_ids.some(function (id) {
                        return String(id) === String(regionId);
                    });
                },

                toggleDistributorRegionSelection: function (regionId) {
                    var targetStr = String(regionId);
                    var exists = this.distributorForm.region_ids.some(function (id) {
                        return String(id) === targetStr;
                    });
                    if (exists) {
                        this.distributorForm.region_ids = this.distributorForm.region_ids.filter(function (id) {
                            return String(id) !== targetStr;
                        });
                    } else {
                        this.distributorForm.region_ids.push(regionId);
                    }
                },

                submitSaveDistributor: function () {
                    var self = this;
                    var cleanName = String(this.distributorForm.name || '').trim();
                    var localPhone = window.JawasAdminApi.sanitizeLocalPhoneInput(this.distributorForm.phone_local);

                    if (cleanName.length < 2) {
                        this.distributorFormError = 'اسم الموزع يجب ألا يقل عن حرفين.';
                        return;
                    }
                    if (!/^\d{9}$/.test(localPhone)) {
                        this.distributorFormError = 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.';
                        return;
                    }
                    if (!this.distributorForm.id && String(this.distributorForm.password || '').length < 6) {
                        this.distributorFormError = 'كلمة المرور يجب ألا تقل عن 6 أحرف.';
                        return;
                    }

                    var selectedRegionsObjs = this.regions.filter(function (r) {
                        return self.distributorForm.region_ids.some(function (id) { return String(id) === String(r.id); });
                    });

                    var numericRegionIds = [];
                    var offlineRegionUuids = [];
                    this.distributorForm.region_ids.forEach(function (rid) {
                        var str = String(rid);
                        if (str.indexOf('offline_') === 0) {
                            offlineRegionUuids.push(str.slice('offline_'.length));
                        } else if (/^\d+$/.test(str)) {
                            numericRegionIds.push(Number(str));
                        }
                    });

                    var queueDistOffline = function () {
                        var isEdit = Boolean(self.distributorForm.id);
                        var clientUuid = window.JawasAdminApi.generateUuid();
                        var normalizedFullPhone = '967' + localPhone;

                        if (!isEdit) {
                            var offlineId = 'offline_' + clientUuid;
                            self.distributors.unshift({
                                id: offlineId,
                                client_uuid: clientUuid,
                                name: cleanName,
                                phone: normalizedFullPhone,
                                phone_local: localPhone,
                                email: self.distributorForm.email || null,
                                is_active: Boolean(self.distributorForm.is_active),
                                has_device_lock: false,
                                device_id_preview: null,
                                assigned_region_ids: self.distributorForm.region_ids.slice(),
                                assigned_regions: selectedRegionsObjs.map(function (r) {
                                    return { id: r.id, name: r.name, is_active: r.is_active };
                                }),
                                customers_count: 0,
                                active_cycle: null,
                                pending_sync: true
                            });
                            window.JawasAdminOffline.enqueueOperation(
                                'distributor.create',
                                {
                                    name: cleanName,
                                    phone: localPhone,
                                    password: self.distributorForm.password,
                                    email: self.distributorForm.email || null,
                                    is_active: Boolean(self.distributorForm.is_active),
                                    region_ids: numericRegionIds,
                                    region_client_uuids: offlineRegionUuids
                                },
                                'إضافة موزع: ' + cleanName,
                                clientUuid
                            );
                        } else {
                            var target = self.distributors.find(function (d) { return String(d.id) === String(self.distributorForm.id); });
                            if (target) {
                                target.name = cleanName;
                                target.phone = normalizedFullPhone;
                                target.phone_local = localPhone;
                                target.email = self.distributorForm.email || null;
                                target.is_active = Boolean(self.distributorForm.is_active);
                                target.assigned_region_ids = self.distributorForm.region_ids.slice();
                                target.assigned_regions = selectedRegionsObjs.map(function (r) {
                                    return { id: r.id, name: r.name, is_active: r.is_active };
                                });
                                target.pending_sync = true;
                            }
                            var payload = {
                                name: cleanName,
                                phone: localPhone,
                                email: self.distributorForm.email || null,
                                is_active: Boolean(self.distributorForm.is_active),
                                region_ids: numericRegionIds,
                                region_client_uuids: offlineRegionUuids
                            };
                            if (self.distributorForm.password && String(self.distributorForm.password).trim() !== '') {
                                payload.password = self.distributorForm.password;
                            }
                            if (String(self.distributorForm.id).indexOf('offline_') === 0) {
                                payload.distributor_client_uuid = String(self.distributorForm.id).slice('offline_'.length);
                            } else {
                                payload.distributor_id = Number(self.distributorForm.id);
                            }
                            window.JawasAdminOffline.enqueueOperation('distributor.update', payload, 'تعديل موزع: ' + cleanName, clientUuid);
                        }

                        self.persistLocalSnapshot();
                        self.distributorSubmitting = false;
                        self.distributorModalOpen = false;
                        self.notify('تم حفظ بيانات الموزع أوفلاين وستُزامن عند عودة الاتصال.', 'warning');
                    };

                    this.distributorFormError = '';
                    this.distributorSubmitting = true;

                    if (!this.isOnline || offlineRegionUuids.length > 0 || (this.distributorForm.id && String(this.distributorForm.id).indexOf('offline_') === 0)) {
                        queueDistOffline();
                        return;
                    }

                    var body = {
                        name: cleanName,
                        phone: localPhone,
                        email: this.distributorForm.email || null,
                        is_active: Boolean(this.distributorForm.is_active),
                        region_ids: numericRegionIds,
                        device_created_at: window.JawasAdminApi.nowAdenIso()
                    };
                    if (this.distributorForm.password && String(this.distributorForm.password).trim() !== '') {
                        body.password = this.distributorForm.password;
                    }

                    var reqPromise = this.distributorForm.id
                        ? window.JawasAdminApi.updateDistributor(this.distributorForm.id, body)
                        : window.JawasAdminApi.createDistributor(Object.assign({ client_uuid: window.JawasAdminApi.generateUuid() }, body));

                    reqPromise.then(function (res) {
                        if (!res.ok && res.isNetworkError) {
                            queueDistOffline();
                            return;
                        }
                        self.distributorSubmitting = false;
                        if (!res.ok) {
                            self.distributorFormError = res.message;
                            return;
                        }
                        self.distributorModalOpen = false;
                        self.notify(self.distributorForm.id ? 'تم تحديث الموزع وخط السير بنجاح ✓' : 'تم إنشاء حساب الموزع بنجاح ✓', 'success');
                        self.refreshBootstrap(false);
                    });
                },

                submitToggleDistributor: function (dist) {
                    var self = this;
                    var queueToggleOffline = function () {
                        dist.is_active = !dist.is_active;
                        dist.pending_sync = true;
                        var payload = {};
                        if (String(dist.id).indexOf('offline_') === 0) {
                            payload.distributor_client_uuid = String(dist.id).slice('offline_'.length);
                        } else {
                            payload.distributor_id = Number(dist.id);
                        }
                        window.JawasAdminOffline.enqueueOperation('distributor.toggle', payload, 'تغيير حالة الموزع: ' + dist.name);
                        self.persistLocalSnapshot();
                        self.notify('تم حفظ تغيير حالة الموزع أوفلاين.', 'warning');
                    };

                    if (!this.isOnline || String(dist.id).indexOf('offline_') === 0) {
                        queueToggleOffline();
                        return;
                    }

                    window.JawasAdminApi.toggleDistributor(dist.id).then(function (res) {
                        if (!res.ok && res.isNetworkError) {
                            queueToggleOffline();
                            return;
                        }
                        if (!res.ok) {
                            self.notify(res.message, 'error');
                            return;
                        }
                        self.notify(res.data && res.data.is_active ? 'تم تفعيل الموزع ✓' : 'تم تعطيل الموزع وإلغاء جلساته ✓', 'success');
                        self.refreshBootstrap(false);
                    });
                },

                openResetDeviceModal: function (dist) {
                    this.resetTargetDistributor = dist;
                    this.resetDeviceModalOpen = true;
                },

                confirmResetDevice: function () {
                    var self = this;
                    var dist = this.resetTargetDistributor;
                    if (!dist) {
                        return;
                    }

                    var queueResetOffline = function () {
                        dist.has_device_lock = false;
                        dist.device_id_preview = null;
                        dist.pending_sync = true;
                        var payload = {};
                        if (String(dist.id).indexOf('offline_') === 0) {
                            payload.distributor_client_uuid = String(dist.id).slice('offline_'.length);
                        } else {
                            payload.distributor_id = Number(dist.id);
                        }
                        window.JawasAdminOffline.enqueueOperation('distributor.reset_device', payload, 'تصفير جهاز الموزع: ' + dist.name);
                        self.persistLocalSnapshot();
                        self.resetSubmitting = false;
                        self.resetDeviceModalOpen = false;
                        self.notify('تم حفظ طلب تصفير الجهاز أوفلاين.', 'warning');
                    };

                    this.resetSubmitting = true;
                    if (!this.isOnline || String(dist.id).indexOf('offline_') === 0) {
                        queueResetOffline();
                        return;
                    }

                    window.JawasAdminApi.resetDistributorDevice(dist.id).then(function (res) {
                        if (!res.ok && res.isNetworkError) {
                            queueResetOffline();
                            return;
                        }
                        self.resetSubmitting = false;
                        self.resetDeviceModalOpen = false;
                        if (!res.ok) {
                            self.notify(res.message, 'error');
                            return;
                        }
                        self.notify('تم تصفير قفل الجهاز وسحب الجلسات بنجاح ✓', 'success');
                        self.refreshBootstrap(false);
                    });
                },

                formatMoney: function (val) {
                    var n = Number(val) || 0;
                    return n.toLocaleString('en-US', { maximumFractionDigits: 2 });
                },

                formatDateTime: function (isoStr) {
                    if (!isoStr) {
                        return '';
                    }
                    try {
                        var d = new Date(isoStr);
                        return d.toLocaleString('en-GB', {
                            timeZone: 'Asia/Aden',
                            year: 'numeric',
                            month: '2-digit',
                            day: '2-digit',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                    } catch (err) {
                        return String(isoStr);
                    }
                }
            };
        });
    });
</script>
</body>
</html>
