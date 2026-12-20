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
    <link rel="manifest" href="/admin/manifest.json?v=2">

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
        $jawasImageJsPath = public_path('js/jawas-image.js');
        $adminApiJsPath = public_path('js/jawas-admin-api.js');
        $adminOfflineJsPath = public_path('js/jawas-admin-offline.js');
        $adminCssVersion = is_file($adminCssPath) ? filemtime($adminCssPath) : time();
        $jawasImageVersion = is_file($jawasImageJsPath) ? filemtime($jawasImageJsPath) : time();
        $adminApiVersion = is_file($adminApiJsPath) ? filemtime($adminApiJsPath) : time();
        $adminOfflineVersion = is_file($adminOfflineJsPath) ? filemtime($adminOfflineJsPath) : time();
    @endphp
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ $adminCssVersion }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-overrides.css') }}?v=26">
    <script src="{{ asset('js/jawas-image.js') }}?v={{ $jawasImageVersion }}"></script>
    <script src="{{ asset('js/jawas-admin-api.js') }}?v={{ $adminApiVersion }}"></script>
    <script src="{{ asset('js/jawas-admin-offline.js') }}?v={{ $adminOfflineVersion }}"></script>
    <script defer src="{{ asset('js/jawas-admin-app.js') }}?v=26"></script>
    <script defer src="{{ asset('assets/js/alpine.min.js') }}"></script>
</head>
<body class="bg-[#F1F5F9] dark:bg-[#1A222C] text-[#1C2434] dark:text-[#F1F5F9] antialiased selection:bg-[#059669] selection:text-white">
<div
    x-data="adminApp()"
    @keydown.escape.window="if (confirmModal.open) { closeConfirm(); return; } closeNotificationBell(); profileMenuOpen = false; sidebarOpen = false; regionModalOpen = false; distributorModalOpen = false; outboxModalOpen = false; selectedNotificationInvoice = null; productModalOpen = false; currencyModalOpen = false; openCycleModalOpen = false; customerModalOpen = false; openAccountModalOpen = false; officePaymentModalOpen = false; archiveDetailModalOpen = false; distributorClearanceModalOpen = false; if (photoLightboxOpen) { closePhotoLightbox(); }"
>
<div id="jawas-admin-app" class="min-h-screen flex flex-col">
    {{-- Sleek 2px Top Sync/Bootstrap Progress Bar --}}
    <div x-cloak x-show="loadingBootstrap || syncing || isRefreshing" class="ta-top-loader" aria-hidden="true"></div>

    {{-- Toast Notification --}}
    <div
        x-cloak
        x-show="toast.visible"
        x-transition.opacity.duration.200ms
        class="fixed top-5 left-5 right-5 sm:left-6 sm:right-auto sm:w-96 z-50 rounded-xl px-4 py-3 text-xs font-extrabold shadow-xl border"
        :class="{
            'bg-[#059669] text-white border-emerald-400': toast.type === 'success',
            'bg-[#D97706] text-white border-amber-400': toast.type === 'warning',
            'bg-[#E11D48] text-white border-rose-400': toast.type === 'error'
        }"
        x-text="toast.message"
    ></div>

    {{-- Login Screen --}}
    @include('admin.partials.login')

    {{-- Authenticated TailAdmin Shell --}}
    <div x-cloak x-show="authenticated" class="min-h-screen flex flex-col">

        {{-- Mobile / Tablet Slide-Over Backdrop --}}
        <div
            x-cloak
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 bg-slate-950/60 backdrop-blur-[2px] z-30 lg:hidden"
        ></div>

        {{-- TailAdmin Deep Navy Right Sidebar (#1C2434) --}}
        <aside
            class="ta-sidebar fixed inset-y-0 right-0 z-40 flex flex-col text-white transition-all duration-200 lg:translate-x-0"
            :class="[
                sidebarOpen ? 'translate-x-0' : 'translate-x-full',
                sidebarCollapsed ? 'lg:w-[78px] w-[272px]' : 'w-[272px]'
            ]"
        >
            {{-- Sidebar Top Brand Header (h-[72px] matching Top Header) --}}
            <div class="h-[72px] px-4 border-b border-[#2E3A47] flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <img
                        src="{{ asset('assets/admin-icons/icon-192.png') }}"
                        alt="شعار جواس الإدارة"
                        class="w-10 h-10 rounded-xl border border-emerald-500/40 shadow-sm shrink-0"
                    >
                    <div class="min-w-0" x-show="!sidebarCollapsed">
                        <div class="text-[15px] font-extrabold tracking-tight text-white truncate">جواس الإدارة</div>
                        <div class="text-[11px] text-[#8A99AF] truncate">إدارة التوزيع والمراقبة</div>
                    </div>
                </div>

                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="lg:hidden w-8 h-8 rounded-lg text-[#DEE4EE] hover:bg-[#2E3A47] flex items-center justify-center"
                    aria-label="إغلاق القائمة"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Grouped Navigation (All 9 Live Modules) --}}
            <nav class="flex-1 px-3 py-5 overflow-y-auto no-scrollbar">
                <div
                    x-show="!sidebarCollapsed"
                    class="text-[11px] font-semibold text-[#8A99AF] px-3 mb-2"
                >العمليات الميدانية</div>

                <div class="space-y-1">
                    <button
                        type="button"
                        @click="selectTab('dashboard')"
                        title="الرئيسية والمؤشرات"
                        class="ta-nav-item w-full px-3.5 py-2.5 rounded-lg text-[13px] font-bold flex items-center justify-between gap-2.5"
                        :class="activeTab === 'dashboard' ? 'ta-nav-active' : ''"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                <rect x="14" y="14" width="7" height="7" rx="1.5" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">الرئيسية والمؤشرات</span>
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="selectTab('cycles')"
                        title="الدورات والعُهد"
                        class="ta-nav-item w-full px-3.5 py-2.5 rounded-lg text-[13px] font-bold flex items-center justify-between gap-2.5"
                        :class="['cycles', 'cycle-details'].indexOf(activeTab) !== -1 ? 'ta-nav-active' : ''"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">الدورات والعُهد</span>
                        </span>
                        <span
                            x-show="!sidebarCollapsed"
                            class="px-2 py-0.5 rounded-md text-[10px] font-bold tabular-nums"
                            :class="openCyclesCount > 0 ? 'bg-amber-500/20 text-amber-300' : 'bg-white/10 text-[#DEE4EE]'"
                            x-text="openCyclesCount"
                        >0</span>
                    </button>

                    <button
                        type="button"
                        @click="selectTab('transactions')"
                        title="فواتير المبيعات وسندات القبض"
                        class="ta-nav-item w-full px-3.5 py-2.5 rounded-lg text-[13px] font-bold flex items-center justify-between gap-2.5"
                        :class="activeTab === 'transactions' ? 'ta-nav-active' : ''"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">فواتير المبيعات وسندات القبض</span>
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="selectTab('customers')"
                        title="البقالات والمديونيات"
                        class="ta-nav-item w-full px-3.5 py-2.5 rounded-lg text-[13px] font-bold flex items-center justify-between gap-2.5"
                        :class="['customers', 'customer-profile'].indexOf(activeTab) !== -1 ? 'ta-nav-active' : ''"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <rect x="2" y="5" width="20" height="14" rx="2" />
                                <line x1="2" y1="10" x2="22" y2="10" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">البقالات والمديونيات</span>
                        </span>
                        <span
                            x-show="!sidebarCollapsed"
                            class="px-2 py-0.5 rounded-md bg-white/10 text-[#DEE4EE] text-[10px] font-bold tabular-nums"
                            x-text="customers.length"
                        >0</span>
                    </button>
                </div>

                <div
                    x-show="!sidebarCollapsed"
                    class="text-[11px] font-semibold text-[#8A99AF] px-3 mt-6 mb-2"
                >الإدارة والإعدادات</div>

                <div class="space-y-1">
                    <button
                        type="button"
                        @click="selectTab('distributors')"
                        title="الموزعون الميدانيون"
                        class="ta-nav-item w-full px-3.5 py-2.5 rounded-lg text-[13px] font-bold flex items-center justify-between gap-2.5"
                        :class="['distributors', 'distributor-profile'].indexOf(activeTab) !== -1 ? 'ta-nav-active' : ''"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">الموزعون الميدانيون</span>
                        </span>
                        <span
                            x-show="!sidebarCollapsed"
                            class="px-2 py-0.5 rounded-md bg-white/10 text-[#DEE4EE] text-[10px] font-bold tabular-nums"
                            x-text="distributors.length"
                        >0</span>
                    </button>

                    <button
                        type="button"
                        @click="selectTab('regions')"
                        title="المناطق وخطوط السير"
                        class="ta-nav-item w-full px-3.5 py-2.5 rounded-lg text-[13px] font-bold flex items-center justify-between gap-2.5"
                        :class="activeTab === 'regions' ? 'ta-nav-active' : ''"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">المناطق وخطوط السير</span>
                        </span>
                        <span
                            x-show="!sidebarCollapsed"
                            class="px-2 py-0.5 rounded-md bg-white/10 text-[#DEE4EE] text-[10px] font-bold tabular-nums"
                            x-text="regions.length"
                        >0</span>
                    </button>

                    <button
                        type="button"
                        @click="selectTab('products')"
                        title="المنتجات والأسعار"
                        class="ta-nav-item w-full px-3.5 py-2.5 rounded-lg text-[13px] font-bold flex items-center justify-between gap-2.5"
                        :class="activeTab === 'products' ? 'ta-nav-active' : ''"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.27 6.96L12 12.01l8.73-5.05M12 22.08V12" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">المنتجات والأسعار</span>
                        </span>
                        <span
                            x-show="!sidebarCollapsed"
                            class="px-2 py-0.5 rounded-md bg-white/10 text-[#DEE4EE] text-[10px] font-bold tabular-nums"
                            x-text="products.length"
                        >0</span>
                    </button>

                    <button
                        type="button"
                        @click="selectTab('currencies')"
                        title="العملات وأسعار الصرف"
                        class="ta-nav-item w-full px-3.5 py-2.5 rounded-lg text-[13px] font-bold flex items-center justify-between gap-2.5"
                        :class="activeTab === 'currencies' ? 'ta-nav-active' : ''"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 9a2.5 2.5 0 00-5 0c0 1.5 5 1.5 5 3a2.5 2.5 0 01-5 0M12 6v12" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">العملات وأسعار الصرف</span>
                        </span>
                        <span
                            x-show="!sidebarCollapsed"
                            class="px-2 py-0.5 rounded-md bg-white/10 text-[#DEE4EE] text-[10px] font-bold tabular-nums"
                            x-text="currencies.length"
                        >0</span>
                    </button>

                    <button
                        type="button"
                        @click="selectTab('auditLogs')"
                        title="سجل التدقيق والتنبيهات"
                        class="ta-nav-item w-full px-3.5 py-2.5 rounded-lg text-[13px] font-bold flex items-center justify-between gap-2.5"
                        :class="activeTab === 'auditLogs' ? 'ta-nav-active' : ''"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">سجل التدقيق والتنبيهات</span>
                        </span>
                        <span
                            x-show="!sidebarCollapsed && (kpis.unreviewed_alerts_count || 0) > 0"
                            class="px-2 py-0.5 rounded-md bg-rose-500/20 text-rose-300 text-[10px] font-bold tabular-nums"
                            x-text="kpis.unreviewed_alerts_count"
                        >0</span>
                    </button>
                </div>
            </nav>

            {{-- Clean Sidebar Footer (Install Card + Tiny Status Only — NO Theme/Logout Clutter) --}}
            <div class="p-3.5 border-t border-[#2E3A47] space-y-2.5 shrink-0">
                <div
                    x-cloak
                    x-show="canInstallPwa && !sidebarCollapsed"
                    class="rounded-xl bg-[#24303F] border border-[#2E3A47] p-3 space-y-2"
                >
                    <div class="flex items-center gap-2 text-xs font-extrabold text-white">
                        <span class="w-7 h-7 rounded-lg bg-emerald-500/20 text-[#10B981] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" />
                            </svg>
                        </span>
                        <span>تثبيت تطبيق الإدارة</span>
                    </div>
                    <button
                        type="button"
                        @click="promptInstallPwa()"
                        class="admin-tap w-full h-8 rounded-lg bg-[#059669] hover:bg-[#047857] text-white text-[11px] font-extrabold"
                    >تثبيت الآن</button>
                </div>

                <div x-show="!sidebarCollapsed" class="px-1 text-[11px] text-[#8A99AF] flex items-center justify-between">
                    <span>جواس الإدارة • يعمل أوفلاين</span>
                    <span class="w-2 h-2 rounded-full" :class="isOnline ? 'bg-[#10B981]' : 'bg-[#D97706]'"></span>
                </div>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div
            class="flex-1 flex flex-col min-h-screen transition-all duration-200"
            :class="sidebarCollapsed ? 'lg:pr-[78px]' : 'lg:pr-[272px]'"
        >
            {{-- Authentic TailAdmin Sticky Top Header (h-[72px]) --}}
            <header class="admin-safe-header sticky top-0 z-30 h-[72px] bg-white dark:bg-[#24303F] border-b border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_2px_rgba(0,0,0,0.03)] px-4 sm:px-6 flex items-center justify-between gap-3">
                {{-- Right Side (RTL Start): Hamburger / Collapse + Page Title + Quick Search --}}
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = !sidebarOpen"
                        title="فتح القائمة"
                        aria-label="فتح القائمة"
                        class="lg:hidden admin-tap w-[38px] h-[38px] rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] border border-[#E2E8F0] dark:border-[#2E3A47] text-[#1C2434] dark:text-[#F1F5F9] flex items-center justify-center shrink-0"
                    >
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        @click="sidebarCollapsed = !sidebarCollapsed"
                        title="طي أو توسيع القائمة"
                        aria-label="طي أو توسيع القائمة"
                        class="hidden lg:inline-flex admin-tap w-[38px] h-[38px] rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] border border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-[#94A3B8] hover:text-[#1C2434] dark:hover:text-white items-center justify-center shrink-0"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M4 6h16M4 12h10M4 18h16" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-base font-extrabold text-[#1C2434] dark:text-white truncate" x-text="activePageTitle">لوحة التحكم</h1>
                        <p class="hidden sm:block text-[11px] text-[#64748B] dark:text-[#94A3B8] truncate" x-text="activePageSubtitle"></p>
                    </div>

                    <div class="hidden xl:flex items-center relative mr-4 w-64">
                        <span class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-[#64748B] dark:text-[#94A3B8]">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="7" />
                                <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                            </svg>
                        </span>
                        <input
                            type="search"
                            x-model="headerQuickSearch"
                            @input="syncHeaderQuickSearch()"
                            @keydown.enter.prevent="jumpFromHeaderSearch()"
                            placeholder="بحث سريع في الموزعين أو المناطق..."
                            class="w-full h-9 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F1F5F9] dark:bg-[#1A222C] pr-9 pl-3 text-xs font-semibold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>
                </div>

                {{-- Left Side (RTL End): Sync Pill + Refresh + Theme Toggle + Notification Bell + Profile + Logout --}}
                <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                    {{-- Connection & Outbox Sync Pill --}}
                    <button
                        type="button"
                        @click="openOutboxModal()"
                        title="صندوق مزامنة الأوفلاين"
                        class="admin-tap h-[38px] px-2.5 sm:px-3 rounded-full border text-xs font-bold inline-flex items-center gap-1.5 transition tabular-nums"
                        :class="outboxItems.length > 0
                            ? 'bg-amber-50 dark:bg-amber-500/15 border-amber-200 dark:border-amber-500/30 text-[#D97706] dark:text-amber-300'
                            : 'bg-[#EFF4FB] dark:bg-[#313D4A] border-[#E2E8F0] dark:border-[#2E3A47] text-[#1C2434] dark:text-[#F1F5F9]'"
                    >
                        <span class="w-2 h-2 rounded-full shrink-0" :class="isOnline ? 'bg-[#10B981]' : 'bg-[#D97706]'"></span>
                        <span class="hidden sm:inline" x-text="isOnline ? 'متصل' : 'أوفلاين'"></span>
                        <span
                            x-cloak
                            x-show="outboxItems.length > 0"
                            class="px-1.5 py-0.5 rounded-full bg-[#D97706] text-white text-[10px] font-extrabold leading-none"
                            x-text="outboxItems.length"
                        >0</span>
                    </button>

                    {{-- Circular Refresh / Sync Icon Button --}}
                    <button
                        type="button"
                        @click="refreshBootstrap(true)"
                        :disabled="loadingBootstrap || !isOnline"
                        title="تحديث البيانات"
                        aria-label="تحديث البيانات"
                        class="admin-tap w-[38px] h-[38px] rounded-full bg-[#EFF4FB] dark:bg-[#313D4A] border border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-[#F1F5F9] hover:text-[#059669] dark:hover:text-[#10B981] flex items-center justify-center disabled:opacity-45 shrink-0"
                    >
                        <svg class="w-[18px] h-[18px]" :class="{ 'animate-spin': loadingBootstrap || syncing }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M23 4v6h-6M1 20v-6h6" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15" />
                        </svg>
                    </button>

                    {{-- Circular Dark / Light Mode Toggle --}}
                    <button
                        type="button"
                        @click="toggleDarkMode()"
                        title="تبديل المظهر"
                        aria-label="تبديل المظهر"
                        class="admin-tap w-[38px] h-[38px] rounded-full bg-[#EFF4FB] dark:bg-[#313D4A] border border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-[#F1F5F9] flex items-center justify-center shrink-0"
                    >
                        <svg x-cloak x-show="darkMode" class="w-[18px] h-[18px] text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                            <circle cx="12" cy="12" r="4" />
                            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                        </svg>
                        <svg x-show="!darkMode" class="w-[18px] h-[18px] text-[#64748B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" />
                        </svg>
                    </button>

                    {{-- TailAdmin Notification Bell Dropdown (Recent Distributor Invoices) --}}
                    <div class="relative" @click.outside="closeNotificationBell()">
                        <button
                            type="button"
                            @click="toggleNotificationBell()"
                            title="فواتير الموزعين"
                            aria-label="فواتير الموزعين"
                            class="admin-tap relative w-[38px] h-[38px] rounded-full bg-[#EFF4FB] dark:bg-[#313D4A] border border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-[#F1F5F9] hover:text-[#1C2434] dark:hover:text-white flex items-center justify-center shrink-0"
                        >
                            <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0" />
                            </svg>
                            <span
                                x-cloak
                                x-show="unreadInvoicesCount > 0"
                                class="absolute -top-0.5 -left-0.5 flex h-3.5 w-3.5"
                            >
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#E11D48] opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-[#E11D48] border-2 border-white dark:border-[#24303F]"></span>
                            </span>
                        </button>

                        {{-- Distributor Invoices Dropdown Panel --}}
                        <div
                            x-cloak
                            x-show="notificationsOpen"
                            x-transition.opacity.duration.150ms
                            class="absolute left-0 mt-2.5 w-[340px] sm:w-[400px] rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl overflow-hidden z-50"
                        >
                            <div class="px-4 py-3 border-b border-[#E2E8F0] dark:border-[#2E3A47] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-extrabold text-[#1C2434] dark:text-white">فواتير الموزعين</span>
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums"
                                        :class="unreadInvoicesCount > 0
                                            ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'
                                            : 'bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8]'"
                                        x-text="unreadInvoicesCount > 0 ? (unreadInvoicesCount + ' جديدة') : (recentInvoices.length + ' فاتورة')"
                                    >0 فاتورة</span>
                                </div>

                                <button
                                    type="button"
                                    x-show="unreadInvoicesCount > 0"
                                    @click="markAllInvoicesAsRead(true)"
                                    class="text-[11px] font-bold text-[#059669] dark:text-[#10B981] hover:underline shrink-0"
                                >تحديد كمقروء</button>
                            </div>

                            <div class="max-h-[420px] overflow-y-auto ta-thin-scroll divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
                                <div x-show="recentInvoices.length === 0" class="py-10 px-4 text-center space-y-2">
                                    <div class="w-11 h-11 mx-auto rounded-full bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12l3-2 3 2 3-2 3 2V7a2 2 0 00-2-2h-2" />
                                            <rect x="9" y="3" width="6" height="4" rx="1" />
                                            <path stroke-linecap="round" d="M9 12h6M9 16h4" />
                                        </svg>
                                    </div>
                                    <div class="text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">لا توجد فواتير صادرة من الموزعين حتى الآن</div>
                                </div>

                                <template x-for="inv in recentInvoices" :key="inv.id">
                                    <button
                                        type="button"
                                        @click="openNotificationInvoicePreview(inv)"
                                        class="w-full text-right px-4 py-3 transition-colors flex items-start gap-2.5"
                                        :class="isInvoiceUnreadInBell(inv)
                                            ? 'bg-emerald-50/60 dark:bg-emerald-500/10 hover:bg-emerald-50 dark:hover:bg-emerald-500/15'
                                            : 'hover:bg-[#F8FAFC] dark:hover:bg-[#313D4A]/40'"
                                    >
                                        <span
                                            class="w-2 h-2 rounded-full mt-1.5 shrink-0 transition-opacity"
                                            :class="isInvoiceUnreadInBell(inv) ? 'bg-[#10B981]' : 'bg-transparent'"
                                        ></span>
                                        <div class="min-w-0 flex-1 space-y-1">
                                            {{-- Top line: Invoice # + payment badge vs Total --}}
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <span class="text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums truncate" dir="ltr" x-text="inv.invoice_number"></span>
                                                    <span
                                                        class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0"
                                                        :class="inv.payment_type === 'cash'
                                                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                                                            : (inv.payment_type === 'partial'
                                                                ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300'
                                                                : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300')"
                                                        x-text="inv.payment_type === 'cash' ? 'نقدي' : (inv.payment_type === 'partial' ? 'دفع جزئي' : 'آجل')"
                                                    ></span>
                                                </div>
                                                <span class="text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums shrink-0" x-text="formatMoney(inv.grand_total_original != null ? inv.grand_total_original : inv.total_amount) + ' ' + currencySymbol(inv.account_currency_code || inv.currency_code || 'SAR')"></span>
                                            </div>

                                            {{-- Middle line: Store + Region --}}
                                            <div class="text-[11.5px] font-bold text-[#1C2434] dark:text-slate-200 truncate">
                                                <span x-text="inv.customer_name"></span>
                                                <span x-show="inv.region_name" class="font-medium text-[#64748B] dark:text-[#94A3B8]">
                                                    • <span x-text="inv.region_name"></span>
                                                </span>
                                            </div>

                                            {{-- Bottom line: Distributor + items vs Issued timestamp --}}
                                            <div class="flex items-center justify-between gap-2 text-[10.5px] text-[#64748B] dark:text-[#94A3B8]">
                                                <span class="truncate">
                                                    الموزع: <strong class="text-[#1C2434] dark:text-slate-300" x-text="inv.distributor_name"></strong>
                                                    • <span class="tabular-nums" x-text="(inv.items_count || 0) + ' أصناف'"></span>
                                                </span>
                                                <span class="tabular-nums shrink-0" x-text="formatDateTime(inv.issued_at)"></span>
                                            </div>
                                        </div>
                                    </button>
                                </template>
                            </div>

                            <div class="px-4 py-2.5 bg-[#F7F9FC] dark:bg-[#1A222C] border-t border-[#E2E8F0] dark:border-[#2E3A47] flex items-center justify-center text-[11px] font-bold">
                                <button
                                    type="button"
                                    @click="refreshBootstrap(true)"
                                    :disabled="loadingBootstrap || !isOnline"
                                    class="text-[#059669] dark:text-[#10B981] hover:underline disabled:opacity-50"
                                >تحديث الفواتير الآن</button>
                            </div>
                        </div>
                    </div>

                    {{-- Vertical Divider --}}
                    <span class="hidden sm:block h-7 w-px bg-[#E2E8F0] dark:bg-[#2E3A47]"></span>

                    {{-- Logged-in Admin Profile Dropdown (Logout lives cleanly inside menu) --}}
                    <div class="relative flex items-center" @click.outside="profileMenuOpen = false">
                        <button
                            type="button"
                            @click="profileMenuOpen = !profileMenuOpen; notificationsOpen = false"
                            class="flex items-center gap-2.5 text-right rounded-xl px-1.5 py-1 hover:bg-[#F1F5F9] dark:hover:bg-[#313D4A] transition"
                        >
                            <div class="hidden sm:block min-w-0">
                                <div class="text-[13.5px] font-extrabold text-[#1C2434] dark:text-white leading-tight truncate max-w-[140px]" x-text="adminProfile ? adminProfile.name : 'مدير النظام'">مدير النظام</div>
                                <div class="text-[11.5px] font-medium text-[#64748B] dark:text-[#94A3B8] leading-tight">مدير النظام</div>
                            </div>
                            <span
                                class="w-9 h-9 rounded-full bg-gradient-to-br from-[#059669] to-[#1C2434] text-white text-xs font-extrabold flex items-center justify-center shadow-xs shrink-0"
                                x-text="adminInitials"
                            >م</span>
                            <svg class="w-4 h-4 text-[#64748B] dark:text-[#94A3B8] hidden sm:block shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                            </svg>
                        </button>

                        {{-- Profile Dropdown Menu --}}
                        <div
                            x-cloak
                            x-show="profileMenuOpen"
                            x-transition.opacity.duration.150ms
                            class="absolute left-0 top-full mt-2.5 w-64 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl overflow-hidden z-50"
                        >
                            <div class="px-4 py-3.5 border-b border-[#E2E8F0] dark:border-[#2E3A47] space-y-1">
                                <div class="text-sm font-extrabold text-[#1C2434] dark:text-white truncate" x-text="adminProfile ? adminProfile.name : 'مدير النظام'">مدير النظام</div>
                                <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] truncate tabular-nums" dir="ltr" x-text="adminProfile ? (adminProfile.email || adminProfile.phone || '') : ''"></div>
                            </div>

                            <div class="p-2.5 space-y-1">
                                <div class="px-2.5 py-1.5 rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums">
                                    آخر مزامنة: <strong class="text-[#1C2434] dark:text-slate-200" x-text="formattedSyncTime"></strong>
                                </div>

                                <button
                                    type="button"
                                    x-cloak
                                    x-show="canInstallPwa"
                                    @click="promptInstallPwa(); profileMenuOpen = false"
                                    class="w-full px-2.5 py-2 rounded-lg text-xs font-bold text-[#059669] dark:text-[#10B981] hover:bg-emerald-50 dark:hover:bg-emerald-500/10 flex items-center gap-2 text-right"
                                >
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" />
                                    </svg>
                                    <span>تثبيت جواس الإدارة كتطبيق</span>
                                </button>
                            </div>

                            <div class="p-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                                <button
                                    type="button"
                                    @click="profileMenuOpen = false; submitLogout()"
                                    class="w-full px-3 py-2 rounded-lg text-xs font-extrabold text-[#E11D48] dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 flex items-center gap-2 text-right"
                                >
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" />
                                    </svg>
                                    <span>تسجيل الخروج</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Workspace Content --}}
            <main class="flex-1 p-4 sm:p-6 pb-24 lg:pb-8 max-w-7xl w-full mx-auto">
                @include('admin.partials.dashboard')
                <template x-if="activeTab === 'cycles'">@include('admin.partials.cycles')</template>
                <template x-if="activeTab === 'cycle-details'">@include('admin.partials.cycle-details')</template>
                <template x-if="activeTab === 'transactions'">@include('admin.partials.transactions')</template>
                <template x-if="activeTab === 'customers'">@include('admin.partials.customers')</template>
                <template x-if="activeTab === 'customer-profile'">@include('admin.partials.customer-profile')</template>
                <template x-if="activeTab === 'distributors'">@include('admin.partials.distributors')</template>
                <template x-if="activeTab === 'distributor-profile'">@include('admin.partials.distributor-profile')</template>
                <template x-if="activeTab === 'regions'">@include('admin.partials.regions')</template>
                <template x-if="activeTab === 'products'">@include('admin.partials.products')</template>
                <template x-if="activeTab === 'currencies'">@include('admin.partials.currencies')</template>
                <template x-if="activeTab === 'auditLogs'">@include('admin.partials.audit-logs')</template>
            </main>

            {{-- Refined Mobile Bottom Navigation Bar (<lg) --}}
            <nav class="lg:hidden admin-safe-bottom-nav fixed bottom-0 inset-x-0 z-30 bg-white dark:bg-[#24303F] border-t border-[#E2E8F0] dark:border-[#2E3A47] grid grid-cols-5 shadow-2xl">
                <button
                    type="button"
                    @click="selectTab('dashboard')"
                    class="relative py-2 flex flex-col items-center justify-center gap-1 text-[10.5px] font-bold transition"
                    :class="activeTab === 'dashboard' ? 'text-[#059669] dark:text-[#10B981]' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >
                    <span x-show="activeTab === 'dashboard'" class="absolute top-0 inset-x-3 h-0.5 rounded-b bg-[#10B981]"></span>
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                        <rect x="14" y="14" width="7" height="7" rx="1.5" />
                    </svg>
                    <span>الرئيسية</span>
                </button>

                <button
                    type="button"
                    @click="selectTab('cycles')"
                    class="relative py-2 flex flex-col items-center justify-center gap-1 text-[10.5px] font-bold transition"
                    :class="['cycles', 'cycle-details'].indexOf(activeTab) !== -1 ? 'text-[#059669] dark:text-[#10B981]' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >
                    <span x-show="['cycles', 'cycle-details'].indexOf(activeTab) !== -1" class="absolute top-0 inset-x-3 h-0.5 rounded-b bg-[#10B981]"></span>
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>الدورات</span>
                </button>

                <button
                    type="button"
                    @click="selectTab('transactions')"
                    class="relative py-2 flex flex-col items-center justify-center gap-1 text-[10.5px] font-bold transition"
                    :class="activeTab === 'transactions' ? 'text-[#059669] dark:text-[#10B981]' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >
                    <span x-show="activeTab === 'transactions'" class="absolute top-0 inset-x-3 h-0.5 rounded-b bg-[#10B981]"></span>
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="text-[9.5px] leading-tight">فواتير المبيعات</span>
                </button>

                <button
                    type="button"
                    @click="selectTab('customers')"
                    class="relative py-2 flex flex-col items-center justify-center gap-1 text-[10.5px] font-bold transition"
                    :class="['customers', 'customer-profile'].indexOf(activeTab) !== -1 ? 'text-[#059669] dark:text-[#10B981]' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >
                    <span x-show="['customers', 'customer-profile'].indexOf(activeTab) !== -1" class="absolute top-0 inset-x-3 h-0.5 rounded-b bg-[#10B981]"></span>
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <rect x="2" y="5" width="20" height="14" rx="2" />
                        <line x1="2" y1="10" x2="22" y2="10" />
                    </svg>
                    <span>البقالات</span>
                </button>

                <button
                    type="button"
                    @click="sidebarOpen = true"
                    class="relative py-2 flex flex-col items-center justify-center gap-1 text-[10.5px] font-bold transition text-[#64748B] dark:text-[#94A3B8]"
                    :class="['distributors', 'distributor-profile', 'regions', 'products', 'currencies', 'auditLogs'].indexOf(activeTab) !== -1 ? 'text-[#059669] dark:text-[#10B981]' : ''"
                >
                    <span x-show="['distributors', 'distributor-profile', 'regions', 'products', 'currencies', 'auditLogs'].indexOf(activeTab) !== -1" class="absolute top-0 inset-x-3 h-0.5 rounded-b bg-[#10B981]"></span>
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                    <span>المزيد</span>
                </button>
            </nav>
        </div>
    </div>

    {{-- Modal: Create / Edit Region --}}
    <template x-if="regionModalOpen">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="regionModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full sm:max-w-md bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                    <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white" x-text="regionForm.id ? 'تعديل بيانات المنطقة' : 'إضافة منطقة جديدة'"></h3>
                    <button type="button" @click="regionModalOpen = false" class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                <div x-show="regionFormError !== ''" class="rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300" x-text="regionFormError"></div>
    
                <form @submit.prevent="submitSaveRegion()" class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">اسم المنطقة</label>
                        <input
                            type="text"
                            x-model="regionForm.name"
                            required
                            placeholder="مثال: المكلا، فوه، غيل باوزير"
                            class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>
    
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" x-model="regionForm.is_active" class="w-4 h-4 rounded text-[#059669]">
                        <span class="text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">المنطقة مفعّلة ونشطة في التطبيق</span>
                    </label>
    
                    <div class="flex items-center gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                        <button
                            type="submit"
                            :disabled="regionSubmitting"
                            class="admin-tap flex-1 h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-60"
                            x-text="regionSubmitting ? 'جاري الحفظ...' : (regionForm.id ? 'حفظ التعديلات' : 'إضافة المنطقة')"
                        ></button>
                        <button
                            type="button"
                            @click="regionModalOpen = false"
                            class="h-11 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                        >إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- Modal: Create / Edit Distributor & Assign Regions (distributor_region) --}}
    <template x-if="distributorModalOpen">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="distributorModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full sm:max-w-lg max-h-[88vh] flex flex-col bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47] shrink-0">
                    <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white" x-text="distributorForm.id ? 'تعديل الموزع وتعيين خط السير' : 'إضافة موزع ميداني جديد'"></h3>
                    <button type="button" @click="distributorModalOpen = false" class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                <div x-show="distributorFormError !== ''" class="mt-3 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300 shrink-0" x-text="distributorFormError"></div>
    
                <form @submit.prevent="submitSaveDistributor()" class="flex-1 overflow-y-auto py-4 space-y-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">اسم الموزع الكامل</label>
                        <input
                            type="text"
                            x-model="distributorForm.name"
                            required
                            placeholder="مثال: سالمين باعشن"
                            class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-bold"
                        >
                    </div>
    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">رقم الهاتف (9 أرقام يمنية)</label>
                            <input
                                type="tel"
                                inputmode="numeric"
                                maxlength="9"
                                dir="ltr"
                                x-model="distributorForm.phone_local"
                                @input="distributorForm.phone_local = window.JawasAdminApi.sanitizeLocalPhoneInput(distributorForm.phone_local)"
                                required
                                placeholder="77XXXXXXX"
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-bold tabular-nums text-left"
                            >
                        </div>
    
                        <div class="space-y-1.5">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="distributorForm.id ? 'كلمة مرور جديدة (اختياري)' : 'كلمة المرور'"></label>
                            <input
                                type="password"
                                dir="ltr"
                                x-model="distributorForm.password"
                                :required="!distributorForm.id"
                                placeholder="••••••"
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-bold"
                            >
                        </div>
                    </div>
    
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">البريد الإلكتروني (اختياري)</label>
                        <input
                            type="email"
                            dir="ltr"
                            x-model="distributorForm.email"
                            placeholder="distributor@jawas-sales.local"
                            class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-bold text-left"
                        >
                    </div>
    
                    <div class="space-y-2">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">
                            مناطق خط السير المعيّنة
                        </label>
                        <div class="grid grid-cols-2 gap-2 max-h-40 overflow-y-auto p-2.5 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C]">
                            <template x-for="reg in regions" :key="reg.id">
                                <label class="flex items-center gap-2 p-2 rounded-lg bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] cursor-pointer text-xs font-bold">
                                    <input
                                        type="checkbox"
                                        :checked="isRegionSelectedForDistributor(reg.id)"
                                        @change="toggleDistributorRegionSelection(reg.id)"
                                        class="w-4 h-4 rounded text-[#059669]"
                                    >
                                    <span class="truncate" x-text="reg.name"></span>
                                </label>
                            </template>
                        </div>
                    </div>
    
                    <label class="flex items-center gap-2.5 cursor-pointer select-none pt-1">
                        <input type="checkbox" x-model="distributorForm.is_active" class="w-4 h-4 rounded text-[#059669]">
                        <span class="text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">الحساب نشط ويسمح له بالمزامنة</span>
                    </label>
    
                    <div class="flex items-center gap-2.5 pt-3 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                        <button
                            type="submit"
                            :disabled="distributorSubmitting"
                            class="admin-tap flex-1 h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-60"
                            x-text="distributorSubmitting ? 'جاري الحفظ...' : (distributorForm.id ? 'حفظ التعديلات وخط السير' : 'إنشاء حساب الموزع')"
                        ></button>
                        <button
                            type="button"
                            @click="distributorModalOpen = false"
                            class="h-11 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                        >إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- Unified Styled Confirmation Modal --}}
    @include('admin.partials.confirm-modal')

    {{-- Modal: Offline Outbox Drawer --}}
    <template x-if="outboxModalOpen">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="outboxModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full sm:max-w-lg max-h-[82vh] flex flex-col bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                    <div>
                        <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white">صندوق مزامنة الإدارة (الأوفلاين)</h3>
                        <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8]">عمليات الإدارة المحفوظة محلياً بانتظار الاتصال</p>
                    </div>
                    <button type="button" @click="outboxModalOpen = false" class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                <div class="flex-1 overflow-y-auto py-4 space-y-2.5">
                    <div x-show="outboxItems.length === 0" class="py-10 text-center space-y-2">
                        <div class="w-10 h-10 mx-auto rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] flex items-center justify-center">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5" />
                            </svg>
                        </div>
                        <div class="text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">لا توجد عمليات معلقة — كل التغييرات متزامنة مع السيرفر.</div>
                    </div>
    
                    <template x-for="item in outboxItems" :key="item.client_uuid">
                        <div class="rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#1C2434] dark:text-white" x-text="item.summary_label"></span>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="item.status === 'failed' ? 'bg-rose-100 dark:bg-rose-500/20 text-[#E11D48] dark:text-rose-300' : 'bg-amber-100 dark:bg-amber-500/20 text-[#D97706] dark:text-amber-300'"
                                    x-text="item.status === 'failed' ? 'فشل' : 'بانتظار المزامنة'"
                                ></span>
                            </div>
                            <div x-show="item.error_message" class="text-[11px] font-bold text-[#E11D48] dark:text-rose-300" x-text="item.error_message"></div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    x-show="item.status === 'failed'"
                                    @click="retryOutboxItem(item.client_uuid)"
                                    class="px-2.5 py-1 rounded-lg bg-[#059669] text-white text-[11px] font-bold"
                                >إعادة المحاولة</button>
                                <button
                                    type="button"
                                    @click="removeOutboxItem(item.client_uuid)"
                                    class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 text-[11px] font-bold"
                                >حذف</button>
                            </div>
                        </div>
                    </template>
                </div>
    
                <div class="pt-3 border-t border-[#E2E8F0] dark:border-[#2E3A47] flex items-center gap-2.5">
                    <button
                        type="button"
                        @click="syncNow(true)"
                        :disabled="syncing || !isOnline || outboxItems.length === 0"
                        class="admin-tap flex-1 h-10 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-50"
                    >
                        <span x-show="!syncing">مزامنة الكل الآن</span>
                        <span x-cloak x-show="syncing">جاري المزامنة...</span>
                    </button>
                    <button
                        type="button"
                        @click="outboxModalOpen = false"
                        class="h-10 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                    >إغلاق</button>
                </div>
            </div>
        </div>
    </template>

    {{-- Modal: Offline Invoice Quick-Preview Modal --}}
    <template x-if="selectedNotificationInvoice !== null">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="closeNotificationInvoicePreview()" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div
                x-show="selectedNotificationInvoice !== null"
                class="relative z-10 w-full sm:max-w-lg max-h-[88vh] flex flex-col bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl overflow-hidden"
            >
                {{-- Header --}}
                <div class="px-5 py-4 border-b border-[#E2E8F0] dark:border-[#2E3A47] flex items-start justify-between gap-3">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs font-extrabold text-[#64748B] dark:text-[#94A3B8]">تفاصيل الفاتورة</span>
                            <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white tabular-nums" dir="ltr" x-text="selectedNotificationInvoice ? selectedNotificationInvoice.invoice_number : ''"></h3>
                            <span
                                class="px-2 py-0.5 rounded-full text-[11px] font-extrabold"
                                :class="selectedNotificationInvoice && selectedNotificationInvoice.payment_type === 'cash'
                                    ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                                    : (selectedNotificationInvoice && selectedNotificationInvoice.payment_type === 'partial'
                                        ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300'
                                        : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300')"
                                x-text="selectedNotificationInvoice ? (selectedNotificationInvoice.payment_type === 'cash' ? 'نقدي' : (selectedNotificationInvoice.payment_type === 'partial' ? 'دفع جزئي' : 'آجل')) : ''"
                            ></span>
                            <span class="px-2 py-0.5 rounded-full bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] text-[10.5px] font-bold tabular-nums">
                                عدد الطباعات: <span x-text="selectedNotificationInvoice ? (selectedNotificationInvoice.print_count || 0) : 0">0</span>
                            </span>
                        </div>
                        <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums" x-text="selectedNotificationInvoice ? formatDateTime(selectedNotificationInvoice.issued_at) : ''"></div>
                    </div>
    
                    <button
                        type="button"
                        @click="closeNotificationInvoicePreview()"
                        class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center shrink-0"
                        aria-label="إغلاق"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                {{-- Body --}}
                <div class="flex-1 overflow-y-auto ta-thin-scroll p-5 space-y-4">
                    {{-- Store, Region, Distributor Strip --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 rounded-xl bg-[#F7F9FC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3 text-xs">
                        <div>
                            <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]">البقالة</div>
                            <div class="font-extrabold text-[#1C2434] dark:text-white truncate mt-0.5" x-text="selectedNotificationInvoice ? selectedNotificationInvoice.customer_name : ''"></div>
                        </div>
                        <div>
                            <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]">المنطقة</div>
                            <div class="font-bold text-[#1C2434] dark:text-slate-200 truncate mt-0.5" x-text="selectedNotificationInvoice && selectedNotificationInvoice.region_name ? selectedNotificationInvoice.region_name : '—'"></div>
                        </div>
                        <div>
                            <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]">الموزع</div>
                            <div class="font-bold text-[#1C2434] dark:text-slate-200 truncate mt-0.5" x-text="selectedNotificationInvoice ? selectedNotificationInvoice.distributor_name : ''"></div>
                        </div>
                    </div>
    
                    {{-- Items Table --}}
                    <div class="rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] overflow-hidden">
                        <table class="w-full text-right text-xs">
                            <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                                <tr>
                                    <th class="py-2.5 px-3 font-bold">الصنف</th>
                                    <th class="py-2.5 px-3 font-bold">الكمية</th>
                                    <th class="py-2.5 px-3 font-bold text-left">الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
                                <template x-for="(item, idx) in (selectedNotificationInvoice && selectedNotificationInvoice.items ? selectedNotificationInvoice.items : [])" :key="item.id || idx">
                                    <tr>
                                        <td class="py-2.5 px-3 font-bold text-[#1C2434] dark:text-white" x-text="item.product_name"></td>
                                        <td class="py-2.5 px-3 text-[#64748B] dark:text-slate-300 font-semibold tabular-nums" x-text="formatNotificationItemQty(item)"></td>
                                        <td class="py-2.5 px-3 font-extrabold text-[#1C2434] dark:text-white tabular-nums text-left whitespace-nowrap" x-text="formatMoney(item.line_total) + ' ' + currencySymbol(selectedNotificationInvoice ? (selectedNotificationInvoice.account_currency_code || selectedNotificationInvoice.currency_code || 'SAR') : 'SAR')"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
    
                    {{-- Optional Notes --}}
                    <div
                        x-show="selectedNotificationInvoice && selectedNotificationInvoice.notes"
                        class="rounded-xl bg-amber-50/70 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 px-3.5 py-2.5 text-xs text-[#1C2434] dark:text-amber-200"
                    >
                        <span class="font-extrabold">ملاحظات: </span>
                        <span x-text="selectedNotificationInvoice ? selectedNotificationInvoice.notes : ''"></span>
                    </div>
                </div>
    
                {{-- Financial Footer --}}
                <div class="px-5 py-4 bg-[#F7F9FC] dark:bg-[#1A222C] border-t border-[#E2E8F0] dark:border-[#2E3A47] space-y-3">
                    <div class="grid grid-cols-3 gap-2 text-center tabular-nums">
                        <div class="rounded-lg bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2">
                            <div class="text-[10px] font-bold text-[#64748B] dark:text-[#94A3B8]">الإجمالي</div>
                            <div class="text-xs sm:text-sm font-extrabold text-[#1C2434] dark:text-white mt-0.5" x-text="formatMoney(selectedNotificationInvoice ? (selectedNotificationInvoice.grand_total_original != null ? selectedNotificationInvoice.grand_total_original : selectedNotificationInvoice.total_amount) : 0) + ' ' + currencySymbol(selectedNotificationInvoice ? (selectedNotificationInvoice.account_currency_code || selectedNotificationInvoice.currency_code || 'SAR') : 'SAR')"></div>
                        </div>
                        <div class="rounded-lg bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2">
                            <div class="text-[10px] font-bold text-[#64748B] dark:text-[#94A3B8]">المدفوع</div>
                            <div class="text-xs sm:text-sm font-extrabold text-[#059669] dark:text-[#10B981] mt-0.5" x-text="formatMoney(selectedNotificationInvoice ? (selectedNotificationInvoice.paid_amount_original != null ? selectedNotificationInvoice.paid_amount_original : selectedNotificationInvoice.paid_amount) : 0) + ' ' + currencySymbol(selectedNotificationInvoice ? (selectedNotificationInvoice.account_currency_code || selectedNotificationInvoice.currency_code || 'SAR') : 'SAR')"></div>
                        </div>
                        <div class="rounded-lg bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2">
                            <div class="text-[10px] font-bold text-[#64748B] dark:text-[#94A3B8]">المتبقي (عليه)</div>
                            <div
                                class="text-xs sm:text-sm font-extrabold mt-0.5"
                                :class="selectedNotificationInvoice && Number(selectedNotificationInvoice.remaining_amount) > 0
                                    ? 'text-[#E11D48] dark:text-rose-400'
                                    : 'text-[#059669] dark:text-[#10B981]'"
                                x-text="formatMoney(selectedNotificationInvoice ? (selectedNotificationInvoice.remaining_amount_original != null ? selectedNotificationInvoice.remaining_amount_original : selectedNotificationInvoice.remaining_amount) : 0) + ' ' + currencySymbol(selectedNotificationInvoice ? (selectedNotificationInvoice.account_currency_code || selectedNotificationInvoice.currency_code || 'SAR') : 'SAR')"
                            ></div>
                        </div>
                    </div>
    
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="triggerAdminPrint('invoice', selectedNotificationInvoice)"
                            class="admin-tap flex-1 h-10 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold inline-flex items-center justify-center gap-1.5"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                            </svg>
                            <span>طباعة رسمية (A4)</span>
                        </button>
                        <button
                            type="button"
                            @click="closeNotificationInvoicePreview()"
                            class="admin-tap h-10 px-5 rounded-xl bg-[#1C2434] hover:bg-[#333A48] dark:bg-[#313D4A] text-white text-xs font-extrabold"
                        >إغلاق</button>
                    </div>
                </div>
            </div>
        </div>
    </template>

    {{-- Modal: Create / Edit Product & Pricing --}}
    <template x-if="productModalOpen">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="productModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full sm:max-w-lg max-h-[90vh] overflow-y-auto ta-thin-scroll bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                    <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white" x-text="productForm.id ? 'تعديل المنتج والأسعار' : 'إضافة منتج جديد'"></h3>
                    <button type="button" @click="productModalOpen = false" class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                <div x-show="productFormError !== ''" class="rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300" x-text="productFormError"></div>
    
                <form @submit.prevent="submitSaveProduct()" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1 sm:col-span-2">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">اسم المنتج</label>
                            <input
                                type="text"
                                x-model="productForm.name"
                                required
                                placeholder="مثال: بسكويت أولكر بالشوكولاتة"
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                        </div>
    
                        <div class="space-y-1">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">رمز الصنف (SKU)</label>
                            <input
                                type="text"
                                x-model="productForm.sku"
                                dir="ltr"
                                placeholder="JWS-BSC-003"
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-xs font-bold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                        </div>
    
                        <div class="space-y-1">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">التصنيف</label>
                            <select
                                x-model="productForm.category_id"
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                                <template x-for="cat in categories" :key="cat.id">
                                    <option :value="String(cat.id)" x-text="cat.name"></option>
                                </template>
                            </select>
                        </div>
    
                        <div class="sm:col-span-2 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">عملة تسعير المنتج</label>
                                <span x-show="productForm.units_per_carton_locked" class="text-[10px] font-extrabold text-[#D97706] dark:text-amber-300">مقفل</span>
                            </div>
                            <select
                                x-model="productForm.currency_code"
                                :disabled="productForm.units_per_carton_locked"
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669] disabled:opacity-60 disabled:cursor-not-allowed"
                            >
                                <template x-for="cur in activeCurrenciesList" :key="'pcur-' + cur.code">
                                    <option :value="cur.code" x-text="cur.name_ar + ' (' + cur.code + ' - ' + currencySymbol(cur.code) + ')'"></option>
                                </template>
                            </select>
                            <p x-show="productForm.units_per_carton_locked" class="text-[10.5px] font-bold text-[#64748B] dark:text-[#94A3B8]">
                                مقفل لحماية دقة المخزون والعمليات السابقة
                            </p>
                        </div>
    
                        <div class="sm:col-span-2 rounded-xl bg-[#F7F9FC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">مسمى الوحدة الكبرى</label>
                                <span class="text-[10.5px] font-semibold text-[#64748B] dark:text-[#94A3B8]">تظهر في الفواتير والجرد والموزع</span>
                            </div>
                            <input
                                type="text"
                                x-model="productForm.major_unit_name"
                                @input="syncMajorUnitName()"
                                required
                                maxlength="50"
                                placeholder="كرتون"
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-white dark:bg-[#24303F] px-3.5 text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                <template x-for="preset in ['كرتون', 'كيس', 'قطمة', 'شدة', 'ربطة', 'صندوق', 'دبة', 'جالون', 'درزن']" :key="'mu-' + preset">
                                    <button
                                        type="button"
                                        @click="setProductMajorUnit(preset)"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition"
                                        :class="productMajorUnit === preset
                                            ? 'bg-[#059669] border-[#059669] text-white'
                                            : 'bg-white dark:bg-[#24303F] border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-slate-300 hover:border-[#059669]'"
                                        x-text="preset"
                                    ></button>
                                </template>
                            </div>
                        </div>
    
                        <div class="sm:col-span-2 rounded-xl bg-[#F7F9FC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] px-3.5 py-2.5">
                            <label class="flex items-center justify-between gap-2.5 cursor-pointer select-none">
                                <div>
                                    <div class="text-xs font-extrabold text-[#1C2434] dark:text-white" x-text="'يُباع بالـ' + productMajorUnit + ' فقط (بدون تجزئة)'"></div>
                                    <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]" x-text="'إخفاء حقول الوحدة الصغرى والبيع بـ' + productMajorUnit + ' فقط لدى الموزعين'"></div>
                                </div>
                                <input
                                    type="checkbox"
                                    x-model="productForm.is_carton_only"
                                    @change="toggleProductCartonOnly()"
                                    class="w-4 h-4 rounded text-[#059669]"
                                >
                            </label>
                            <div
                                x-show="productForm.is_carton_only && productForm.units_per_carton_locked"
                                class="mt-2 rounded-lg bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 px-2.5 py-1.5 text-[11px] font-bold text-[#D97706] dark:text-amber-300"
                            >
                                سيتم حفظ معامل التحويل الأصلي كما هو للحفاظ على دقة المخزون والعمليات السابقة
                            </div>
                        </div>
    
                        <div x-show="!productForm.is_carton_only || productForm.units_per_carton_locked" class="space-y-1">
                            <div class="flex items-center justify-between gap-1">
                                <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'الوحدات في ' + productMajorUnit"></label>
                                <span x-show="productForm.units_per_carton_locked" class="text-[10px] font-extrabold text-[#D97706] dark:text-amber-300">مقفل</span>
                            </div>
                            <input
                                type="number"
                                min="1"
                                step="1"
                                inputmode="numeric"
                                x-model="productForm.units_per_carton"
                                :disabled="productForm.units_per_carton_locked"
                                :required="!productForm.is_carton_only"
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669] disabled:opacity-60 disabled:cursor-not-allowed"
                            >
                            <p x-show="productForm.units_per_carton_locked" class="text-[10.5px] font-bold text-[#64748B] dark:text-[#94A3B8]">
                                مقفل لحماية دقة المخزون والعمليات السابقة
                            </p>
                        </div>
    
                        <div x-show="!productForm.is_carton_only" class="space-y-1">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">مسمى الوحدة الصغرى</label>
                            <input
                                type="text"
                                x-model="productForm.small_unit_name"
                                placeholder="باكت"
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                        </div>
    
                        <div class="space-y-1" :class="productForm.is_carton_only && !productForm.units_per_carton_locked ? 'sm:col-span-2' : ''">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'سعر ' + productMajorUnit + ' (' + currencySymbol(productForm.currency_code) + ')'"></label>
                            <input
                                type="number"
                                min="1"
                                step="any"
                                inputmode="decimal"
                                x-model="productForm.carton_price"
                                @input="syncCartonOnlyPrice()"
                                required
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                        </div>
    
                        <div x-show="!productForm.is_carton_only" class="space-y-1">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'سعر الوحدة الصغرى (' + currencySymbol(productForm.currency_code) + ')'"></label>
                            <input
                                type="number"
                                min="1"
                                step="any"
                                inputmode="decimal"
                                x-model="productForm.small_unit_price"
                                :required="!productForm.is_carton_only"
                                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                        </div>
                    </div>
    
                    {{-- Optional Clearance Discount Controls --}}
                    <div class="rounded-xl bg-[#F7F9FC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3.5 space-y-3">
                        <label class="flex items-center justify-between gap-2 cursor-pointer select-none">
                            <div>
                                <div class="text-xs font-extrabold text-[#1C2434] dark:text-white" x-text="'تفعيل سعر تصفية عام للـ' + productMajorUnit + ' (خصم عاجل)'"></div>
                                <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]" x-text="'يسمح للموزع ببيع وحدات ' + productMajorUnit + ' بسعر التصفية المخفّض'"></div>
                            </div>
                            <input type="checkbox" x-model="productForm.has_clearance" class="w-4 h-4 rounded text-[#059669]">
                        </label>
    
                        <div x-show="productForm.has_clearance" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                            <div class="space-y-1">
                                <label class="block text-[11px] font-bold text-[#1C2434] dark:text-slate-200" x-text="'سعر التصفية للـ' + productMajorUnit + ' (' + currencySymbol(productForm.currency_code) + ')'"></label>
                                <input
                                    type="number"
                                    min="1"
                                    step="any"
                                    inputmode="decimal"
                                    x-model="productForm.clearance_carton_price"
                                    placeholder="مثال: 3500"
                                    class="w-full h-9 rounded-lg border border-[#E2E8F0] dark:border-[#2E3A47] bg-white dark:bg-[#24303F] px-3 text-xs font-extrabold tabular-nums"
                                >
                            </div>
                            <div class="space-y-1">
                                <label class="block text-[11px] font-bold text-[#1C2434] dark:text-slate-200" x-text="'سقف ' + productMajorUnit + ' للعرض'"></label>
                                <input
                                    type="number"
                                    min="1"
                                    step="1"
                                    inputmode="numeric"
                                    x-model="productForm.clearance_max_cartons"
                                    placeholder="10"
                                    class="w-full h-9 rounded-lg border border-[#E2E8F0] dark:border-[#2E3A47] bg-white dark:bg-[#24303F] px-3 text-xs font-extrabold tabular-nums"
                                >
                            </div>
                        </div>
                    </div>
    
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" x-model="productForm.is_active" class="w-4 h-4 rounded text-[#059669]">
                        <span class="text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">المنتج مفعّل ومتاح للبيع لدى الموزعين</span>
                    </label>
    
                    <div class="flex items-center gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                        <button
                            type="submit"
                            :disabled="productSubmitting"
                            class="admin-tap flex-1 h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-60"
                            x-text="productSubmitting ? 'جاري الحفظ...' : (productForm.id ? 'حفظ التعديلات' : 'إضافة المنتج')"
                        ></button>
                        <button
                            type="button"
                            @click="productModalOpen = false"
                            class="h-11 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                        >إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- Modal: Edit Currency Exchange Rate --}}
    <template x-if="currencyModalOpen">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="currencyModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full sm:max-w-md bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                    <div>
                        <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white">
                            تحديث سعر الصرف (<span dir="ltr" x-text="currencyForm.code"></span>)
                        </h3>
                        <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8]" x-text="currencyForm.name_ar"></p>
                    </div>
                    <button type="button" @click="currencyModalOpen = false" class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                <div x-show="currencyFormError !== ''" class="rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300" x-text="currencyFormError"></div>
    
                <form @submit.prevent="submitSaveCurrency()" class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">
                            القيمة بالريال اليمني مقابل 1 <span dir="ltr" x-text="currencyForm.code"></span>
                        </label>
                        <input
                            type="number"
                            step="0.0001"
                            min="0.01"
                            inputmode="decimal"
                            x-model="currencyForm.exchange_rate"
                            required
                            class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-base font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>
    
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" x-model="currencyForm.is_active" class="w-4 h-4 rounded text-[#059669]">
                        <span class="text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">العملة مفعّلة للمعاملات الميدانية</span>
                    </label>
    
                    <div class="flex items-center gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                        <button
                            type="submit"
                            :disabled="currencySubmitting"
                            class="admin-tap flex-1 h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-60"
                            x-text="currencySubmitting ? 'جاري التحديث...' : 'اعتماد سعر الصرف'"
                        ></button>
                        <button
                            type="button"
                            @click="currencyModalOpen = false"
                            class="h-11 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                        >إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- Modal: Open New Settlement Cycle (Online + Offline) --}}
    <template x-if="openCycleModalOpen">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="openCycleModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full sm:max-w-md bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                    <div>
                        <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white">فتح دورة تصفية جديدة لموزع</h3>
                        <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8]">يمكّن الموزع من استلام العُهد وإصدار الفواتير</p>
                    </div>
                    <button type="button" @click="openCycleModalOpen = false" class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                <div x-show="openCycleFormError !== ''" class="rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300" x-text="openCycleFormError"></div>
    
                <div x-show="eligibleDistributorsForNewCycle.length === 0" class="py-6 text-center space-y-2">
                    <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">جميع الموزعين النشطين لديهم دورات مفتوحة حالياً</div>
                    <p class="text-xs text-[#64748B] dark:text-[#94A3B8]">قم بتصفية وإغلاق الدورة القائمة أولاً أو تفعيل حساب موزع آخر.</p>
                </div>
    
                <form x-show="eligibleDistributorsForNewCycle.length > 0" @submit.prevent="submitOpenCycle()" class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">الموزع الميداني</label>
                        <select
                            x-model="openCycleForm.distributor_id"
                            @change="openCycleFormError = ''"
                            required
                            class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                            <option value="">اختر الموزع...</option>
                            <template x-for="d in eligibleDistributorsForNewCycle" :key="d.id">
                                <option :value="String(d.id)" x-text="d.name + ' (' + (d.phone_local || d.phone) + ')' + (distributorHasActiveRoute(d) ? '' : ' — بدون خط سير')"></option>
                            </template>
                        </select>
                    </div>
    
                    <div
                        x-cloak
                        x-show="openCycleDistributorMissingRoute"
                        class="rounded-xl bg-amber-50 dark:bg-amber-500/15 border border-amber-300 dark:border-amber-500/35 px-3.5 py-2.5 text-xs space-y-1.5"
                    >
                        <div class="font-extrabold text-[#D97706] dark:text-amber-300">
                            لا يمكن فتح دورة لهذا الموزع قبل تعيين خط سير (منطقة) له أولاً.
                        </div>
                        <button
                            type="button"
                            x-show="selectedOpenCycleDistributor"
                            @click="var targetDist = selectedOpenCycleDistributor; openCycleModalOpen = false; if (activeTab === 'distributor-profile') { openEditDistributorModal(targetDist); } else { openDistributorProfile(targetDist); }"
                            class="font-extrabold text-[#1C2434] dark:text-white underline hover:text-[#059669] dark:hover:text-[#10B981]"
                        >تعيين خط السير من ملف الموزع ←</button>
                    </div>
    
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">ملاحظات (اختياري)</label>
                        <textarea
                            rows="2"
                            x-model="openCycleForm.notes"
                            placeholder="مثال: بداية وردية المكلا وفوه"
                            class="w-full rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 py-2.5 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        ></textarea>
                    </div>
    
                    <div class="flex items-center gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                        <button
                            type="submit"
                            :disabled="openCycleSubmitting || openCycleDistributorMissingRoute"
                            class="admin-tap flex-1 h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-50"
                            x-text="openCycleSubmitting ? 'جاري الفتح...' : 'فتح الدورة الآن'"
                        ></button>
                        <button
                            type="button"
                            @click="openCycleModalOpen = false"
                            class="h-11 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                        >إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- Modal: Distributor-Specific Clearance Price (Van Stock Only, Online-Only) --}}
    <template x-if="distributorClearanceModalOpen">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="distributorClearanceModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full sm:max-w-md bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                    <div>
                        <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white">تخصيص سعر تصفية للموزع</h3>
                        <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8]" x-text="(distributorProfileData && distributorProfileData.distributor ? distributorProfileData.distributor.name : '') + (distributorClearanceTargetStock ? ' — ' + distributorClearanceTargetStock.product_name : '')"></p>
                    </div>
                    <button type="button" @click="distributorClearanceModalOpen = false" class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                <div x-show="!isOnline" class="rounded-xl bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/30 px-3.5 py-2.5 text-xs font-extrabold text-[#D97706] dark:text-amber-300">
                    تخصيص أو تعديل أسعار التصفية الخاصة يتطلب اتصالاً مباشراً بالإنترنت.
                </div>
    
                <div x-show="distributorClearanceError !== ''" class="rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300" x-text="distributorClearanceError"></div>
    
                <div x-show="distributorClearanceTargetStock" class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs tabular-nums">
                    <div>
                        <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]">السعر الأساسي</div>
                        <div class="font-extrabold text-[#1C2434] dark:text-white mt-0.5" x-text="formatMoney(distributorClearanceTargetStock ? distributorClearanceTargetStock.standard_carton_price : 0) + ' ' + currencySymbol(distributorClearanceTargetStock ? (distributorClearanceTargetStock.currency_code || 'SAR') : 'SAR') + ' / ' + (distributorClearanceTargetStock ? distributorClearanceTargetStock.major_unit_name : 'كرتون')"></div>
                        <div
                            x-show="distributorClearanceTargetStock && !distributorClearanceTargetStock.is_carton_only"
                            class="text-[10.5px] font-bold text-[#64748B] dark:text-[#94A3B8] mt-0.5"
                            x-text="distributorClearanceTargetStock && !distributorClearanceTargetStock.is_carton_only ? (formatMoney(distributorClearanceTargetStock.standard_unit_price) + ' ' + currencySymbol(distributorClearanceTargetStock.currency_code || 'SAR') + ' / ' + distributorClearanceTargetStock.small_unit_name + ' • السعة ' + distributorClearanceTargetStock.units_per_carton) : ''"
                        ></div>
                    </div>
                    <div>
                        <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]">المتاح بالسيارة</div>
                        <div
                            class="font-extrabold text-[#059669] dark:text-[#10B981] mt-0.5"
                            x-text="distributorClearanceTargetStock ? (distributorClearanceTargetStock.is_carton_only ? (distributorClearanceTargetStock.available_cartons + ' ' + distributorClearanceTargetStock.major_unit_name) : (distributorClearanceTargetStock.available_cartons + ' ' + distributorClearanceTargetStock.major_unit_name + ' و ' + distributorClearanceTargetStock.available_units + ' ' + distributorClearanceTargetStock.small_unit_name)) : '0'"
                        ></div>
                        <div
                            x-show="distributorClearanceTargetStock && distributorClearanceTargetStock.active_clearance && Number(distributorClearanceTargetStock.active_clearance.used_base_units || 0) > 0"
                            class="text-[10.5px] font-bold text-[#D97706] dark:text-amber-300 mt-0.5"
                            x-text="distributorClearanceTargetStock && distributorClearanceTargetStock.active_clearance ? ('المُستهلك من العرض الحالي: ' + formatAdminClearanceQuota(Math.floor(Number(distributorClearanceTargetStock.active_clearance.used_base_units || 0) / Math.max(1, Number(distributorClearanceTargetStock.units_per_carton || 1))), Number(distributorClearanceTargetStock.active_clearance.used_base_units || 0) % Math.max(1, Number(distributorClearanceTargetStock.units_per_carton || 1)), distributorClearanceTargetStock.major_unit_name, distributorClearanceTargetStock.small_unit_name, distributorClearanceTargetStock.is_carton_only)) : ''"
                        ></div>
                    </div>
                </div>
    
                <form @submit.prevent="submitDistributorClearance()" class="space-y-3.5">
                    {{-- Carton-Only Product Form --}}
                    <template x-if="!distributorClearanceTargetStock || distributorClearanceTargetStock.is_carton_only">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'سعر التصفية (' + currencySymbol(distributorClearanceTargetStock ? (distributorClearanceTargetStock.currency_code || 'SAR') : 'SAR') + ' / ' + (distributorClearanceTargetStock ? distributorClearanceTargetStock.major_unit_name : 'كرتون') + ')'"></label>
                                <input
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    inputmode="decimal"
                                    x-model="distributorClearanceForm.clearance_price"
                                    placeholder="0.00"
                                    class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                                >
                            </div>
    
                            <div class="space-y-1">
                                <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'سقف الكمية (' + (distributorClearanceTargetStock ? distributorClearanceTargetStock.major_unit_name : 'كرتون') + ')'"></label>
                                <input
                                    type="number"
                                    min="1"
                                    :max="distributorClearanceTargetStock ? Math.max(1, Number(distributorClearanceTargetStock.available_cartons || 1)) : 1"
                                    step="1"
                                    inputmode="numeric"
                                    x-model="distributorClearanceForm.max_cartons"
                                    class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                                >
                            </div>
                        </div>
                    </template>
    
                    {{-- Dual-Unit Product Form (Cartons + Small Units / Packets) --}}
                    <template x-if="distributorClearanceTargetStock && !distributorClearanceTargetStock.is_carton_only">
                        <div class="space-y-3.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1">
                                    <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'سعر تصفية ' + distributorClearanceTargetStock.major_unit_name + ' (' + currencySymbol(distributorClearanceTargetStock.currency_code || 'SAR') + ')'"></label>
                                    <input
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        inputmode="decimal"
                                        x-ref="clearanceCartonPriceInput"
                                        :value="distributorClearanceForm.clearance_price"
                                        @input="onClearanceCartonPriceInput($event.target.value)"
                                        placeholder="0.00"
                                        class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                                    >
                                </div>
    
                                <div class="space-y-1">
                                    <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'سعر تصفية ' + distributorClearanceTargetStock.small_unit_name + ' (' + currencySymbol(distributorClearanceTargetStock.currency_code || 'SAR') + ')'"></label>
                                    <input
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        inputmode="decimal"
                                        x-ref="clearanceUnitPriceInput"
                                        :value="distributorClearanceForm.clearance_unit_price"
                                        @input="onClearanceUnitPriceInput($event.target.value)"
                                        placeholder="0.00"
                                        :class="Number(distributorClearanceTargetStock.available_cartons || 0) === 0 ? 'border-amber-400 ring-1 ring-amber-400/50 dark:border-amber-400' : 'border-[#E2E8F0] dark:border-[#2E3A47]'"
                                        class="w-full h-10 rounded-xl border bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                                    >
                                </div>
                            </div>
    
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">الحد الأقصى للكمية</label>
                                    <button
                                        type="button"
                                        @click="fillFullAvailableClearanceQuota()"
                                        class="admin-tap px-2.5 h-7 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] hover:bg-[#E2E8F0] dark:hover:bg-[#3D4B5A] text-[10.5px] font-extrabold text-[#059669] dark:text-[#10B981] transition"
                                    >كامل المخزون المتاح</button>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="space-y-1">
                                        <label class="block text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="distributorClearanceTargetStock.major_unit_name"></label>
                                        <input
                                            type="number"
                                            min="0"
                                            step="1"
                                            inputmode="numeric"
                                            x-model="distributorClearanceForm.max_cartons"
                                            class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                                        >
                                    </div>
                                    <div class="space-y-1">
                                        <label class="block text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="distributorClearanceTargetStock.small_unit_name"></label>
                                        <input
                                            type="number"
                                            min="0"
                                            step="1"
                                            inputmode="numeric"
                                            x-model="distributorClearanceForm.max_units"
                                            class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
    
                    <div class="space-y-1">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">السبب / الملاحظة (اختياري)</label>
                        <input
                            type="text"
                            maxlength="255"
                            x-model="distributorClearanceForm.reason"
                            placeholder="مثال: قرب انتهاء الصلاحية أو عبوات تالفة خارجياً"
                            class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>
    
                    <div class="flex items-center gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                        <button
                            type="submit"
                            :disabled="distributorClearanceSubmitting || !isOnline"
                            class="admin-tap flex-1 h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-50"
                            x-text="distributorClearanceSubmitting ? 'جاري الحفظ...' : 'اعتماد سعر التصفية للموزع'"
                        ></button>
                        <button
                            type="button"
                            @click="distributorClearanceModalOpen = false"
                            class="h-11 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                        >إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- Modal: Paper Invoice Photo Lightbox --}}
    <template x-if="photoLightboxOpen">
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div @click="closePhotoLightbox()" class="fixed inset-0 bg-slate-950/85 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full max-w-2xl bg-[#1C2434] rounded-2xl border border-[#2E3A47] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                <div class="px-4 py-3 border-b border-[#2E3A47] flex items-center justify-between text-white">
                    <span class="text-xs font-extrabold" x-text="photoLightboxTitle">صورة الفاتورة الورقية</span>
                    <button type="button" @click="closePhotoLightbox()" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="p-4 flex items-center justify-center min-h-[260px] overflow-auto">
                    <div x-show="loadingPhoto" class="text-xs font-bold text-slate-300">جاري تحميل الصورة...</div>
                    <div x-show="!loadingPhoto && photoLightboxError !== ''" class="text-xs font-extrabold text-rose-300 text-center" x-text="photoLightboxError"></div>
                    <img x-show="!loadingPhoto && photoLightboxUrl !== ''" :src="photoLightboxUrl" alt="صورة الفاتورة الورقية" class="max-h-[72vh] w-auto rounded-lg object-contain">
                </div>
            </div>
        </div>
    </template>

    {{-- Modal: Create / Edit Customer (Online + Offline) --}}
    <template x-if="customerModalOpen">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="customerModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full sm:max-w-lg max-h-[90vh] flex flex-col bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47] shrink-0">
                    <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white" x-text="customerForm.id ? 'تعديل بيانات البقالة' : 'إضافة بقالة جديدة'"></h3>
                    <button type="button" @click="customerModalOpen = false" class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                <div x-show="customerFormError !== ''" class="mt-3 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300 shrink-0" x-text="customerFormError"></div>
    
                <form @submit.prevent="submitSaveCustomer()" class="flex-1 overflow-y-auto py-4 space-y-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">اسم البقالة / العميل</label>
                        <input
                            type="text"
                            x-model="customerForm.name"
                            required
                            placeholder="مثال: بقالة البركة، سوبرماركت النخبة"
                            class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>
    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">المنطقة / خط السير</label>
                            <select
                                x-model="customerForm.region_id"
                                required
                                class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                                <option value="">اختر المنطقة...</option>
                                <template x-for="reg in regions" :key="reg.id">
                                    <option :value="String(reg.id)" x-text="reg.name"></option>
                                </template>
                            </select>
                        </div>
    
                        <div class="space-y-1.5">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">رقم الهاتف (9 أرقام يمنية — اختياري)</label>
                            <input
                                type="tel"
                                inputmode="numeric"
                                dir="ltr"
                                x-model="customerForm.phone_local"
                                placeholder="771234567"
                                class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-bold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                        </div>
                    </div>
    
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">العنوان التفصيلي (اختياري)</label>
                        <input
                            type="text"
                            x-model="customerForm.address"
                            placeholder="الشارع أو المعلم القريب"
                            class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>
    
                    <div x-show="!customerForm.id" class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">رصيد افتتاحي مدين سابق (ر.ي — اختياري)</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            inputmode="decimal"
                            x-model="customerForm.opening_balance"
                            placeholder="0"
                            class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                        <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8]">يُقيد تلقائياً كحركة رصيد افتتاحي في كشف حساب البقالة.</p>
                    </div>
    
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" x-model="customerForm.is_active" class="w-4 h-4 rounded text-[#059669]">
                        <span class="text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">البقالة مفعّلة للمبيعات والتسديد</span>
                    </label>
    
                    <div class="flex items-center gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                        <button
                            type="submit"
                            :disabled="customerSubmitting"
                            class="admin-tap flex-1 h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-60"
                            x-text="customerSubmitting ? 'جاري الحفظ...' : (customerForm.id ? 'حفظ التعديلات' : 'إضافة البقالة')"
                        ></button>
                        <button
                            type="button"
                            @click="customerModalOpen = false"
                            class="h-11 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                        >إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- Modal: Open Extra Currency Ledger Account for Customer (Online-Only) --}}
    <template x-if="openAccountModalOpen">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="openAccountModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full sm:max-w-md bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                    <div>
                        <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white">فتح دفتر عملة إضافية</h3>
                        <p class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8]" x-text="statementCustomer ? statementCustomer.name : ''"></p>
                    </div>
                    <button type="button" @click="openAccountModalOpen = false" class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                <div x-show="openAccountError !== ''" class="rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300" x-text="openAccountError"></div>
    
                <form @submit.prevent="submitOpenCustomerAccount()" class="space-y-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">العملة المطلوبة</label>
                        <select
                            x-model="openAccountForm.currency_code"
                            class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                            <template x-for="cur in availableCurrenciesToOpenForCustomer" :key="'oacc-' + cur.code">
                                <option :value="cur.code" x-text="cur.name_ar + ' (' + cur.code + ' - ' + currencySymbol(cur.code) + ')'"></option>
                            </template>
                        </select>
                    </div>
    
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">الرصيد الافتتاحي (<span x-text="currencySymbol(openAccountForm.currency_code)"></span> — اختياري)</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            inputmode="decimal"
                            x-model="openAccountForm.opening_balance"
                            placeholder="0.00"
                            class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>
    
                    <div class="flex items-center gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                        <button
                            type="submit"
                            :disabled="openAccountSubmitting || !isOnline || availableCurrenciesToOpenForCustomer.length === 0"
                            class="admin-tap flex-1 h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-50"
                            x-text="openAccountSubmitting ? 'جاري فتح الدفتر...' : 'فتح دفتر العملة الآن'"
                        ></button>
                        <button
                            type="button"
                            @click="openAccountModalOpen = false"
                            class="h-11 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                        >إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- Modal: Direct Office Payment (Strictly Online-Only) --}}
    <template x-if="officePaymentModalOpen">
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="officePaymentModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div class="relative z-10 w-full sm:max-w-md bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                    <div>
                        <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white">تسديد مباشر في الإدارة</h3>
                        <p class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8]" x-text="officePaymentTarget ? officePaymentTarget.name : ''"></p>
                    </div>
                    <button type="button" @click="officePaymentModalOpen = false" class="w-8 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
    
                <div x-show="!isOnline" class="rounded-xl bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/30 px-3.5 py-2.5 text-xs font-extrabold text-[#D97706] dark:text-amber-300">
                    التسديد المباشر في الإدارة يتطلب اتصالاً مباشراً بالإنترنت — لا يُسمح بحفظ السند أوفلاين لضمان مطابقة الرصيد اللحظية.
                </div>
    
                {{-- Target Account Selector --}}
                <div x-show="officePaymentCustomerAccounts.length > 0" class="space-y-1.5">
                    <div class="text-[11px] font-extrabold text-[#64748B] dark:text-[#94A3B8]">الحساب المستهدف بالتسديد:</div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="acc in officePaymentCustomerAccounts" :key="'op-acc-' + (acc.id || acc.currency_code)">
                            <button
                                type="button"
                                @click="selectOfficePaymentAccount(acc)"
                                class="px-3 py-1.5 rounded-xl border text-xs font-extrabold flex items-center gap-1.5 transition"
                                :class="officePaymentAccountCurrency === String(acc.currency_code).toUpperCase()
                                    ? 'bg-[#059669] border-[#059669] text-white'
                                    : 'bg-[#F8FAFC] dark:bg-[#1A222C] border-[#E2E8F0] dark:border-[#2E3A47] text-[#1C2434] dark:text-slate-200'"
                            >
                                <span x-text="acc.currency_code === 'SAR' ? 'دفتر السعودي' : (acc.currency_code === 'YER' ? 'دفتر اليمني' : 'دفتر ' + acc.currency_code)"></span>
                                <span class="tabular-nums opacity-90" x-text="formatBalanceLabel(acc.current_balance, acc.currency_code)"></span>
                            </button>
                        </template>
                    </div>
                </div>
    
                <div x-show="officePaymentError !== ''" class="rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300" x-text="officePaymentError"></div>
    
                <form @submit.prevent="submitOfficePayment()" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-7 space-y-1.5">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">العملة المستلمة</label>
                            <select
                                x-model="officePaymentForm.currency_code"
                                @change="onOfficePaidCurrencyChanged()"
                                class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pe-8 ps-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                                <template x-for="cur in activeCurrenciesList" :key="cur.code">
                                    <option :value="cur.code" x-text="cur.name_ar + ' (' + cur.code + ') — صرف: ' + formatExchangeRate(cur.exchange_rate)"></option>
                                </template>
                            </select>
                        </div>
    
                        <div class="sm:col-span-5 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">المبلغ المستلم</label>
                                <button
                                    type="button"
                                    x-show="selectedOfficePaymentAccount && Number(selectedOfficePaymentAccount.current_balance) > 0.009"
                                    @click="fillFullOfficePayment()"
                                    class="text-[10.5px] font-extrabold text-[#059669] dark:text-[#10B981] hover:underline"
                                >سداد كامل</button>
                            </div>
                            <input
                                type="number"
                                step="0.01"
                                min="0.01"
                                inputmode="decimal"
                                x-model="officePaymentForm.amount"
                                required
                                placeholder="0.00"
                                class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-base font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                            >
                        </div>
                    </div>
    
                    <label
                        x-cloak
                        x-show="officePaymentCanFullSettleInYer"
                        class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-bold cursor-pointer"
                    >
                        <span>تسوية كاملة للحساب بتقريب 100 ر.ي (<span x-text="formatMoney(officePaymentFullYerRoundedAmount)"></span> ر.ي)</span>
                        <input
                            type="checkbox"
                            x-model="officePaymentForm.is_full_settlement"
                            @change="if(officePaymentForm.is_full_settlement){ officePaymentForm.amount = officePaymentFullYerRoundedAmount; }"
                            class="w-4 h-4 rounded text-[#059669]"
                        >
                    </label>
    
                    <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 p-3 space-y-1.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-[#64748B] dark:text-slate-300" x-text="'المخصوم من حساب (' + officePaymentAccountCurrency + '):'"></span>
                            <span class="font-extrabold text-[#059669] dark:text-[#10B981] tabular-nums">
                                <span x-text="formatMoney(officePaymentAccountAmount)">0</span> <span x-text="currencySymbol(officePaymentAccountCurrency)"></span>
                            </span>
                        </div>
                        <div x-show="officePaymentIsCrossCurrency && Number(officePaymentForm.amount) > 0" class="text-[11px] font-extrabold text-[#1C2434] dark:text-slate-200" x-text="officePaymentReceiptPreview"></div>
                        <div x-show="selectedOfficePaymentAccount" class="flex items-center justify-between">
                            <span class="font-bold text-[#64748B] dark:text-slate-300">الرصيد المتوقع في الحساب بعد التسديد:</span>
                            <span
                                class="font-extrabold tabular-nums"
                                x-text="formatBalanceLabel((Number(selectedOfficePaymentAccount ? selectedOfficePaymentAccount.current_balance : 0) || 0) - officePaymentAccountAmount, officePaymentAccountCurrency)"
                            ></span>
                        </div>
                    </div>
    
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">ملاحظات السند (اختياري)</label>
                        <textarea
                            rows="2"
                            x-model="officePaymentForm.notes"
                            placeholder="مثال: سداد نقدي في مقر الشركة أو إيداع حساب..."
                            class="w-full rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 py-2.5 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        ></textarea>
                    </div>
    
                    <div class="flex items-center gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                        <button
                            type="submit"
                            :disabled="officePaymentSubmitting || !isOnline"
                            class="admin-tap flex-1 h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-50"
                            x-text="officePaymentSubmitting ? 'جاري تسجيل السند...' : 'اعتماد سند التسديد المباشر'"
                        ></button>
                        <button
                            type="button"
                            @click="officePaymentModalOpen = false"
                            class="h-11 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                        >إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- Modal: Official Invoice / Payment Archive Detail Modal --}}
    <template x-if="archiveDetailModalOpen">
        <div class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
            <div @click="archiveDetailModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
            <div
                class="relative z-10 w-full sm:max-w-xl max-h-[90vh] flex flex-col bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl overflow-hidden"
            >
                <div class="px-6 py-4 border-b border-[#E2E8F0] dark:border-[#2E3A47] flex items-center justify-between gap-2 shrink-0">
                    <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white" x-text="archiveDetailType === 'invoice' ? 'معاينة وطباعة فاتورة المبيعات' : 'معاينة وطباعة سند القبض'"></h3>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="triggerAdminPrint(archiveDetailType, archiveDetailItem)"
                            class="admin-tap h-9 px-3.5 rounded-lg bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold inline-flex items-center gap-1.5"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                            </svg>
                            <span>طباعة رسمية</span>
                        </button>
                        <button type="button" @click="archiveDetailModalOpen = false" class="w-9 h-9 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] flex items-center justify-center">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
    
                <div class="flex-1 overflow-y-auto p-6 space-y-4">
                    <div class="border-b-2 border-[#1C2434] dark:border-[#2E3A47] pb-3 flex items-center justify-between">
                        <div>
                            <div class="text-base font-extrabold text-[#1C2434] dark:text-white">شركة جواس للتوزيع والمبيعات</div>
                            <div class="text-xs font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="archiveDetailType === 'invoice' ? 'فاتورة مبيعات رسمية' : 'سند قبض نقدي رسمي'"></div>
                        </div>
                        <div class="text-left tabular-nums">
                            <div class="text-sm font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="archiveDetailItem ? (archiveDetailItem.invoice_number || archiveDetailItem.receipt_number || '') : ''"></div>
                            <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8]" x-text="archiveDetailItem ? formatDateTime(archiveDetailItem.issued_at || archiveDetailItem.paid_at) : ''"></div>
                        </div>
                    </div>
    
                    <div x-show="archiveDetailLoading" class="py-8 text-center text-xs font-bold text-[#64748B]">جاري تحميل التفاصيل...</div>
    
                    {{-- Invoice Detail Body --}}
                    <template x-if="!archiveDetailLoading && archiveDetailType === 'invoice' && archiveDetailItem">
                        <div class="space-y-4">
                            <div class="grid grid-cols-3 gap-3 text-xs rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3.5">
                                <div>
                                    <div class="text-[#64748B] dark:text-[#94A3B8] font-bold">البقالة</div>
                                    <div class="font-extrabold text-[#1C2434] dark:text-white mt-0.5" x-text="archiveDetailItem.customer_name"></div>
                                </div>
                                <div>
                                    <div class="text-[#64748B] dark:text-[#94A3B8] font-bold">المنطقة</div>
                                    <div class="font-bold text-[#1C2434] dark:text-slate-200 mt-0.5" x-text="archiveDetailItem.region_name || '—'"></div>
                                </div>
                                <div>
                                    <div class="text-[#64748B] dark:text-[#94A3B8] font-bold">الموزع</div>
                                    <div class="font-bold text-[#1C2434] dark:text-slate-200 mt-0.5" x-text="archiveDetailItem.distributor_name"></div>
                                </div>
                            </div>
    
                            <div x-show="Number(archiveDetailItem.print_count || 0) > 1" class="rounded-lg bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-[11px] font-extrabold text-[#E11D48] dark:text-rose-300 tabular-nums">
                                تنبيه رقابي: تمت طباعة هذه الفاتورة <span x-text="archiveDetailItem.print_count"></span> مرات.
                            </div>
    
                            <div class="rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] overflow-hidden">
                                <table class="w-full text-right text-xs">
                                    <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                                        <tr>
                                            <th class="py-2.5 px-3 font-bold">الصنف</th>
                                            <th class="py-2.5 px-3 font-bold text-center">الكمية</th>
                                            <th class="py-2.5 px-3 font-bold text-left">الإجمالي</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
                                        <template x-for="(item, idx) in (archiveDetailItem.items || [])" :key="item.id || idx">
                                            <tr>
                                                <td class="py-2.5 px-3 font-bold text-[#1C2434] dark:text-white">
                                                    <div x-text="item.product_name"></div>
                                                    <div x-show="item.is_clearance || Number(item.discount_amount) > 0" class="text-[10px] font-bold text-[#059669]">
                                                        تصفية — خصم <span x-text="formatMoney(item.discount_amount)"></span> <span x-text="currencySymbol(archiveDetailItem.currency_code)"></span>
                                                    </div>
                                                </td>
                                                <td class="py-2.5 px-3 text-center font-semibold tabular-nums text-[#64748B] dark:text-slate-300" x-text="formatNotificationItemQty(item)"></td>
                                                <td class="py-2.5 px-3 text-left font-extrabold tabular-nums text-[#1C2434] dark:text-white" x-text="formatMoney(item.line_total) + ' ' + currencySymbol(archiveDetailItem.currency_code)"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
    
                            <div class="grid grid-cols-3 gap-2.5 text-center tabular-nums">
                                <div class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3">
                                    <div class="text-[11px] font-bold text-[#64748B]">الإجمالي (<span x-text="archiveDetailItem.currency_code || 'SAR'"></span>)</div>
                                    <div class="text-sm font-extrabold text-[#1C2434] dark:text-white mt-0.5" x-text="formatMoney(archiveDetailItem.grand_total_original != null ? archiveDetailItem.grand_total_original : archiveDetailItem.total_amount) + ' ' + currencySymbol(archiveDetailItem.currency_code)"></div>
                                </div>
                                <div class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3">
                                    <div class="text-[11px] font-bold text-[#64748B]">المدفوع</div>
                                    <div class="text-sm font-extrabold text-[#059669] dark:text-[#10B981] mt-0.5" x-text="formatMoney(archiveDetailItem.paid_amount_original != null ? archiveDetailItem.paid_amount_original : archiveDetailItem.paid_amount) + ' ' + currencySymbol(archiveDetailItem.currency_code)"></div>
                                </div>
                                <div class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3">
                                    <div class="text-[11px] font-bold text-[#64748B]">المتبقي الآجل</div>
                                    <div class="text-sm font-extrabold mt-0.5" :class="Number(archiveDetailItem.remaining_amount) > 0 ? 'text-[#E11D48]' : 'text-[#059669]'" x-text="formatMoney(archiveDetailItem.remaining_amount_original != null ? archiveDetailItem.remaining_amount_original : archiveDetailItem.remaining_amount) + ' ' + currencySymbol(archiveDetailItem.currency_code)"></div>
                                </div>
                            </div>
    
                            <div x-show="archiveDetailItem.notes" class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3 text-xs text-[#64748B] dark:text-slate-300">
                                ملاحظات: <strong class="text-[#1C2434] dark:text-white" x-text="archiveDetailItem.notes"></strong>
                            </div>
                        </div>
                    </template>
    
                    {{-- Payment Receipt Detail Body --}}
                    <template x-if="!archiveDetailLoading && archiveDetailType === 'payment' && archiveDetailItem">
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-3 text-xs rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-4">
                                <div>
                                    <div class="text-[#64748B] dark:text-[#94A3B8] font-bold">وصلنا من البقالة</div>
                                    <div class="font-extrabold text-[#1C2434] dark:text-white mt-0.5" x-text="archiveDetailItem.customer_name"></div>
                                    <div x-show="archiveDetailItem.region_name" class="text-[11px] text-[#64748B]" x-text="archiveDetailItem.region_name"></div>
                                </div>
                                <div>
                                    <div class="text-[#64748B] dark:text-[#94A3B8] font-bold">جهة الاستلام</div>
                                    <div class="font-extrabold mt-0.5" :class="archiveDetailItem.is_office_payment ? 'text-[#3C50E0] dark:text-indigo-400' : 'text-[#1C2434] dark:text-white'" x-text="archiveDetailItem.distributor_name"></div>
                                    <div x-show="archiveDetailItem.invoice_number" class="text-[11px] text-[#64748B] tabular-nums" dir="ltr" x-text="'مرتبط بفاتورة: ' + archiveDetailItem.invoice_number"></div>
                                </div>
                            </div>
    
                            <div x-show="archiveDetailItem.receipt_summary" class="rounded-xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 p-3 text-xs font-extrabold text-[#059669] dark:text-[#10B981]" x-text="archiveDetailItem.receipt_summary"></div>
    
                            <div class="rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] p-4 space-y-2 text-xs tabular-nums">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-[#64748B]">المبلغ المستلم:</span>
                                    <span class="text-sm font-extrabold text-[#1C2434] dark:text-white">
                                        <span x-text="formatMoney(archiveDetailItem.paid_amount != null ? archiveDetailItem.paid_amount : archiveDetailItem.amount)"></span>
                                        <span dir="ltr" x-text="archiveDetailItem.paid_currency_code || archiveDetailItem.currency_code"></span>
                                    </span>
                                </div>
                                <div x-show="(archiveDetailItem.paid_currency_code || archiveDetailItem.currency_code) !== (archiveDetailItem.account_currency_code || archiveDetailItem.currency_code)" class="flex items-center justify-between">
                                    <span class="font-bold text-[#64748B]">سعر الصرف المعتمد:</span>
                                    <span class="font-bold text-[#1C2434] dark:text-slate-200" x-text="formatExchangeRate(archiveDetailItem.exchange_rate)"></span>
                                </div>
                                <div class="flex items-center justify-between pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                                    <span class="font-extrabold text-[#1C2434] dark:text-white" x-text="'المقيّد في حساب (' + (archiveDetailItem.account_currency_code || archiveDetailItem.currency_code || 'YER') + '):'"></span>
                                    <span class="text-base font-extrabold text-[#059669] dark:text-[#10B981]" x-text="formatMoney(archiveDetailItem.account_amount != null ? archiveDetailItem.account_amount : archiveDetailItem.amount_yer) + ' ' + currencySymbol(archiveDetailItem.account_currency_code || archiveDetailItem.currency_code || 'YER')"></span>
                                </div>
                            </div>
    
                            <div x-show="archiveDetailItem.notes" class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3 text-xs text-[#64748B] dark:text-slate-300">
                                البيان / الملاحظات: <strong class="text-[#1C2434] dark:text-white" x-text="archiveDetailItem.notes"></strong>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>

{{-- Isolated Executive A4 Print Root (Hidden on screen, ONLY container printed via @media print) --}}
<div id="jawas-admin-print-root" class="hidden" dir="rtl">
    <template x-if="printDocument && printDocument.data">
        <div class="space-y-5 text-[#0F172A] bg-white">
            {{-- Official Jawas A4 Document Header --}}
            <div class="pb-3.5 border-b-2 border-[#059669] flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('assets/admin-icons/icon.svg') }}" alt="شركة جواس" class="w-12 h-12 rounded-xl border border-[#CBD5E1]">
                    <div>
                        <div class="text-lg font-extrabold text-[#0F172A]">شركة جواس للتوزيع والمبيعات</div>
                        <div class="text-xs font-semibold text-[#475569]">إدارة التوزيع والمبيعات والمحاسبة</div>
                    </div>
                </div>
                <div class="text-left space-y-1 tabular-nums">
                    <div
                        class="inline-block px-3 py-1 rounded-lg bg-[#F1F5F9] border border-[#CBD5E1] text-xs font-extrabold text-[#0F172A]"
                        x-text="printDocument.type === 'invoice' ? 'فاتورة مبيعات' : (printDocument.type === 'payment' ? 'سند قبض' : (printDocument.type === 'statement' ? 'كشف حساب عميل' : printCycleBadgeTitle(printDocument.data)))"
                    ></div>
                    <div
                        class="text-xs font-extrabold text-[#0F172A]"
                        :dir="(printDocument.type === 'invoice' || printDocument.type === 'payment') ? 'ltr' : 'rtl'"
                        x-text="printDocument.type === 'invoice' ? (printDocument.data.invoice_number || '') : (printDocument.type === 'payment' ? (printDocument.data.receipt_number || '') : (printDocument.type === 'cycle_settlement' && printDocument.data.cycle ? ('دورة رقم #' + printDocument.data.cycle.id) : (printDocument.data.customer ? ('رقم الحساب #' + printDocument.data.customer.id) : '')))"
                    ></div>
                    <div class="text-[11px] font-semibold text-[#475569]" x-text="printDocument.type === 'invoice' ? formatDateTime(printDocument.data.issued_at) : (printDocument.type === 'payment' ? formatDateTime(printDocument.data.paid_at) : printDocument.printedAt)"></div>
                </div>
            </div>

            {{-- Template 1: Official A4 Invoice --}}
            <template x-if="printDocument.type === 'invoice'">
                <div class="space-y-4">
                    <div class="grid grid-cols-3 gap-3 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-3 text-xs a4-avoid-break">
                        <div>
                            <div class="text-[#64748B] font-bold">البقالة / العميل</div>
                            <div class="font-extrabold mt-0.5" x-text="printDocument.data.customer_name || '—'"></div>
                        </div>
                        <div>
                            <div class="text-[#64748B] font-bold">المنطقة / خط السير</div>
                            <div class="font-bold mt-0.5" x-text="printDocument.data.region_name || '—'"></div>
                        </div>
                        <div>
                            <div class="text-[#64748B] font-bold">الموزع الميداني</div>
                            <div class="font-bold mt-0.5" x-text="printDocument.data.distributor_name || '—'"></div>
                        </div>
                    </div>

                    <table class="w-full text-right text-xs border border-[#CBD5E1]">
                        <thead>
                            <tr class="bg-[#F1F5F9] border-b border-[#CBD5E1] font-extrabold text-[#0F172A]">
                                <th class="py-2 px-2.5 border-l border-[#CBD5E1] w-10 text-center">#</th>
                                <th class="py-2 px-3 border-l border-[#CBD5E1]">الصنف</th>
                                <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center">الوحدة الكبرى</th>
                                <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center">الوحدات الصغرى</th>
                                <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center">السعر</th>
                                <th class="py-2 px-3 text-left">الإجمالي (<span x-text="currencySymbol(printDocument.data.currency_code)"></span>)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#CBD5E1] tabular-nums">
                            <template x-for="(item, idx) in (printDocument.data.items || [])" :key="'pi-' + idx">
                                <tr class="odd:bg-white even:bg-[#F8FAFC]">
                                    <td class="py-2 px-2.5 border-l border-[#CBD5E1] text-center font-bold" x-text="idx + 1"></td>
                                    <td class="py-2 px-3 border-l border-[#CBD5E1] font-bold">
                                        <span x-text="item.product_name"></span>
                                        <span x-show="item.is_clearance || Number(item.discount_amount) > 0" class="text-[10px] font-bold text-[#059669] mr-1">(تصفية)</span>
                                    </td>
                                    <td class="py-2 px-2.5 border-l border-[#CBD5E1] text-center font-bold" x-text="(item.cartons_qty || 0) + ' ' + (item.major_unit_name || item.large_unit_name || 'كرتون')"></td>
                                    <td class="py-2 px-2.5 border-l border-[#CBD5E1] text-center font-bold" x-text="formatSmallUnitsCell(item)"></td>
                                    <td class="py-2 px-2.5 border-l border-[#CBD5E1] text-center" x-text="formatMoney(item.carton_price || item.small_unit_price || 0)"></td>
                                    <td class="py-2 px-3 text-left font-extrabold" x-text="formatMoney(item.line_total || 0)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <div class="grid grid-cols-3 gap-3 text-xs tabular-nums a4-avoid-break">
                        <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-3">
                            <div class="text-[#64748B] font-bold">إجمالي الفاتورة (<span x-text="printDocument.data.currency_code || 'SAR'"></span>)</div>
                            <div class="text-sm font-extrabold mt-1" x-text="formatMoney(printDocument.data.grand_total_original != null ? printDocument.data.grand_total_original : printDocument.data.total_amount) + ' ' + currencySymbol(printDocument.data.currency_code)"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-3">
                            <div class="text-[#64748B] font-bold">المدفوع</div>
                            <div class="text-sm font-extrabold text-[#059669] mt-1" x-text="formatMoney(printDocument.data.paid_amount_original != null ? printDocument.data.paid_amount_original : printDocument.data.paid_amount) + ' ' + currencySymbol(printDocument.data.currency_code)"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-3">
                            <div class="text-[#64748B] font-bold">المتبقي</div>
                            <div class="text-sm font-extrabold mt-1" x-text="Number(printDocument.data.remaining_amount || 0) > 0.009 ? ('عليه ' + formatMoney(printDocument.data.remaining_amount_original != null ? printDocument.data.remaining_amount_original : printDocument.data.remaining_amount) + ' ' + currencySymbol(printDocument.data.currency_code)) : 'خالص'"></div>
                        </div>
                    </div>

                    <div x-show="printDocument.data.notes" class="rounded-lg border border-[#CBD5E1] p-2.5 text-xs">
                        <strong>ملاحظات:</strong> <span x-text="printDocument.data.notes"></span>
                    </div>
                </div>
            </template>

            {{-- Template 2: Official A4 Payment Receipt --}}
            <template x-if="printDocument.type === 'payment'">
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-4 text-xs a4-avoid-break">
                        <div>
                            <div class="text-[#64748B] font-bold">وصلنا من البقالة / العميل</div>
                            <div class="text-sm font-extrabold mt-0.5" x-text="printDocument.data.customer_name || '—'"></div>
                            <div class="text-[11px] text-[#475569] mt-0.5" x-text="printDocument.data.region_name || ''"></div>
                        </div>
                        <div>
                            <div class="text-[#64748B] font-bold">جهة الاستلام</div>
                            <div class="text-sm font-extrabold mt-0.5" x-text="printDocument.data.is_office_payment ? 'الإدارة (تسديد مباشر)' : (printDocument.data.distributor_name || '—')"></div>
                            <div x-show="printDocument.data.invoice_number" class="text-[11px] text-[#475569] mt-0.5 tabular-nums" dir="ltr" x-text="'مرتبط بفاتورة: ' + printDocument.data.invoice_number"></div>
                        </div>
                    </div>

                    <div x-show="printDocument.data.receipt_summary" class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-3 text-xs font-extrabold text-[#059669]" x-text="printDocument.data.receipt_summary"></div>

                    <table class="w-full text-right text-xs border border-[#CBD5E1] tabular-nums a4-avoid-break">
                        <tbody>
                            <tr class="bg-[#F8FAFC] border-b border-[#CBD5E1]">
                                <th class="py-2.5 px-4 font-bold w-1/3 border-l border-[#CBD5E1]">المبلغ المستلم بالعملة</th>
                                <td class="py-2.5 px-4 font-extrabold text-sm">
                                    <span x-text="formatMoney(printDocument.data.paid_amount != null ? printDocument.data.paid_amount : printDocument.data.amount)"></span>
                                    <span dir="ltr" x-text="printDocument.data.paid_currency_code || printDocument.data.currency_code"></span>
                                </td>
                            </tr>
                            <tr x-show="(printDocument.data.paid_currency_code || printDocument.data.currency_code) !== (printDocument.data.account_currency_code || printDocument.data.currency_code)" class="border-b border-[#CBD5E1]">
                                <th class="py-2.5 px-4 font-bold border-l border-[#CBD5E1]">سعر الصرف المعتمد</th>
                                <td class="py-2.5 px-4 font-bold" x-text="formatExchangeRate(printDocument.data.exchange_rate)"></td>
                            </tr>
                            <tr class="bg-[#F1F5F9]">
                                <th class="py-3 px-4 font-extrabold border-l border-[#CBD5E1]" x-text="'المقيّد في حساب (' + (printDocument.data.account_currency_code || printDocument.data.currency_code || 'YER') + ')'"></th>
                                <td class="py-3 px-4 font-extrabold text-base text-[#059669]" x-text="formatMoney(printDocument.data.account_amount != null ? printDocument.data.account_amount : printDocument.data.amount_yer) + ' ' + currencySymbol(printDocument.data.account_currency_code || printDocument.data.currency_code || 'YER')"></td>
                            </tr>
                        </tbody>
                    </table>

                    <div x-show="printDocument.data.notes" class="rounded-lg border border-[#CBD5E1] p-3 text-xs">
                        <strong>البيان / الملاحظات:</strong> <span x-text="printDocument.data.notes"></span>
                    </div>
                </div>
            </template>

            {{-- Template 3: Official A4 Customer Statement --}}
            <template x-if="printDocument.type === 'statement'">
                <div class="space-y-4">
                    <div class="grid grid-cols-4 gap-3 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-3.5 text-xs tabular-nums a4-avoid-break">
                        <div class="col-span-2">
                            <div class="text-[#64748B] font-bold">بيانات البقالة</div>
                            <div class="text-sm font-extrabold mt-0.5" x-text="printDocument.data.customer ? printDocument.data.customer.name : ''"></div>
                            <div class="text-[11px] text-[#475569]" x-text="(printDocument.data.customer && printDocument.data.customer.region_name ? printDocument.data.customer.region_name : '') + (printDocument.data.customer && printDocument.data.customer.phone_local ? ' • ' + printDocument.data.customer.phone_local : '')"></div>
                            <div x-show="printDocument.data.customer && printDocument.data.customer.created_at" class="text-[10.5px] text-[#475569] mt-0.5" x-text="'تاريخ التسجيل: ' + formatDateTime(printDocument.data.customer.created_at)"></div>
                        </div>
                        <div>
                            <div class="text-[#64748B] font-bold">إجمالي عليه / له (<span x-text="(printDocument.data.summary && printDocument.data.summary.currency_code) || 'YER'"></span>)</div>
                            <div class="font-extrabold text-[#E11D48] mt-0.5" x-text="'عليه: ' + formatMoney(printDocument.data.summary ? printDocument.data.summary.total_debit : 0) + ' ' + currencySymbol(printDocument.data.summary ? printDocument.data.summary.currency_code : 'YER')"></div>
                            <div class="font-extrabold text-[#059669]" x-text="'له: ' + formatMoney(printDocument.data.summary ? printDocument.data.summary.total_credit : 0) + ' ' + currencySymbol(printDocument.data.summary ? printDocument.data.summary.currency_code : 'YER')"></div>
                        </div>
                        <div>
                            <div class="text-[#64748B] font-bold">الرصيد النهائي</div>
                            <div class="text-sm font-extrabold mt-1" x-text="formatBalanceLabel(printDocument.data.summary ? printDocument.data.summary.current_balance : 0, printDocument.data.summary ? printDocument.data.summary.currency_code : 'YER')"></div>
                        </div>
                    </div>

                    <table class="w-full text-right text-xs border border-[#CBD5E1] tabular-nums">
                        <thead>
                            <tr class="bg-[#F1F5F9] border-b border-[#CBD5E1] font-extrabold text-[#0F172A]">
                                <th class="py-2 px-2.5 border-l border-[#CBD5E1]">التاريخ والوقت</th>
                                <th class="py-2 px-3 border-l border-[#CBD5E1]">البيان / المرجع</th>
                                <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center">عليه (<span x-text="currencySymbol(printDocument.data.summary ? printDocument.data.summary.currency_code : 'YER')"></span>)</th>
                                <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center">له (<span x-text="currencySymbol(printDocument.data.summary ? printDocument.data.summary.currency_code : 'YER')"></span>)</th>
                                <th class="py-2 px-3 text-left">الرصيد</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#CBD5E1]">
                            <template x-for="entry in (printDocument.data.entries || [])" :key="'ps-' + entry.id">
                                <tr class="odd:bg-white even:bg-[#F8FAFC]">
                                    <td class="py-2 px-2.5 border-l border-[#CBD5E1] whitespace-nowrap" x-text="formatDateTime(entry.device_created_at || entry.created_at)"></td>
                                    <td class="py-2 px-3 border-l border-[#CBD5E1]">
                                        <span class="font-bold" x-text="entry.type_label || 'حركة مالية'"></span>
                                        <span x-show="entry.reference_number" class="mr-1 font-bold" dir="ltr" x-text="'#' + entry.reference_number"></span>
                                        <div x-show="entry.note" class="text-[10.5px] text-[#475569]" x-text="entry.note"></div>
                                    </td>
                                    <td class="py-2 px-2.5 border-l border-[#CBD5E1] text-center font-bold text-[#E11D48]" x-text="Number(entry.debit) > 0 ? formatMoney(entry.debit) : '—'"></td>
                                    <td class="py-2 px-2.5 border-l border-[#CBD5E1] text-center font-bold text-[#059669]" x-text="Number(entry.credit) > 0 ? formatMoney(entry.credit) : '—'"></td>
                                    <td class="py-2 px-3 text-left font-extrabold whitespace-nowrap" x-text="formatBalanceLabel(entry.balance_after, (printDocument.data.summary && printDocument.data.summary.currency_code) || 'YER')"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </template>

            {{-- Template 4: Official A4 Cycle Settlement & Return/Carryover Sheet --}}
            <template x-if="printDocument.type === 'cycle_settlement'">
                <div class="space-y-4">
                    <div class="grid grid-cols-3 gap-3 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-3.5 text-xs a4-avoid-break tabular-nums">
                        <div>
                            <div class="text-[#64748B] font-bold">الموزع الميداني</div>
                            <div class="text-sm font-extrabold mt-0.5" x-text="printDocument.data.cycle ? printDocument.data.cycle.distributor_name : ''"></div>
                            <div x-show="printDocument.data.cycle && printDocument.data.cycle.opened_by_name" class="text-[11px] text-[#475569] mt-0.5" x-text="'فُتحت بواسطة: ' + printDocument.data.cycle.opened_by_name"></div>
                        </div>
                        <div>
                            <div class="text-[#64748B] font-bold">فترة الدورة</div>
                            <div class="font-bold mt-0.5" x-text="printDocument.data.cycle ? formatDateTime(printDocument.data.cycle.opened_at) : ''"></div>
                            <div x-show="printDocument.data.cycle && printDocument.data.cycle.closed_at" class="text-[11px] text-[#475569]" x-text="'إلى: ' + formatDateTime(printDocument.data.cycle.closed_at)"></div>
                            <div x-show="printDocument.data.cycle && printDocument.data.cycle.status === 'closed' && printDocument.data.cycle.closed_by_name" class="text-[11px] font-extrabold text-[#059669] mt-0.5" x-text="'أُغلقت بواسطة: ' + printDocument.data.cycle.closed_by_name"></div>
                        </div>
                        <div>
                            <div class="text-[#64748B] font-bold">مصير المخزون المتبقي</div>
                            <div
                                class="font-extrabold mt-1"
                                :class="(printDocument.data.cycle && printDocument.data.cycle.status === 'open') ? 'text-[#0369A1]' : 'text-[#059669]'"
                                x-text="formatRemainingStockAction(printDocument.data)"
                            ></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs tabular-nums a4-avoid-break">
                        <div class="rounded-lg border border-[#CBD5E1] p-2.5">
                            <div class="text-[#64748B] font-bold">العُهد + المرحّل</div>
                            <div class="font-extrabold mt-1 space-y-0.5" x-html="formatCurrencyBreakdownHtml((printDocument.data.inventory_reconciliation && printDocument.data.inventory_reconciliation.stock_charged_by_currency) ? printDocument.data.inventory_reconciliation.stock_charged_by_currency : (printDocument.data.cycle ? printDocument.data.cycle.custodies_by_currency : null))"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] p-2.5">
                            <div class="text-[#64748B] font-bold">إجمالي المبيعات</div>
                            <div class="font-extrabold mt-1 space-y-0.5" x-html="formatCurrencyBreakdownHtml((printDocument.data.financial_summary && printDocument.data.financial_summary.sales_by_currency) ? printDocument.data.financial_summary.sales_by_currency : (printDocument.data.cycle ? printDocument.data.cycle.sales_by_currency : null))"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] p-2.5">
                            <div class="text-[#64748B] font-bold">الكاش المتوقع</div>
                            <div class="font-extrabold mt-1 space-y-0.5" x-html="formatCurrencyBreakdownHtml((printDocument.data.financial_summary && printDocument.data.financial_summary.expected_cash_by_currency) ? printDocument.data.financial_summary.expected_cash_by_currency : (printDocument.data.cycle ? printDocument.data.cycle.expected_cash_by_currency : null), '0', true)"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] p-2.5">
                            <div class="text-[#64748B] font-bold">النقد المُسلّم</div>
                            <div class="font-extrabold mt-1 text-[#059669] space-y-0.5" x-show="printDocument.data.cycle && printDocument.data.cycle.status === 'closed'" x-html="formatCurrencyBreakdownHtml((printDocument.data.financial_summary && printDocument.data.financial_summary.actual_cash_by_currency) ? printDocument.data.financial_summary.actual_cash_by_currency : (printDocument.data.cycle ? printDocument.data.cycle.actual_cash_by_currency : null))"></div>
                            <div class="font-extrabold mt-1 text-[#059669]" x-show="!printDocument.data.cycle || printDocument.data.cycle.status !== 'closed'">قيد التصفية</div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] p-2.5">
                            <div class="text-[#64748B] font-bold">الفارق النقدي</div>
                            <div class="font-extrabold mt-1 space-y-0.5" x-show="printDocument.data.cycle && printDocument.data.cycle.status === 'closed'" x-html="formatVarianceBreakdownHtml((printDocument.data.financial_summary && printDocument.data.financial_summary.cash_variance_by_currency) || (printDocument.data.cycle && printDocument.data.cycle.cash_variance_by_currency) || printDocument.data.cash_boxes)"></div>
                            <div class="font-extrabold mt-1" x-show="!printDocument.data.cycle || printDocument.data.cycle.status !== 'closed'">—</div>
                        </div>
                    </div>

                    <div x-show="nonZeroCashBoxes(printDocument.data.cash_boxes, printDocument.data.cycle && printDocument.data.cycle.status === 'closed').length > 0" class="space-y-1.5 a4-avoid-break">
                        <div class="text-xs font-extrabold">صناديق النقد حسب العملة</div>
                        <table class="w-full text-right text-xs border border-[#CBD5E1] tabular-nums">
                            <thead>
                                <tr class="bg-[#F1F5F9] border-b border-[#CBD5E1] font-extrabold">
                                    <th class="py-1.5 px-3 border-l border-[#CBD5E1]">العملة</th>
                                    <th class="py-1.5 px-3 border-l border-[#CBD5E1] text-center">المتوقع</th>
                                    <th class="py-1.5 px-3 border-l border-[#CBD5E1] text-center">المُسلّم</th>
                                    <th class="py-1.5 px-3 text-left">الفارق</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#CBD5E1]">
                                <template x-for="pb in nonZeroCashBoxes(printDocument.data.cash_boxes, printDocument.data.cycle && printDocument.data.cycle.status === 'closed')" :key="'pcb-' + pb.currency_code">
                                    <tr>
                                        <td class="py-1.5 px-3 border-l border-[#CBD5E1] font-extrabold" dir="ltr" x-text="pb.currency_code"></td>
                                        <td class="py-1.5 px-3 border-l border-[#CBD5E1] text-center font-bold" x-text="formatMoney(pb.expected_amount) + ' ' + currencySymbol(pb.currency_code)"></td>
                                        <td class="py-1.5 px-3 border-l border-[#CBD5E1] text-center font-bold text-[#059669]" x-text="printDocument.data.cycle && printDocument.data.cycle.status === 'closed' ? (formatMoney(pb.delivered_amount) + ' ' + currencySymbol(pb.currency_code)) : 'قيد التصفية'"></td>
                                        <td class="py-1.5 px-3 text-left font-extrabold" x-text="formatSingleVariance(pb.variance, pb.currency_code)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div x-show="((printDocument.data.sales_returns && printDocument.data.sales_returns.length > 0) || hasAnyCurrencyEntries((printDocument.data.returns_summary && printDocument.data.returns_summary.total_returns_by_currency) || printDocument.data.total_returns_by_currency))" class="space-y-2 a4-avoid-break">
                        <div class="flex items-center justify-between gap-2 text-xs font-extrabold">
                            <span>مرتجعات المبيعات في الدورة</span>
                            <span class="tabular-nums text-[11px] font-bold text-[#475569]" x-text="'العدد: ' + ((printDocument.data.sales_returns && printDocument.data.sales_returns.length) || (printDocument.data.returns_summary && printDocument.data.returns_summary.returns_count) || 0)"></span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-[11px] tabular-nums">
                            <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-2">
                                <div class="font-bold text-[#475569]">خصم مديونية</div>
                                <div class="font-extrabold mt-0.5 space-y-0.5" x-html="formatCurrencyBreakdownHtml((printDocument.data.returns_summary && printDocument.data.returns_summary.credit_returns_by_currency) || printDocument.data.credit_returns_by_currency, '0')"></div>
                            </div>
                            <div class="rounded-lg border border-[#CBD5E1] bg-[#FFF1F2] p-2">
                                <div class="font-bold text-[#9F1239]">رد كاش (يُخصم من الصندوق)</div>
                                <div class="font-extrabold text-[#9F1239] mt-0.5 space-y-0.5" x-html="formatCurrencyBreakdownHtml((printDocument.data.returns_summary && printDocument.data.returns_summary.cash_returns_by_currency) || printDocument.data.cash_returns_by_currency, '0')"></div>
                            </div>
                            <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-2">
                                <div class="font-bold text-[#1E293B]">إجمالي المرتجعات</div>
                                <div class="font-extrabold mt-0.5 space-y-0.5" x-html="formatCurrencyBreakdownHtml((printDocument.data.returns_summary && printDocument.data.returns_summary.total_returns_by_currency) || printDocument.data.total_returns_by_currency, '0')"></div>
                            </div>
                        </div>
                        <table x-show="printDocument.data.sales_returns && printDocument.data.sales_returns.length > 0" class="w-full text-right text-[11px] border border-[#CBD5E1] tabular-nums">
                            <thead>
                                <tr class="bg-[#F1F5F9] border-b border-[#CBD5E1] font-extrabold">
                                    <th class="py-1.5 px-2.5 border-l border-[#CBD5E1]">رقم المرتجع</th>
                                    <th class="py-1.5 px-2.5 border-l border-[#CBD5E1]">الفاتورة الأصلية</th>
                                    <th class="py-1.5 px-2.5 border-l border-[#CBD5E1]">البقالة</th>
                                    <th class="py-1.5 px-2.5 border-l border-[#CBD5E1] text-center">التسوية</th>
                                    <th class="py-1.5 px-2.5 border-l border-[#CBD5E1]">الأصناف</th>
                                    <th class="py-1.5 px-2.5 text-left">الإجمالي</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#CBD5E1]">
                                <template x-for="pr in (printDocument.data.sales_returns || [])" :key="'pret-' + (pr.id || pr.return_number)">
                                    <tr class="odd:bg-white even:bg-[#F8FAFC]">
                                        <td class="py-1.5 px-2.5 border-l border-[#CBD5E1] font-extrabold whitespace-nowrap" dir="ltr" x-text="pr.return_number"></td>
                                        <td class="py-1.5 px-2.5 border-l border-[#CBD5E1] whitespace-nowrap" dir="ltr" x-text="pr.invoice_number || ('#' + (pr.invoice_id || ''))"></td>
                                        <td class="py-1.5 px-2.5 border-l border-[#CBD5E1] font-bold" x-text="pr.customer_name || '—'"></td>
                                        <td class="py-1.5 px-2.5 border-l border-[#CBD5E1] text-center font-extrabold whitespace-nowrap" x-text="formatReturnSettlementLabel(pr.settlement_type)"></td>
                                        <td class="py-1.5 px-2.5 border-l border-[#CBD5E1]" x-text="formatReturnItemsSummary(pr)"></td>
                                        <td class="py-1.5 px-2.5 text-left font-extrabold whitespace-nowrap" x-text="formatMoney(pr.total_amount || 0) + ' ' + currencySymbol(pr.currency_code || 'SAR')"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div x-show="printDocument.data.van_stocks && printDocument.data.van_stocks.length > 0" class="space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs font-extrabold">
                            <span>جدول البضاعة المتبقية في السيارة</span>
                            <span class="tabular-nums" x-text="'إجمالي القيمة: ' + formatCurrencyBreakdown((printDocument.data.inventory_reconciliation && printDocument.data.inventory_reconciliation.remaining_stock_value_by_currency) || printDocument.data.remaining_stock_value_by_currency || vanStockTotalsByCurrency(printDocument.data.van_stocks))"></span>
                        </div>
                        <table class="w-full text-right text-xs border border-[#CBD5E1] tabular-nums">
                            <thead>
                                <tr class="bg-[#F1F5F9] border-b border-[#CBD5E1] font-extrabold">
                                    <th class="py-2 px-3 border-l border-[#CBD5E1]">الصنف</th>
                                    <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center">الوحدة الكبرى</th>
                                    <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center">الوحدات الصغرى</th>
                                    <th class="py-2 px-3 text-left">القيمة التقديرية</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#CBD5E1]">
                                <template x-for="vs in (printDocument.data.van_stocks || [])" :key="'pcs-' + vs.product_id">
                                    <tr class="odd:bg-white even:bg-[#F8FAFC]">
                                        <td class="py-2 px-3 border-l border-[#CBD5E1] font-bold" x-text="vs.product_name"></td>
                                        <td class="py-2 px-2.5 border-l border-[#CBD5E1] text-center font-bold" x-text="vs.cartons_qty + ' ' + (vs.major_unit_name || vs.large_unit_name || 'كرتون')"></td>
                                        <td class="py-2 px-2.5 border-l border-[#CBD5E1] text-center" x-text="formatSmallUnitsCell(vs)"></td>
                                        <td class="py-2 px-3 text-left font-extrabold" x-text="formatMoney(vs.estimated_value != null ? vs.estimated_value : (vs.estimated_value_yer || 0)) + ' ' + currencySymbol(vs.currency_code || 'SAR')"></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-[#F1F5F9] border-t border-[#CBD5E1] font-extrabold">
                                    <td colspan="3" class="py-2 px-3 border-l border-[#CBD5E1]">إجمالي القيمة التقديرية حسب العملة</td>
                                    <td class="py-2 px-3 text-left" x-text="formatCurrencyBreakdown(vanStockTotalsByCurrency(printDocument.data.van_stocks))"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </template>

            {{-- Official Signature & Stamp Footer --}}
            <div class="pt-6 mt-6 border-t border-[#CBD5E1] grid grid-cols-3 gap-4 text-center text-xs a4-avoid-break">
                <div class="space-y-6">
                    <div class="font-extrabold">توقيع المحاسب / الإدارة</div>
                    <div class="border-b border-dashed border-[#94A3B8] mx-4"></div>
                </div>
                <div class="space-y-6">
                    <div class="font-extrabold">توقيع الموزع / العميل</div>
                    <div class="border-b border-dashed border-[#94A3B8] mx-4"></div>
                </div>
                <div class="space-y-6">
                    <div class="font-extrabold">الختم الرسمي</div>
                    <div class="border-b border-dashed border-[#94A3B8] mx-4"></div>
                </div>
            </div>
            <div class="text-[10.5px] font-semibold text-[#64748B] text-left tabular-nums">
                طُبع بتاريخ: <span x-text="printDocument.printedAt"></span>
            </div>
        </div>
    </template>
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
</script>
</body>
</html>
