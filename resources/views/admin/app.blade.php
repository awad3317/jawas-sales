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
        $adminApiJsPath = public_path('js/jawas-admin-api.js');
        $adminOfflineJsPath = public_path('js/jawas-admin-offline.js');
        $adminCssVersion = is_file($adminCssPath) ? filemtime($adminCssPath) : time();
        $adminApiVersion = is_file($adminApiJsPath) ? filemtime($adminApiJsPath) : time();
        $adminOfflineVersion = is_file($adminOfflineJsPath) ? filemtime($adminOfflineJsPath) : time();
    @endphp
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v={{ $adminCssVersion }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-overrides.css') }}?v=17">
    <script src="{{ asset('js/jawas-admin-api.js') }}?v={{ $adminApiVersion }}"></script>
    <script src="{{ asset('js/jawas-admin-offline.js') }}?v={{ $adminOfflineVersion }}"></script>
    <script defer src="{{ asset('assets/js/alpine.min.js') }}"></script>
</head>
<body class="bg-[#F1F5F9] dark:bg-[#1A222C] text-[#1C2434] dark:text-[#F1F5F9] antialiased selection:bg-[#059669] selection:text-white">
<div
    x-data="adminApp()"
    @keydown.escape.window="if (confirmModal.open) { closeConfirm(); return; } closeNotificationBell(); profileMenuOpen = false; sidebarOpen = false; regionModalOpen = false; distributorModalOpen = false; outboxModalOpen = false; selectedNotificationInvoice = null; productModalOpen = false; currencyModalOpen = false; openCycleModalOpen = false; customerModalOpen = false; officePaymentModalOpen = false; archiveDetailModalOpen = false; distributorClearanceModalOpen = false; if (photoLightboxOpen) { closePhotoLightbox(); }"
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
                                                <span class="text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums shrink-0" x-text="formatMoney(inv.total_amount) + ' ' + currencySymbolFor(inv.currency_code)"></span>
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
                @include('admin.partials.cycles')
                @include('admin.partials.cycle-details')
                @include('admin.partials.transactions')
                @include('admin.partials.customers')
                @include('admin.partials.customer-profile')
                @include('admin.partials.distributors')
                @include('admin.partials.distributor-profile')
                @include('admin.partials.regions')
                @include('admin.partials.products')
                @include('admin.partials.currencies')
                @include('admin.partials.audit-logs')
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
    <div x-cloak x-show="regionModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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

    {{-- Modal: Create / Edit Distributor & Assign Regions (distributor_region) --}}
    <div x-cloak x-show="distributorModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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

    {{-- Unified Styled Confirmation Modal --}}
    @include('admin.partials.confirm-modal')

    {{-- Modal: Offline Outbox Drawer --}}
    <div x-cloak x-show="outboxModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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

    {{-- Modal: Offline Invoice Quick-Preview Modal --}}
    <div x-cloak x-show="selectedNotificationInvoice !== null" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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
                                    <td class="py-2.5 px-3 font-extrabold text-[#1C2434] dark:text-white tabular-nums text-left whitespace-nowrap" x-text="formatMoney(item.line_total) + ' ' + currencySymbolFor(selectedNotificationInvoice ? selectedNotificationInvoice.currency_code : 'SAR')"></td>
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
                        <div class="text-xs sm:text-sm font-extrabold text-[#1C2434] dark:text-white mt-0.5" x-text="formatMoney(selectedNotificationInvoice ? selectedNotificationInvoice.total_amount : 0) + ' ' + currencySymbolFor(selectedNotificationInvoice ? selectedNotificationInvoice.currency_code : 'SAR')"></div>
                    </div>
                    <div class="rounded-lg bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2">
                        <div class="text-[10px] font-bold text-[#64748B] dark:text-[#94A3B8]">المدفوع</div>
                        <div class="text-xs sm:text-sm font-extrabold text-[#059669] dark:text-[#10B981] mt-0.5" x-text="formatMoney(selectedNotificationInvoice ? selectedNotificationInvoice.paid_amount : 0) + ' ' + currencySymbolFor(selectedNotificationInvoice ? selectedNotificationInvoice.currency_code : 'SAR')"></div>
                    </div>
                    <div class="rounded-lg bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2">
                        <div class="text-[10px] font-bold text-[#64748B] dark:text-[#94A3B8]">المتبقي (عليه)</div>
                        <div
                            class="text-xs sm:text-sm font-extrabold mt-0.5"
                            :class="selectedNotificationInvoice && Number(selectedNotificationInvoice.remaining_amount) > 0
                                ? 'text-[#E11D48] dark:text-rose-400'
                                : 'text-[#059669] dark:text-[#10B981]'"
                            x-text="formatMoney(selectedNotificationInvoice ? selectedNotificationInvoice.remaining_amount : 0) + ' ' + currencySymbolFor(selectedNotificationInvoice ? selectedNotificationInvoice.currency_code : 'SAR')"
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

    {{-- Modal: Create / Edit Product & Pricing --}}
    <div x-cloak x-show="productModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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

                    <div class="sm:col-span-2 rounded-xl bg-[#F7F9FC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">عملة تسعير المنتج</label>
                            <span class="text-[10.5px] font-semibold text-[#64748B] dark:text-[#94A3B8]">العملة المعتمدة لقائمة الصنف</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="productForm.currency_code = 'SAR'"
                                class="h-9 rounded-lg text-xs font-extrabold border transition"
                                :class="productForm.currency_code === 'SAR'
                                    ? 'bg-[#059669] border-[#059669] text-white'
                                    : 'bg-white dark:bg-[#24303F] border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-slate-300'"
                            >ريال سعودي (ر.س)</button>
                            <button
                                type="button"
                                @click="productForm.currency_code = 'YER'"
                                class="h-9 rounded-lg text-xs font-extrabold border transition"
                                :class="productForm.currency_code === 'YER'
                                    ? 'bg-[#D97706] border-[#D97706] text-white'
                                    : 'bg-white dark:bg-[#24303F] border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-slate-300'"
                            >ريال يمني (ر.ي)</button>
                        </div>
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
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'سعر ' + productMajorUnit + ' (' + currencySymbolFor(productForm.currency_code) + ')'"></label>
                        <input
                            type="number"
                            min="0.01"
                            step="any"
                            inputmode="decimal"
                            x-model="productForm.carton_price"
                            @input="syncCartonOnlyPrice()"
                            required
                            class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>

                    <div x-show="!productForm.is_carton_only" class="space-y-1">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'سعر الوحدة الصغرى (' + currencySymbolFor(productForm.currency_code) + ')'"></label>
                        <input
                            type="number"
                            min="0.01"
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
                            <label class="block text-[11px] font-bold text-[#1C2434] dark:text-slate-200" x-text="'سعر التصفية للـ' + productMajorUnit + ' (' + currencySymbolFor(productForm.currency_code) + ')'"></label>
                            <input
                                type="number"
                                min="0.01"
                                step="any"
                                inputmode="decimal"
                                x-model="productForm.clearance_carton_price"
                                placeholder="مثال: 7.50"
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

    {{-- Modal: Edit Currency Exchange Rate --}}
    <div x-cloak x-show="currencyModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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
                        <span x-show="currencyForm.rate_mode === 'units_per_sar'">كم <span x-text="currencyForm.name_ar"></span> يساوي 1 ريال سعودي (ر.س)؟</span>
                        <span x-show="currencyForm.rate_mode !== 'units_per_sar'">كم ريالاً سعودياً (ر.س) يساوي 1 <span x-text="currencyForm.name_ar"></span> (<span dir="ltr" x-text="currencyForm.code"></span>)؟</span>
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
                    <div class="text-[11px] font-bold text-[#059669] dark:text-[#10B981] tabular-nums" dir="ltr" x-text="formatCurrencyRateRelation({ code: currencyForm.code, rate_mode: currencyForm.rate_mode, exchange_rate: currencyForm.exchange_rate })"></div>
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

    {{-- Modal: Open New Settlement Cycle (Online + Offline) --}}
    <div x-cloak x-show="openCycleModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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
                        required
                        class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                    >
                        <option value="">اختر الموزع...</option>
                        <template x-for="d in eligibleDistributorsForNewCycle" :key="d.id">
                            <option :value="String(d.id)" x-text="d.name + ' (' + (d.phone_local || d.phone) + ')'"></option>
                        </template>
                    </select>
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
                        :disabled="openCycleSubmitting"
                        class="admin-tap flex-1 h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold disabled:opacity-60"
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

    {{-- Modal: Distributor-Specific Clearance Price (Van Stock Only, Online-Only) --}}
    <div x-cloak x-show="distributorClearanceModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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

            <div x-show="distributorClearanceTargetStock" class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3 grid grid-cols-2 gap-2 text-xs tabular-nums">
                <div>
                    <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]">السعر الأساسي</div>
                    <div class="font-extrabold text-[#1C2434] dark:text-white mt-0.5" x-text="formatMoney(distributorClearanceTargetStock ? distributorClearanceTargetStock.standard_carton_price : 0) + ' ' + currencySymbolFor(distributorClearanceTargetStock ? distributorClearanceTargetStock.currency_code : 'SAR') + ' / ' + (distributorClearanceTargetStock ? distributorClearanceTargetStock.major_unit_name : 'كرتون')"></div>
                </div>
                <div>
                    <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]">المتوفر في السيارة</div>
                    <div class="font-extrabold text-[#059669] dark:text-[#10B981] mt-0.5" x-text="distributorClearanceTargetStock ? (distributorClearanceTargetStock.whole_cartons + ' ' + distributorClearanceTargetStock.major_unit_name) : '0'"></div>
                </div>
            </div>

            <form @submit.prevent="submitDistributorClearance()" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'سعر التصفية (' + currencySymbolFor(distributorClearanceTargetStock ? distributorClearanceTargetStock.currency_code : 'SAR') + ' / ' + (distributorClearanceTargetStock ? distributorClearanceTargetStock.major_unit_name : 'كرتون') + ')'"></label>
                        <input
                            type="number"
                            min="0.01"
                            step="0.01"
                            inputmode="decimal"
                            x-model="distributorClearanceForm.clearance_price"
                            required
                            placeholder="0.00"
                            class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]" x-text="'سقف الكمية (' + (distributorClearanceTargetStock ? distributorClearanceTargetStock.major_unit_name : 'كرتون') + ')'"></label>
                        <input
                            type="number"
                            min="1"
                            :max="distributorClearanceTargetStock ? Math.max(1, Number(distributorClearanceTargetStock.whole_cartons || 1)) : 1"
                            step="1"
                            inputmode="numeric"
                            x-model="distributorClearanceForm.max_cartons"
                            required
                            class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>
                </div>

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

    {{-- Modal: Paper Invoice Photo Lightbox --}}
    <div x-cloak x-show="photoLightboxOpen" class="fixed inset-0 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true">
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

    {{-- Modal: Create / Edit Customer (Online + Offline) --}}
    <div x-cloak x-show="customerModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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
                    <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">رصيد افتتاحي مدين سابق (ر.س — اختياري)</label>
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

    {{-- Modal: Direct Office Payment (Strictly Online-Only) --}}
    <div x-cloak x-show="officePaymentModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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

            <div x-show="officePaymentTarget" class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3 space-y-1.5 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-[#64748B] dark:text-[#94A3B8]">الرصيد السعودي:</span>
                    <span
                        class="px-2.5 py-0.5 rounded-full font-extrabold tabular-nums"
                        :class="formatBalanceBadgeClass(officePaymentTarget ? officePaymentTarget.current_balance : 0)"
                        x-text="formatBalanceLabel(officePaymentTarget ? officePaymentTarget.current_balance : 0, 'SAR')"
                    ></span>
                </div>
                <div x-show="officePaymentTarget && Math.abs(Number(officePaymentTarget.balance_yer || 0)) > 0.009" class="flex items-center justify-between">
                    <span class="font-bold text-[#64748B] dark:text-[#94A3B8]">الرصيد اليمني:</span>
                    <span
                        class="px-2.5 py-0.5 rounded-full font-extrabold tabular-nums"
                        :class="formatBalanceBadgeClass(officePaymentTarget ? officePaymentTarget.balance_yer : 0)"
                        x-text="formatBalanceLabel(officePaymentTarget ? officePaymentTarget.balance_yer : 0, 'YER')"
                    ></span>
                </div>
            </div>

            <div x-show="officePaymentError !== ''" class="rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300" x-text="officePaymentError"></div>

            <form @submit.prevent="submitOfficePayment()" class="space-y-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">الحساب المستهدف للسداد</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="officePaymentForm.target_currency_code = 'SAR'"
                            class="h-10 rounded-xl border text-xs font-extrabold transition"
                            :class="officePaymentForm.target_currency_code === 'SAR'
                                ? 'bg-[#059669] border-[#059669] text-white'
                                : 'bg-[#F8FAFC] dark:bg-[#1A222C] border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-slate-300'"
                        >حساب السعودي (ر.س)</button>
                        <button
                            type="button"
                            @click="officePaymentForm.target_currency_code = 'YER'"
                            class="h-10 rounded-xl border text-xs font-extrabold transition"
                            :class="officePaymentForm.target_currency_code === 'YER'
                                ? 'bg-[#D97706] border-[#D97706] text-white'
                                : 'bg-[#F8FAFC] dark:bg-[#1A222C] border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-slate-300'"
                        >حساب اليمني (ر.ي)</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-7 space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">العملة المستلمة</label>
                        <select
                            x-model="officePaymentForm.currency_code"
                            class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pe-8 ps-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                            <template x-for="cur in currencies.filter(function(c){ return c.is_active; })" :key="cur.code">
                                <option :value="cur.code" x-text="cur.name_ar + ' (' + cur.code + ') — ' + formatCurrencyRateRelation(cur)"></option>
                            </template>
                        </select>
                    </div>

                    <div class="sm:col-span-5 space-y-1.5">
                        <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">المبلغ المستلم</label>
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

                <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 p-3 space-y-1.5 text-xs">
                    <div x-show="officePaymentForm.currency_code !== officePaymentForm.target_currency_code" class="flex items-center justify-between">
                        <span class="font-bold text-[#64748B] dark:text-slate-300">سعر الصرف المعتمد:</span>
                        <span dir="ltr" class="font-extrabold text-[#1C2434] dark:text-slate-200" x-text="officePaymentRateRelationLabel"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-[#64748B] dark:text-slate-300" x-text="officePaymentForm.target_currency_code === 'YER' ? 'المخصوم من حساب اليمني:' : 'المخصوم من حساب السعودي:'"></span>
                        <span class="font-extrabold text-[#059669] dark:text-[#10B981] tabular-nums">
                            <span x-text="formatMoney(computedOfficePaymentTargetAmount)">0</span> <span x-text="currencySymbolFor(officePaymentForm.target_currency_code)">ر.س</span>
                        </span>
                    </div>
                    <div x-show="officePaymentTarget" class="flex items-center justify-between">
                        <span class="font-bold text-[#64748B] dark:text-slate-300">الرصيد المتوقع بعد التسديد:</span>
                        <span
                            class="font-extrabold tabular-nums"
                            x-text="formatBalanceLabel((Number(officePaymentTarget ? (officePaymentForm.target_currency_code === 'YER' ? (officePaymentTarget.balance_yer || 0) : officePaymentTarget.current_balance) : 0) || 0) - computedOfficePaymentTargetAmount, officePaymentForm.target_currency_code)"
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

    {{-- Modal: Official Invoice / Payment Archive Detail Modal --}}
    <div x-cloak x-show="archiveDetailModalOpen" class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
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
                                                    تصفية — خصم <span x-text="formatMoney(item.discount_amount)"></span> <span x-text="currencySymbolFor(archiveDetailItem.currency_code)">ر.س</span>
                                                </div>
                                            </td>
                                            <td class="py-2.5 px-3 text-center font-semibold tabular-nums text-[#64748B] dark:text-slate-300" x-text="formatNotificationItemQty(item)"></td>
                                            <td class="py-2.5 px-3 text-left font-extrabold tabular-nums text-[#1C2434] dark:text-white" x-text="formatMoney(item.line_total) + ' ' + currencySymbolFor(archiveDetailItem.currency_code)"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5 text-center tabular-nums">
                            <div class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3">
                                <div class="text-[11px] font-bold text-[#64748B]">الإجمالي</div>
                                <div class="text-sm font-extrabold text-[#1C2434] dark:text-white mt-0.5" x-text="formatMoney(archiveDetailItem.total_amount) + ' ' + currencySymbolFor(archiveDetailItem.currency_code)"></div>
                            </div>
                            <div class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3">
                                <div class="text-[11px] font-bold text-[#64748B]">المدفوع</div>
                                <div class="text-sm font-extrabold text-[#059669] dark:text-[#10B981] mt-0.5" x-text="formatMoney(archiveDetailItem.paid_amount) + ' ' + currencySymbolFor(archiveDetailItem.currency_code)"></div>
                            </div>
                            <div class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3">
                                <div class="text-[11px] font-bold text-[#64748B]">المتبقي الآجل</div>
                                <div class="text-sm font-extrabold mt-0.5" :class="Number(archiveDetailItem.remaining_amount) > 0 ? 'text-[#E11D48]' : 'text-[#059669]'" x-text="formatMoney(archiveDetailItem.remaining_amount) + ' ' + currencySymbolFor(archiveDetailItem.currency_code)"></div>
                            </div>
                        </div>

                        <div
                            x-show="archiveDetailItem.payment_currency_code && archiveDetailItem.payment_currency_code !== (archiveDetailItem.currency_code || 'SAR') && Number(archiveDetailItem.paid_amount_original || 0) > 0"
                            class="rounded-xl bg-emerald-50/70 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 p-3 text-xs space-y-1 tabular-nums"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-[#64748B] dark:text-slate-300">المدفوع فعلياً بالعملة:</span>
                                <span class="font-extrabold text-[#059669] dark:text-[#10B981]" x-text="formatMoney(archiveDetailItem.paid_amount_original) + ' ' + currencySymbolFor(archiveDetailItem.payment_currency_code)"></span>
                            </div>
                            <div class="flex items-center justify-between" x-show="Number(archiveDetailItem.rounding_diff_yer || 0) !== 0">
                                <span class="font-bold text-[#64748B] dark:text-slate-300">تسوية تقريب 100 ر.ي:</span>
                                <span dir="ltr" class="font-bold" x-text="(Number(archiveDetailItem.rounding_diff_yer) > 0 ? '+' : '') + formatMoney(archiveDetailItem.rounding_diff_yer) + ' ر.ي'"></span>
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

                        <div class="rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] p-4 space-y-2 text-xs tabular-nums">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-[#64748B]">المبلغ المستلم بالعملة:</span>
                                <span class="text-sm font-extrabold text-[#1C2434] dark:text-white">
                                    <span x-text="formatMoney(archiveDetailItem.amount)"></span> <span dir="ltr" x-text="archiveDetailItem.currency_code"></span>
                                </span>
                            </div>
                            <div x-show="archiveDetailItem.currency_code !== (archiveDetailItem.target_currency_code || 'SAR')" class="flex items-center justify-between">
                                <span class="font-bold text-[#64748B]">سعر الصرف المعتمد:</span>
                                <span dir="ltr" class="font-bold text-[#1C2434] dark:text-slate-200" x-text="formatCurrencyRateRelation({ code: archiveDetailItem.currency_code === 'SAR' ? 'YER' : archiveDetailItem.currency_code, exchange_rate: archiveDetailItem.exchange_rate })"></span>
                            </div>
                            <div x-show="archiveDetailItem.currency_code !== (archiveDetailItem.target_currency_code || 'SAR')" class="flex items-center justify-between pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                                <span class="font-extrabold text-[#1C2434] dark:text-white" x-text="'المبلغ المقيد في حساب ' + ((archiveDetailItem.target_currency_code || 'SAR') === 'YER' ? 'اليمني:' : 'السعودي:')"></span>
                                <span class="text-base font-extrabold text-[#059669] dark:text-[#10B981]" x-text="formatMoney(archiveDetailItem.target_amount != null ? archiveDetailItem.target_amount : (archiveDetailItem.amount_sar != null ? archiveDetailItem.amount_sar : archiveDetailItem.amount_yer)) + ' ' + currencySymbolFor(archiveDetailItem.target_currency_code || 'SAR')"></span>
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
                                <th class="py-2 px-3 text-left" x-text="'الإجمالي (' + currencySymbolFor(printDocument.data.currency_code) + ')'">الإجمالي</th>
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
                            <div class="text-[#64748B] font-bold">إجمالي الفاتورة</div>
                            <div class="text-sm font-extrabold mt-1" x-text="formatMoney(printDocument.data.total_amount) + ' ' + currencySymbolFor(printDocument.data.currency_code)"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-3">
                            <div class="text-[#64748B] font-bold">المدفوع</div>
                            <div class="text-sm font-extrabold text-[#059669] mt-1" x-text="formatMoney(printDocument.data.paid_amount) + ' ' + currencySymbolFor(printDocument.data.currency_code)"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-3">
                            <div class="text-[#64748B] font-bold">المتبقي</div>
                            <div class="text-sm font-extrabold mt-1" x-text="Number(printDocument.data.remaining_amount || 0) > 0.009 ? ('عليه ' + formatMoney(printDocument.data.remaining_amount) + ' ' + currencySymbolFor(printDocument.data.currency_code)) : 'خالص'"></div>
                        </div>
                    </div>

                    <div
                        x-show="printDocument.data.payment_currency_code && printDocument.data.payment_currency_code !== (printDocument.data.currency_code || 'SAR') && Number(printDocument.data.paid_amount_original || 0) > 0"
                        class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-2.5 text-xs flex items-center justify-between tabular-nums a4-avoid-break"
                    >
                        <span><strong>تفصيل السداد الفعلي:</strong> <span x-text="formatMoney(printDocument.data.paid_amount_original) + ' ' + currencySymbolFor(printDocument.data.payment_currency_code)"></span></span>
                        <span x-show="Number(printDocument.data.rounding_diff_yer || 0) !== 0" dir="ltr" x-text="'فارق تقريب 100 ر.ي: ' + (Number(printDocument.data.rounding_diff_yer) > 0 ? '+' : '') + formatMoney(printDocument.data.rounding_diff_yer) + ' ر.ي'"></span>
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

                    <table class="w-full text-right text-xs border border-[#CBD5E1] tabular-nums a4-avoid-break">
                        <tbody>
                            <tr class="bg-[#F8FAFC] border-b border-[#CBD5E1]">
                                <th class="py-2.5 px-4 font-bold w-1/3 border-l border-[#CBD5E1]">المبلغ المستلم بالعملة</th>
                                <td class="py-2.5 px-4 font-extrabold text-sm">
                                    <span x-text="formatMoney(printDocument.data.amount)"></span> <span dir="ltr" x-text="printDocument.data.currency_code"></span>
                                </td>
                            </tr>
                            <tr x-show="printDocument.data.currency_code !== (printDocument.data.target_currency_code || 'SAR')" class="border-b border-[#CBD5E1]">
                                <th class="py-2.5 px-4 font-bold border-l border-[#CBD5E1]">سعر الصرف المعتمد</th>
                                <td dir="ltr" class="py-2.5 px-4 font-bold text-right" x-text="formatCurrencyRateRelation({ code: printDocument.data.currency_code === 'SAR' ? 'YER' : printDocument.data.currency_code, exchange_rate: printDocument.data.exchange_rate })"></td>
                            </tr>
                            <tr x-show="printDocument.data.currency_code !== (printDocument.data.target_currency_code || 'SAR')" class="bg-[#F1F5F9]">
                                <th class="py-3 px-4 font-extrabold border-l border-[#CBD5E1]" x-text="'المقيد في حساب ' + ((printDocument.data.target_currency_code || 'SAR') === 'YER' ? 'اليمني' : 'السعودي')"></th>
                                <td class="py-3 px-4 font-extrabold text-base text-[#059669]" x-text="formatMoney(printDocument.data.target_amount != null ? printDocument.data.target_amount : (printDocument.data.amount_sar != null ? printDocument.data.amount_sar : printDocument.data.amount_yer)) + ' ' + currencySymbolFor(printDocument.data.target_currency_code || 'SAR')"></td>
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
                            <div class="text-[#64748B] font-bold">إجمالي عليه / له</div>
                            <div class="font-extrabold text-[#E11D48] mt-0.5" x-text="'عليه: ' + formatMoney(printDocument.data.summary ? printDocument.data.summary.total_debit : 0) + ' ' + currencySymbolFor(printDocument.data.currency_code || 'SAR')"></div>
                            <div class="font-extrabold text-[#059669]" x-text="'له: ' + formatMoney(printDocument.data.summary ? printDocument.data.summary.total_credit : 0) + ' ' + currencySymbolFor(printDocument.data.currency_code || 'SAR')"></div>
                        </div>
                        <div>
                            <div class="text-[#64748B] font-bold">الرصيد النهائي</div>
                            <div class="text-sm font-extrabold mt-1" x-text="formatBalanceLabel(printDocument.data.summary ? printDocument.data.summary.current_balance : 0, printDocument.data.currency_code || 'SAR')"></div>
                        </div>
                    </div>

                    <table class="w-full text-right text-xs border border-[#CBD5E1] tabular-nums">
                        <thead>
                            <tr class="bg-[#F1F5F9] border-b border-[#CBD5E1] font-extrabold text-[#0F172A]">
                                <th class="py-2 px-2.5 border-l border-[#CBD5E1]">التاريخ والوقت</th>
                                <th class="py-2 px-3 border-l border-[#CBD5E1]">البيان / المرجع</th>
                                <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center" x-text="'عليه (' + currencySymbolFor(printDocument.data.currency_code || 'SAR') + ')'">عليه</th>
                                <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center" x-text="'له (' + currencySymbolFor(printDocument.data.currency_code || 'SAR') + ')'">له</th>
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
                                    <td class="py-2 px-3 text-left font-extrabold whitespace-nowrap" x-text="formatBalanceLabel(entry.balance_after, entry.account_currency_code || printDocument.data.currency_code || 'SAR')"></td>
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
                            <div class="font-extrabold mt-1" x-text="formatMoney(printDocument.data.inventory_reconciliation ? printDocument.data.inventory_reconciliation.total_stock_charged_yer : 0) + ' ر.س'"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] p-2.5">
                            <div class="text-[#64748B] font-bold">إجمالي المبيعات</div>
                            <div class="font-extrabold mt-1" x-text="formatMoney(printDocument.data.financial_summary ? printDocument.data.financial_summary.total_sales_yer : 0) + ' ر.س'"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] p-2.5">
                            <div class="text-[#64748B] font-bold">الكاش المتوقع</div>
                            <div class="font-extrabold mt-1" x-text="formatMoney(printDocument.data.financial_summary ? printDocument.data.financial_summary.expected_cash_yer : 0) + ' ر.س'"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] p-2.5">
                            <div class="text-[#64748B] font-bold">النقد المُسلّم</div>
                            <div class="font-extrabold mt-1 text-[#059669]" x-text="printDocument.data.cycle && printDocument.data.cycle.actual_cash_yer !== null ? (formatMoney(printDocument.data.cycle.actual_cash_yer) + ' ر.س') : 'قيد التصفية'"></div>
                        </div>
                        <div class="rounded-lg border border-[#CBD5E1] p-2.5">
                            <div class="text-[#64748B] font-bold">الفارق النقدي</div>
                            <div class="font-extrabold mt-1" x-text="printDocument.data.cycle && printDocument.data.cycle.cash_variance_yer !== null ? ((Number(printDocument.data.cycle.cash_variance_yer) < 0 ? 'عجز ' : (Number(printDocument.data.cycle.cash_variance_yer) > 0 ? 'زيادة ' : 'مطابق ')) + formatMoney(Math.abs(Number(printDocument.data.cycle.cash_variance_yer))) + ' ر.س') : '—'"></div>
                        </div>
                    </div>

                    <div
                        x-show="printDocument.data.financial_summary && printDocument.data.financial_summary.expected_cash_by_currency"
                        class="rounded-lg border border-[#CBD5E1] p-3 text-xs tabular-nums a4-avoid-break space-y-1.5"
                    >
                        <div class="font-extrabold text-[#0F172A]">تفصيل الصناديق النقدية حسب العملة</div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                صندوق اليمني (ر.ي): متوقع <strong x-text="formatMoney(printDocument.data.financial_summary.expected_cash_by_currency.YER || 0)"></strong> ر.ي
                                <span x-show="printDocument.data.cycle && printDocument.data.cycle.delivered_cash_yer !== null"> • مُسلّم <strong x-text="formatMoney(printDocument.data.cycle.delivered_cash_yer)"></strong> ر.ي</span>
                            </div>
                            <div>
                                صندوق السعودي (ر.س): متوقع <strong x-text="formatMoney(printDocument.data.financial_summary.expected_cash_by_currency.SAR || 0)"></strong> ر.س
                                <span x-show="printDocument.data.cycle && printDocument.data.cycle.delivered_cash_sar !== null"> • مُسلّم <strong x-text="formatMoney(printDocument.data.cycle.delivered_cash_sar)"></strong> ر.س</span>
                            </div>
                        </div>
                    </div>

                    <div x-show="printDocument.data.van_stocks && printDocument.data.van_stocks.length > 0" class="space-y-2">
                        <div class="flex items-center justify-between text-xs font-extrabold">
                            <span>جدول البضاعة المتبقية في السيارة</span>
                            <span class="tabular-nums" x-text="'إجمالي القيمة: ' + formatMoney(printDocument.data.inventory_reconciliation ? printDocument.data.inventory_reconciliation.remaining_van_stock_value_yer : (printDocument.data.remaining_stock_value_yer || 0)) + ' ر.س'"></span>
                        </div>
                        <table class="w-full text-right text-xs border border-[#CBD5E1] tabular-nums">
                            <thead>
                                <tr class="bg-[#F1F5F9] border-b border-[#CBD5E1] font-extrabold">
                                    <th class="py-2 px-3 border-l border-[#CBD5E1]">الصنف</th>
                                    <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center">الوحدة الكبرى</th>
                                    <th class="py-2 px-2.5 border-l border-[#CBD5E1] text-center">الوحدات الصغرى</th>
                                    <th class="py-2 px-3 text-left">القيمة التقديرية (ر.س)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#CBD5E1]">
                                <template x-for="vs in (printDocument.data.van_stocks || [])" :key="'pcs-' + vs.product_id">
                                    <tr class="odd:bg-white even:bg-[#F8FAFC]">
                                        <td class="py-2 px-3 border-l border-[#CBD5E1] font-bold" x-text="vs.product_name"></td>
                                        <td class="py-2 px-2.5 border-l border-[#CBD5E1] text-center font-bold" x-text="vs.cartons_qty + ' ' + (vs.major_unit_name || vs.large_unit_name || 'كرتون')"></td>
                                        <td class="py-2 px-2.5 border-l border-[#CBD5E1] text-center" x-text="formatSmallUnitsCell(vs)"></td>
                                        <td class="py-2 px-3 text-left font-extrabold" x-text="formatMoney(vs.estimated_value_yer || 0)"></td>
                                    </tr>
                                </template>
                            </tbody>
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

    document.addEventListener('alpine:init', function () {
        var _adminConfirmCallback = null;

        Alpine.data('adminApp', function () {
            return {
                authenticated: Boolean(window.JawasAdminApi && window.JawasAdminApi.getToken()),
                adminProfile: window.JawasAdminApi ? window.JawasAdminApi.getStoredProfile() : null,
                isOnline: typeof navigator !== 'undefined' ? navigator.onLine !== false : true,
                darkMode: document.documentElement.classList.contains('dark'),
                activeTab: 'dashboard',
                sidebarOpen: false,
                sidebarCollapsed: false,
                notificationsOpen: false,
                profileMenuOpen: false,
                headerQuickSearch: '',
                canInstallPwa: false,
                deferredInstallPrompt: null,

                loginForm: { identifier: '', password: '' },
                showLoginPassword: false,
                loginSubmitting: false,
                loginError: '',

                hasSnapshot: false,
                loadingBootstrap: false,
                syncedAt: '',
                kpis: {},
                charts: {
                    sales_vs_collections_7d: [],
                    debt_by_region: [],
                    top_debt_customers: [],
                    other_debt_summary: { customers_count: 0, total_debt_yer: 0, percentage: 0 }
                },
                longestOpenCycles: [],
                recentInvoices: [],
                lastSeenInvoiceId: (function () {
                    try {
                        return Number(localStorage.getItem('jawas_admin_last_seen_invoice_id') || 0) || 0;
                    } catch (err) {
                        return 0;
                    }
                })(),
                sessionUnreadCutoffId: (function () {
                    try {
                        return Number(localStorage.getItem('jawas_admin_last_seen_invoice_id') || 0) || 0;
                    } catch (err) {
                        return 0;
                    }
                })(),
                selectedNotificationInvoice: null,
                hoveredDayIndex: null,
                hoveredDebtIndex: null,
                categories: [],
                products: [],
                currencies: [],
                settlementCycles: [],
                regions: [],
                distributors: [],
                recentActivity: [],
                activityFilter: 'all',
                customers: [],
                recentPayments: [],
                auditLogs: [],
                printTarget: '',

                customerSearch: '',
                customerRegionFilter: '',
                customerBalanceFilter: 'all',
                customerActiveFilter: 'all',
                customerModalOpen: false,
                customerSubmitting: false,
                customerFormError: '',
                customerForm: { id: null, name: '', region_id: '', phone_local: '', address: '', opening_balance: '0', is_active: true },

                officePaymentModalOpen: false,
                officePaymentTarget: null,
                officePaymentSubmitting: false,
                officePaymentError: '',
                officePaymentForm: { amount: '', currency_code: 'SAR', target_currency_code: 'SAR', notes: '' },

                customerReturnTab: 'customers',
                customerProfileTab: 'ledger',
                activeStatementCurrency: 'SAR',
                statementLoading: false,
                statementOfflineMode: false,
                statementCustomer: null,
                statementData: null,
                statementFilters: { type: '', from_date: '', to_date: '' },

                txSubTab: 'invoices',
                txLoading: false,
                txArchiveInvoices: null,
                txArchivePayments: null,
                txPagination: { current_page: 1, per_page: 40, total: 0, last_page: 1 },
                txFilters: {
                    search: '',
                    distributor_id: '',
                    region_id: '',
                    payment_type: '',
                    currency_code: '',
                    reprinted_only: false,
                    date_from: '',
                    date_to: ''
                },
                archiveDetailModalOpen: false,
                archiveDetailType: 'invoice',
                archiveDetailItem: null,
                archiveDetailLoading: false,

                auditLoading: false,
                auditArchiveItems: null,
                auditActionTypes: [],
                auditPagination: { current_page: 1, per_page: 50, total: 0, last_page: 1 },
                auditFilters: { search: '', action: '', severity: '', user_id: '', date_from: '', date_to: '' },

                productSearch: '',
                productFilter: 'all',
                productModalOpen: false,
                productSubmitting: false,
                productFormError: '',
                productForm: {
                    id: null,
                    category_id: '',
                    sku: '',
                    name: '',
                    currency_code: 'SAR',
                    is_carton_only: false,
                    units_per_carton_locked: false,
                    major_unit_name: 'كرتون',
                    small_unit_name: 'باكت',
                    large_unit_name: 'كرتون',
                    units_per_carton: 12,
                    carton_price: '',
                    small_unit_price: '',
                    is_active: true,
                    has_clearance: false,
                    clearance_carton_price: '',
                    clearance_max_cartons: 10
                },

                currencyModalOpen: false,
                currencySubmitting: false,
                currencyFormError: '',
                currencyForm: { code: '', name_ar: '', rate_mode: '', exchange_rate: '', is_active: true },

                cycleSearch: '',
                cycleFilter: 'open',
                openCycleModalOpen: false,
                openCycleSubmitting: false,
                openCycleFormError: '',
                openCycleForm: { distributor_id: '', notes: '' },

                cycleReturnTab: 'cycles',
                loadingCycleDetail: false,
                cycleDetailOfflineMode: false,
                selectedCycleDetail: null,
                cycleDetailsTab: 'overview',
                closeCycleForm: {
                    delivered_cash_yer: '',
                    delivered_cash_sar: '',
                    delivered_cash_usd: '',
                    actual_cash_yer: '',
                    remaining_stock_action: '',
                    open_next_cycle_immediately: false,
                    notes: ''
                },
                closingCycle: false,
                closeCycleError: '',

                distributorClearanceModalOpen: false,
                distributorClearanceSubmitting: false,
                distributorClearanceError: '',
                distributorClearanceTargetStock: null,
                distributorClearanceForm: { clearance_price: '', max_cartons: 1, reason: '' },

                distributorProfileLoading: false,
                distributorProfileOfflineMode: false,
                distributorProfileTab: 'stocks',
                distributorProfileTarget: null,
                distributorProfileData: null,

                printDocument: { type: '', data: null, printedAt: '' },

                photoLightboxOpen: false,
                loadingPhoto: false,
                photoLightboxTitle: '',
                photoLightboxUrl: '',
                photoLightboxError: '',

                outboxItems: [],
                syncing: false,
                outboxModalOpen: false,
                isRefreshing: false,
                lastAutoRefreshAt: 0,
                lastAutoRefreshedTab: 'dashboard',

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

                confirmModal: {
                    open: false,
                    title: '',
                    message: '',
                    targetLabel: '',
                    targetMeta: '',
                    confirmText: 'تأكيد',
                    cancelText: 'إلغاء',
                    variant: 'danger',
                    busy: false
                },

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

                    document.addEventListener('visibilitychange', function () {
                        if (document.visibilityState === 'visible') {
                            self.isOnline = typeof navigator !== 'undefined' ? navigator.onLine !== false : true;
                            self.refreshOnNavigation(self.activeTab, { source: 'focus' });
                        }
                    });
                    window.addEventListener('focus', function () {
                        self.isOnline = typeof navigator !== 'undefined' ? navigator.onLine !== false : true;
                        self.refreshOnNavigation(self.activeTab, { source: 'focus' });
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

                get productMajorUnit() {
                    return String((this.productForm && this.productForm.major_unit_name) || '').trim() || 'كرتون';
                },

                get cycleDetailStocks() {
                    if (!this.selectedCycleDetail) {
                        return [];
                    }
                    return Array.isArray(this.selectedCycleDetail.van_stocks)
                        ? this.selectedCycleDetail.van_stocks
                        : (Array.isArray(this.selectedCycleDetail.remaining_stock) ? this.selectedCycleDetail.remaining_stock : []);
                },

                get cycleDetailInvoices() {
                    if (!this.selectedCycleDetail) {
                        return [];
                    }
                    return Array.isArray(this.selectedCycleDetail.invoices)
                        ? this.selectedCycleDetail.invoices
                        : (Array.isArray(this.selectedCycleDetail.recent_invoices) ? this.selectedCycleDetail.recent_invoices : []);
                },

                get cycleDetailPayments() {
                    if (!this.selectedCycleDetail) {
                        return [];
                    }
                    return Array.isArray(this.selectedCycleDetail.payments)
                        ? this.selectedCycleDetail.payments
                        : (Array.isArray(this.selectedCycleDetail.recent_payments) ? this.selectedCycleDetail.recent_payments : []);
                },

                get statementShowCurrencyTabs() {
                    var cust = this.statementCustomer;
                    if (cust && Math.abs(Number(cust.balance_yer || 0)) > 0.009) {
                        return true;
                    }
                    if (this.statementData && this.statementData.ledgers && this.statementData.ledgers.YER) {
                        var yerEntries = this.statementData.ledgers.YER.entries;
                        if (Array.isArray(yerEntries) && yerEntries.length > 0) {
                            return true;
                        }
                    }
                    if (this.statementCustomerInvoices.some(function (i) { return String(i.currency_code || 'SAR').toUpperCase() === 'YER'; })) {
                        return true;
                    }
                    if (this.statementCustomerPayments.some(function (p) { return String(p.target_currency_code || 'SAR').toUpperCase() === 'YER'; })) {
                        return true;
                    }
                    return false;
                },

                get activeStatementCurrencySymbol() {
                    return this.currencySymbolFor(this.activeStatementCurrency || 'SAR');
                },

                get activeStatementSummary() {
                    if (!this.statementData) {
                        return null;
                    }
                    var curr = String(this.activeStatementCurrency || 'SAR').toUpperCase();
                    if (this.statementData.ledgers && this.statementData.ledgers[curr] && this.statementData.ledgers[curr].summary) {
                        return this.statementData.ledgers[curr].summary;
                    }
                    return this.statementData.summary || null;
                },

                get statementLedgerEntries() {
                    if (!this.statementData) {
                        return [];
                    }
                    var curr = String(this.activeStatementCurrency || 'SAR').toUpperCase();
                    if (this.statementData.ledgers && this.statementData.ledgers[curr] && Array.isArray(this.statementData.ledgers[curr].entries)) {
                        return this.statementData.ledgers[curr].entries;
                    }
                    return Array.isArray(this.statementData.ledger)
                        ? this.statementData.ledger
                        : (Array.isArray(this.statementData.entries) ? this.statementData.entries : []);
                },

                get statementCustomerInvoices() {
                    if (!this.statementData) {
                        return [];
                    }
                    return Array.isArray(this.statementData.invoices) ? this.statementData.invoices : [];
                },

                get statementCustomerPayments() {
                    if (!this.statementData) {
                        return [];
                    }
                    return Array.isArray(this.statementData.payments) ? this.statementData.payments : [];
                },

                get activePageTitle() {
                    if (this.activeTab === 'cycle-details') {
                        var cycObj = this.selectedCycleDetail && this.selectedCycleDetail.cycle ? this.selectedCycleDetail.cycle : null;
                        if (cycObj) {
                            return 'تفاصيل الدورة #' + cycObj.id + (cycObj.distributor_name ? (' — ' + cycObj.distributor_name) : '');
                        }
                        return 'تفاصيل وتصفية الدورة';
                    }
                    if (this.activeTab === 'cycles') {
                        return 'الدورات والعُهد';
                    }
                    if (this.activeTab === 'transactions') {
                        return 'فواتير المبيعات وسندات القبض';
                    }
                    if (this.activeTab === 'customer-profile') {
                        var cpName = this.statementCustomer && this.statementCustomer.name ? String(this.statementCustomer.name) : '';
                        return cpName ? ('ملف وكشف حساب البقالة — ' + cpName) : 'ملف وكشف حساب البقالة';
                    }
                    if (this.activeTab === 'customers') {
                        return 'البقالات والمديونيات';
                    }
                    if (this.activeTab === 'products') {
                        return 'المنتجات والأسعار';
                    }
                    if (this.activeTab === 'currencies') {
                        return 'العملات وأسعار الصرف';
                    }
                    if (this.activeTab === 'regions') {
                        return 'المناطق وخطوط السير';
                    }
                    if (this.activeTab === 'distributor-profile') {
                        var dpName = (this.distributorProfileData && this.distributorProfileData.distributor && this.distributorProfileData.distributor.name)
                            || (this.distributorProfileTarget && this.distributorProfileTarget.name)
                            || '';
                        return dpName ? ('ملف الموزع — ' + dpName) : 'ملف الموزع';
                    }
                    if (this.activeTab === 'distributors') {
                        return 'الموزعون الميدانيون';
                    }
                    if (this.activeTab === 'auditLogs') {
                        return 'سجل التدقيق والتنبيهات';
                    }
                    return 'لوحة التحكم';
                },

                get activePageSubtitle() {
                    if (this.activeTab === 'cycle-details') {
                        return 'جرد المخزون المتبقي، فواتير المبيعات، سندات القبض، والعُهد المستلمة';
                    }
                    if (this.activeTab === 'cycles') {
                        return 'مراجعة العُهد وفواتير المبيعات وتصفية دورات الموزعين';
                    }
                    if (this.activeTab === 'transactions') {
                        return 'الأرشيف الكامل لفواتير المبيعات وسندات القبض والطباعة الرسمية';
                    }
                    if (this.activeTab === 'customer-profile') {
                        return 'كشف الحساب الكامل منذ التسجيل، فواتير المبيعات، وسندات القبض';
                    }
                    if (this.activeTab === 'customers') {
                        return 'إدارة البقالات وكشوف الحسابات والتسديد المباشر';
                    }
                    if (this.activeTab === 'products') {
                        return 'إدارة الأصناف والتسعير وعروض التصفية';
                    }
                    if (this.activeTab === 'currencies') {
                        return 'أسعار الصرف المباشرة مقابل الريال اليمني (YER)';
                    }
                    if (this.activeTab === 'regions') {
                        return 'إدارة النطاق الجغرافي وتوزيع البقالات';
                    }
                    if (this.activeTab === 'distributor-profile') {
                        return 'تفاصيل المخزون والمبيعات والدورات وخط السير';
                    }
                    if (this.activeTab === 'distributors') {
                        return 'إدارة الحسابات، خطوط السير، وأجهزة الدخول';
                    }
                    if (this.activeTab === 'auditLogs') {
                        return 'متابعة الأحداث الأمنية والتنبيهات الحرجة';
                    }
                    return 'المؤشرات المباشرة، المديونيات، والتنبيهات';
                },

                get adminInitials() {
                    var name = this.adminProfile && this.adminProfile.name ? String(this.adminProfile.name).trim() : 'مدير';
                    return name.charAt(0) || 'م';
                },

                get unreadInvoicesCount() {
                    var lastSeen = Number(this.lastSeenInvoiceId || 0);
                    var list = Array.isArray(this.recentInvoices) ? this.recentInvoices : [];
                    var count = 0;
                    for (var i = 0; i < list.length; i++) {
                        if (Number(list[i].id) > lastSeen) {
                            count++;
                        }
                    }
                    return count;
                },

                get bellAlertCount() {
                    return this.unreadInvoicesCount;
                },

                get highestRecentInvoiceId() {
                    var list = Array.isArray(this.recentInvoices) ? this.recentInvoices : [];
                    var maxId = 0;
                    for (var i = 0; i < list.length; i++) {
                        var idVal = Number(list[i].id) || 0;
                        if (idVal > maxId) {
                            maxId = idVal;
                        }
                    }
                    return maxId;
                },

                isInvoiceUnreadInBell: function (inv) {
                    if (!inv) {
                        return false;
                    }
                    return (Number(inv.id) || 0) > Number(this.sessionUnreadCutoffId || 0);
                },

                markAllInvoicesAsRead: function (syncVisualCutoff) {
                    var maxId = this.highestRecentInvoiceId;
                    if (maxId > Number(this.lastSeenInvoiceId || 0)) {
                        this.lastSeenInvoiceId = maxId;
                        try {
                            localStorage.setItem('jawas_admin_last_seen_invoice_id', String(maxId));
                        } catch (err) {}
                    }
                    if (syncVisualCutoff === true) {
                        this.sessionUnreadCutoffId = Number(this.lastSeenInvoiceId || 0);
                    }
                },

                toggleNotificationBell: function () {
                    if (this.notificationsOpen) {
                        this.closeNotificationBell();
                        return;
                    }
                    this.sessionUnreadCutoffId = Number(this.lastSeenInvoiceId || 0);
                    this.notificationsOpen = true;
                    this.profileMenuOpen = false;
                    this.markAllInvoicesAsRead(false);
                    this.refreshOnNavigation(this.activeTab, { source: 'bell' });
                },

                closeNotificationBell: function () {
                    this.notificationsOpen = false;
                    this.sessionUnreadCutoffId = Number(this.lastSeenInvoiceId || 0);
                },

                openNotificationInvoicePreview: function (inv) {
                    this.notificationsOpen = false;
                    this.markAllInvoicesAsRead(true);
                    this.selectedNotificationInvoice = inv || null;
                },

                closeNotificationInvoicePreview: function () {
                    this.selectedNotificationInvoice = null;
                },

                formatNotificationItemQty: function (item) {
                    return this.formatVanStockQty(item);
                },

                get filteredActivity() {
                    var list = Array.isArray(this.recentActivity) ? this.recentActivity : [];
                    if (this.activityFilter === 'alerts') {
                        return list.filter(function (item) {
                            return Boolean(item.is_red_flag);
                        });
                    }
                    return list;
                },

                syncHeaderQuickSearch: function () {
                    if (this.activeTab === 'regions') {
                        this.regionSearch = this.headerQuickSearch;
                    } else if (this.activeTab === 'distributors') {
                        this.distributorSearch = this.headerQuickSearch;
                    } else if (this.activeTab === 'products') {
                        this.productSearch = this.headerQuickSearch;
                    } else if (this.activeTab === 'cycles') {
                        this.cycleSearch = this.headerQuickSearch;
                    } else if (this.activeTab === 'customers') {
                        this.customerSearch = this.headerQuickSearch;
                    } else if (this.activeTab === 'transactions') {
                        this.txFilters.search = this.headerQuickSearch;
                        this.applyTransactionFilters(1);
                    } else if (this.activeTab === 'auditLogs') {
                        this.auditFilters.search = this.headerQuickSearch;
                        this.loadAuditLogsFromServer(1);
                    }
                },

                jumpFromHeaderSearch: function () {
                    var q = String(this.headerQuickSearch || '').trim();
                    if (!q) {
                        return;
                    }
                    if (this.activeTab === 'dashboard') {
                        this.distributorSearch = q;
                        this.selectTab('distributors');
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
                    var chartsObj = snap.charts && typeof snap.charts === 'object' ? snap.charts : {};
                    var otherSummaryObj = chartsObj.other_debt_summary && typeof chartsObj.other_debt_summary === 'object'
                        ? chartsObj.other_debt_summary
                        : {};
                    this.charts = {
                        sales_vs_collections_7d: Array.isArray(chartsObj.sales_vs_collections_7d) ? chartsObj.sales_vs_collections_7d : [],
                        debt_by_region: Array.isArray(chartsObj.debt_by_region) ? chartsObj.debt_by_region : [],
                        top_debt_customers: Array.isArray(chartsObj.top_debt_customers) ? chartsObj.top_debt_customers : [],
                        other_debt_summary: {
                            customers_count: Number(otherSummaryObj.customers_count) || 0,
                            total_debt_yer: Number(otherSummaryObj.total_debt_yer) || 0,
                            percentage: Number(otherSummaryObj.percentage) || 0
                        }
                    };
                    var mergePendingOfflineItems = function (serverList, currentList) {
                        var serverRows = Array.isArray(serverList) ? serverList : [];
                        var outboxSet = {};
                        (Array.isArray(self.outboxItems) ? self.outboxItems : []).forEach(function (item) {
                            if (item && item.client_uuid) {
                                outboxSet['offline_' + item.client_uuid] = true;
                            }
                        });
                        var preserved = (Array.isArray(currentList) ? currentList : []).filter(function (row) {
                            return row && row.pending_sync && typeof row.id === 'string' && outboxSet[row.id];
                        });
                        return preserved.concat(serverRows);
                    };

                    var self = this;
                    this.longestOpenCycles = Array.isArray(snap.longest_open_cycles) ? snap.longest_open_cycles : [];
                    this.recentInvoices = Array.isArray(snap.recent_invoices) ? snap.recent_invoices : [];
                    this.recentPayments = Array.isArray(snap.recent_payments) ? snap.recent_payments : [];
                    this.categories = Array.isArray(snap.categories) ? snap.categories : [];
                    this.customers = mergePendingOfflineItems(snap.customers, this.customers);
                    this.products = mergePendingOfflineItems(snap.products, this.products);
                    this.currencies = Array.isArray(snap.currencies) ? snap.currencies : [];
                    this.settlementCycles = mergePendingOfflineItems(snap.settlement_cycles, this.settlementCycles);
                    this.regions = mergePendingOfflineItems(snap.regions, this.regions);
                    this.distributors = mergePendingOfflineItems(snap.distributors, this.distributors);
                    this.recentActivity = Array.isArray(snap.recent_activity) ? snap.recent_activity : [];
                    this.auditLogs = Array.isArray(snap.audit_logs) ? snap.audit_logs : [];
                },

                persistLocalSnapshot: function () {
                    var snap = {
                        admin: this.adminProfile,
                        synced_at: this.syncedAt,
                        kpis: this.kpis,
                        charts: this.charts,
                        longest_open_cycles: this.longestOpenCycles,
                        recent_invoices: this.recentInvoices,
                        recent_payments: this.recentPayments,
                        categories: this.categories,
                        customers: this.customers,
                        products: this.products,
                        currencies: this.currencies,
                        settlement_cycles: this.settlementCycles,
                        regions: this.regions,
                        distributors: this.distributors,
                        recent_activity: this.recentActivity,
                        audit_logs: this.auditLogs
                    };
                    return window.JawasAdminOffline.saveSnapshot(snap);
                },

                selectTab: function (tab) {
                    if (!tab) {
                        return Promise.resolve();
                    }
                    this.activeTab = tab;
                    this.sidebarOpen = false;
                    return this.refreshOnNavigation(tab, { source: 'tab' });
                },

                switchCycleFilter: function (filter) {
                    this.cycleFilter = filter || 'open';
                    return this.refreshOnNavigation('cycles', { source: 'filter' });
                },

                refreshOnNavigation: function (targetTab, options) {
                    var self = this;
                    var opts = (typeof options === 'object' && options !== null) ? options : {};
                    var tab = targetTab || this.activeTab || 'dashboard';
                    var source = opts.source || 'tab';

                    if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                        this.isOnline = false;
                        return Promise.resolve();
                    }

                    if (!this.authenticated || !this.isOnline || !window.JawasAdminApi || !window.JawasAdminApi.getToken()) {
                        return Promise.resolve();
                    }

                    if (this.isRefreshing || this.syncing || this.loadingBootstrap) {
                        return Promise.resolve();
                    }

                    var nowMs = Date.now();
                    var elapsed = nowMs - (Number(this.lastAutoRefreshAt) || 0);
                    var isDifferentTab = tab !== this.lastAutoRefreshedTab;

                    if (source === 'focus') {
                        if (elapsed < 4000) {
                            return Promise.resolve();
                        }
                    } else if (source === 'bell') {
                        if (elapsed < 3000) {
                            return Promise.resolve();
                        }
                    } else if (source === 'filter' || source === 'subtab') {
                        if (elapsed < 2000) {
                            return Promise.resolve();
                        }
                    } else if (!isDifferentTab && elapsed < 3000) {
                        return Promise.resolve();
                    }

                    this.lastAutoRefreshAt = nowMs;
                    this.lastAutoRefreshedTab = tab;
                    this.isRefreshing = true;

                    var jobs = [this.refreshBootstrap({ silent: true })];

                    if (tab === 'transactions') {
                        jobs.push(this.applyTransactionFilters(this.txPagination.current_page || 1, { silent: true }));
                    } else if (tab === 'auditLogs') {
                        jobs.push(this.loadAuditLogsFromServer(this.auditPagination.current_page || 1, { silent: true }));
                    } else if (tab === 'distributor-profile' && this.distributorProfileTarget && this.distributorProfileTarget.id) {
                        jobs.push(this.refreshOpenDistributorProfileSilently());
                    }

                    if (this.activeTab === 'cycle-details' && this.selectedCycleDetail && this.selectedCycleDetail.cycle && this.selectedCycleDetail.cycle.id) {
                        jobs.push(this.refreshOpenCycleDetailSilently());
                    }

                    if (this.activeTab === 'customer-profile' && this.statementCustomer && this.statementCustomer.id) {
                        jobs.push(this.loadCustomerStatement({ silent: true }));
                    }

                    return Promise.all(jobs).catch(function () {
                        // Silently retain cached snapshot if background network calls fail
                    }).finally(function () {
                        self.isRefreshing = false;
                    });
                },

                refreshOpenDistributorProfileSilently: function () {
                    var self = this;
                    var target = this.distributorProfileTarget;
                    if (!this.isOnline || !target || !target.id || String(target.id).indexOf('offline_') === 0) {
                        return Promise.resolve();
                    }
                    return window.JawasAdminApi.fetchDistributorProfile(target.id).then(function (res) {
                        if (res.ok && res.data && self.activeTab === 'distributor-profile') {
                            self.distributorProfileData = res.data;
                            self.distributorProfileOfflineMode = false;
                        }
                    }).catch(function () {});
                },

                refreshOpenCycleDetailSilently: function () {
                    var self = this;
                    if (!this.isOnline || !this.selectedCycleDetail || !this.selectedCycleDetail.cycle || !this.selectedCycleDetail.cycle.id) {
                        return Promise.resolve();
                    }
                    return window.JawasAdminApi.fetchCycleDetail(this.selectedCycleDetail.cycle.id).then(function (res) {
                        if (res.ok && res.data && self.activeTab === 'cycle-details') {
                            self.selectedCycleDetail = res.data;
                            self.cycleDetailOfflineMode = false;
                        }
                    }).catch(function () {});
                },

                refreshBootstrap: function (options) {
                    var self = this;
                    var opts = (typeof options === 'object' && options !== null)
                        ? options
                        : { showToast: Boolean(options), silent: !options };

                    if (!this.authenticated) {
                        return Promise.resolve();
                    }

                    if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                        this.isOnline = false;
                        return Promise.resolve();
                    }

                    this.loadingBootstrap = true;
                    var hasPendingOutbox = (this.outboxItems || []).some(function (item) {
                        return item && item.status === 'pending';
                    });

                    var bootstrapPromise = hasPendingOutbox
                        ? window.JawasAdminOffline.flushOutbox(false).then(function (syncRes) {
                            self.loadOutbox();
                            if (syncRes && syncRes.ok && syncRes.bootstrap) {
                                return { ok: true, isNetworkError: false, data: syncRes.bootstrap, syncedFirst: true };
                            }
                            return window.JawasAdminApi.fetchBootstrap();
                        })
                        : window.JawasAdminApi.fetchBootstrap();

                    return bootstrapPromise.then(function (res) {
                        self.loadingBootstrap = false;
                        if (res && res.ok && res.data) {
                            self.lastAutoRefreshAt = Date.now();
                            self.lastAutoRefreshedTab = self.activeTab || 'dashboard';
                            self.applySnapshot(res.data);
                            if (!res.syncedFirst) {
                                window.JawasAdminOffline.saveSnapshot(res.data);
                            }
                            if (opts.showToast) {
                                self.notify('تم تحديث بيانات الإدارة بنجاح ✓', 'success');
                            }
                        } else if (res && res.isNetworkError) {
                            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                                self.isOnline = false;
                            }
                        } else if (opts.showToast && !opts.silent) {
                            self.notify((res && res.message) ? res.message : 'تعذر تحديث البيانات.', 'error');
                        }
                    }).catch(function () {
                        self.loadingBootstrap = false;
                        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                            self.isOnline = false;
                        }
                    });
                },

                sanitizeLoginPhone: function () {
                    var raw = this.loginForm.identifier || '';
                    var str = (window.JawasAdminApi && typeof window.JawasAdminApi.toWesternDigits === 'function')
                        ? window.JawasAdminApi.toWesternDigits(raw)
                        : String(raw);
                    var digits = str.replace(/[^0-9]/g, '');
                    if (digits.indexOf('00967') === 0) {
                        digits = digits.slice(5);
                    } else if (digits.indexOf('967') === 0 && digits.length >= 12) {
                        digits = digits.slice(3);
                    }
                    if (digits.length > 9 && digits.charAt(0) === '0') {
                        digits = digits.slice(1);
                    }
                    this.loginForm.identifier = digits.slice(0, 9);
                },

                handleLoginPhonePaste: function (event) {
                    var clipboard = event && event.clipboardData ? event.clipboardData : window.clipboardData;
                    var pasted = clipboard ? clipboard.getData('text') : '';
                    this.loginForm.identifier = pasted;
                    this.sanitizeLoginPhone();
                },

                submitLogin: function () {
                    var self = this;
                    this.loginError = '';
                    this.sanitizeLoginPhone();

                    if (!/^7\d{8}$/.test(this.loginForm.identifier)) {
                        this.loginError = 'يرجى إدخال رقم هاتف صحيح مكون من 9 أرقام بدون رمز الدولة';
                        return;
                    }

                    this.loginSubmitting = true;

                    window.JawasAdminApi.login(this.loginForm.identifier, this.loginForm.password).then(function (res) {
                        self.loginSubmitting = false;
                        if (!res.ok) {
                            self.loginError = res.message || 'رقم الهاتف أو كلمة المرور غير صحيحة';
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
                    this.notificationsOpen = false;
                    this.profileMenuOpen = false;
                    this.openConfirm({
                        title: 'تسجيل الخروج من لوحة الإدارة',
                        message: 'هل أنت متأكد من رغبتك في تسجيل الخروج من هذا الجهاز؟',
                        targetLabel: (this.adminProfile && this.adminProfile.name) ? this.adminProfile.name : 'حساب الإدارة',
                        confirmText: 'تسجيل الخروج',
                        variant: 'warning',
                        onConfirm: function () {
                            return window.JawasAdminApi.logout().finally(function () {
                                self.authenticated = false;
                                self.adminProfile = null;
                                self.notify('تم تسجيل الخروج بأمان.', 'success');
                            });
                        }
                    });
                },

                get formattedSyncTime() {
                    return this.syncedAt ? this.formatDateTime(this.syncedAt) : 'لم يُحدّث بعد';
                },

                get openCyclesCount() {
                    return (this.settlementCycles || []).filter(function (c) {
                        return c.status === 'open';
                    }).length;
                },

                get filteredProducts() {
                    var q = window.JawasAdminApi.normalizeArabicText(this.productSearch || '');
                    var filter = this.productFilter;
                    return (this.products || []).filter(function (p) {
                        if (filter === 'active' && !p.is_active) {
                            return false;
                        }
                        if (filter === 'inactive' && p.is_active) {
                            return false;
                        }
                        if (q !== '') {
                            var hay = window.JawasAdminApi.normalizeArabicText((p.name || '') + ' ' + (p.sku || '') + ' ' + (p.category_name || ''));
                            if (hay.indexOf(q) === -1) {
                                return false;
                            }
                        }
                        return true;
                    });
                },

                get filteredCycles() {
                    var q = window.JawasAdminApi.normalizeArabicText(this.cycleSearch || '');
                    var filter = this.cycleFilter;
                    return (this.settlementCycles || []).filter(function (c) {
                        if (filter === 'open' && c.status !== 'open') {
                            return false;
                        }
                        if (filter === 'closed' && c.status !== 'closed') {
                            return false;
                        }
                        if (q !== '') {
                            var regText = Array.isArray(c.regions) ? c.regions.join(' ') : '';
                            var hay = window.JawasAdminApi.normalizeArabicText(String(c.id || '') + ' ' + (c.distributor_name || '') + ' ' + (c.distributor_phone || '') + ' ' + regText);
                            if (hay.indexOf(q) === -1) {
                                return false;
                            }
                        }
                        return true;
                    });
                },

                get eligibleDistributorsForNewCycle() {
                    return (this.distributors || []).filter(function (d) {
                        return Boolean(d.is_active) && !d.active_cycle;
                    });
                },

                currencySymbolFor: function (code) {
                    var c = String(code || 'SAR').trim().toUpperCase();
                    if (c === 'SAR') {
                        return 'ر.س';
                    }
                    if (c === 'YER') {
                        return 'ر.ي';
                    }
                    if (c === 'USD') {
                        return '$';
                    }
                    return c;
                },

                rateModeForCurrency: function (code, storedMode, isBase) {
                    var c = String(code || 'SAR').trim().toUpperCase();
                    if (isBase || c === 'SAR') {
                        return 'base';
                    }
                    if (storedMode === 'units_per_sar' || storedMode === 'sar_per_unit') {
                        return storedMode;
                    }
                    return c === 'YER' ? 'units_per_sar' : 'sar_per_unit';
                },

                formatCurrencyRateRelation: function (curr) {
                    if (!curr) {
                        return '1 ر.س = 1.00 ر.س';
                    }
                    var code = String(curr.code || 'SAR').trim().toUpperCase();
                    var rate = Number(curr.exchange_rate) || 1;
                    var mode = this.rateModeForCurrency(code, curr.rate_mode, Boolean(curr.is_base));
                    var formatted = this.formatExchangeRate(rate);
                    if (mode === 'base') {
                        return '1 ر.س = 1.00 ر.س';
                    }
                    if (mode === 'units_per_sar') {
                        return '1 ر.س = ' + formatted + ' ' + this.currencySymbolFor(code);
                    }
                    return '1 ' + this.currencySymbolFor(code) + ' = ' + formatted + ' ر.س';
                },

                convertAmountToSar: function (amount, code, rate, storedMode) {
                    var amt = Math.max(0, Number(amount) || 0);
                    if (amt <= 0) {
                        return 0;
                    }
                    var mode = this.rateModeForCurrency(code, storedMode, false);
                    if (mode === 'base') {
                        return Math.round(amt * 100) / 100;
                    }
                    var r = Math.max(0.0001, Number(rate) || 1);
                    if (mode === 'units_per_sar') {
                        return Math.round((amt / r) * 100) / 100;
                    }
                    return Math.round((amt * r) * 100) / 100;
                },

                cycleExpectedBox: function (code) {
                    var c = String(code || 'SAR').trim().toUpperCase();
                    var boxes = (this.selectedCycleDetail && this.selectedCycleDetail.financial_summary && this.selectedCycleDetail.financial_summary.expected_cash_by_currency) || null;
                    if (boxes && boxes[c] !== undefined) {
                        return Number(boxes[c]) || 0;
                    }
                    if (c === 'SAR' && this.selectedCycleDetail && this.selectedCycleDetail.financial_summary) {
                        return Number(this.selectedCycleDetail.financial_summary.expected_cash_yer || 0);
                    }
                    return 0;
                },

                fillExpectedCashBoxes: function () {
                    this.closeCycleForm.delivered_cash_yer = String(this.cycleExpectedBox('YER'));
                    this.closeCycleForm.delivered_cash_sar = String(this.cycleExpectedBox('SAR'));
                    this.closeCycleForm.delivered_cash_usd = this.cycleExpectedBox('USD') > 0 ? String(this.cycleExpectedBox('USD')) : '';
                },

                liveCashBoxVariance: function (code) {
                    var c = String(code || 'YER').trim().toUpperCase();
                    var field = c === 'YER' ? 'delivered_cash_yer' : (c === 'SAR' ? 'delivered_cash_sar' : 'delivered_cash_usd');
                    var raw = this.closeCycleForm ? this.closeCycleForm[field] : '';
                    if (raw === '' || raw === null || raw === undefined || isNaN(Number(raw))) {
                        return null;
                    }
                    return Math.round((Number(raw) - this.cycleExpectedBox(c)) * 100) / 100;
                },

                get liveCycleVariance() {
                    var raw = this.closeCycleForm ? this.closeCycleForm.delivered_cash_sar : '';
                    if (raw === '' || raw === null || raw === undefined || isNaN(Number(raw))) {
                        return null;
                    }
                    return this.liveCashBoxVariance('SAR');
                },

                /* ---------------- Products CRUD (Online + Offline) ---------------- */
                setProductMajorUnit: function (unitName) {
                    var clean = String(unitName || '').trim() || 'كرتون';
                    this.productForm.major_unit_name = clean;
                    this.productForm.large_unit_name = clean;
                    if (this.productForm.is_carton_only && !this.productForm.units_per_carton_locked) {
                        this.productForm.small_unit_name = clean;
                    }
                },

                syncMajorUnitName: function () {
                    var clean = String(this.productForm.major_unit_name || '').trim() || 'كرتون';
                    this.productForm.large_unit_name = clean;
                    if (this.productForm.is_carton_only && !this.productForm.units_per_carton_locked) {
                        this.productForm.small_unit_name = clean;
                    }
                },

                openCreateProductModal: function () {
                    this.productFormError = '';
                    var defaultCatId = (this.categories && this.categories.length > 0) ? String(this.categories[0].id) : '';
                    this.productForm = {
                        id: null,
                        category_id: defaultCatId,
                        sku: '',
                        name: '',
                        currency_code: 'SAR',
                        is_carton_only: false,
                        units_per_carton_locked: false,
                        major_unit_name: 'كرتون',
                        small_unit_name: 'باكت',
                        large_unit_name: 'كرتون',
                        units_per_carton: 12,
                        carton_price: '',
                        small_unit_price: '',
                        is_active: true,
                        has_clearance: false,
                        clearance_carton_price: '',
                        clearance_max_cartons: 10
                    };
                    this.productModalOpen = true;
                },

                openEditProductModal: function (prod) {
                    this.productFormError = '';
                    var isLocked = Boolean(prod.units_per_carton_locked);
                    var rawUnits = Number(prod.units_per_carton) || 12;
                    var isCartonOnly = Boolean(prod.is_carton_only) || rawUnits === 1;
                    var majorUnit = prod.major_unit_name || prod.large_unit_name || 'كرتون';
                    this.productForm = {
                        id: prod.id,
                        category_id: prod.category_id ? String(prod.category_id) : '',
                        sku: prod.sku || '',
                        name: prod.name || '',
                        currency_code: String(prod.currency_code || 'SAR').toUpperCase() === 'YER' ? 'YER' : 'SAR',
                        is_carton_only: isCartonOnly,
                        units_per_carton_locked: isLocked,
                        major_unit_name: majorUnit,
                        small_unit_name: prod.small_unit_name || (isCartonOnly && rawUnits === 1 ? majorUnit : 'باكت'),
                        large_unit_name: majorUnit,
                        units_per_carton: rawUnits,
                        carton_price: prod.carton_price || '',
                        small_unit_price: prod.small_unit_price || (isCartonOnly ? (prod.carton_price || '') : ''),
                        is_active: Boolean(prod.is_active),
                        has_clearance: Boolean(prod.has_clearance),
                        clearance_carton_price: prod.clearance_carton_price || '',
                        clearance_max_cartons: prod.clearance_max_cartons || 10
                    };
                    this.productModalOpen = true;
                },

                toggleProductCartonOnly: function () {
                    if (this.productForm.units_per_carton_locked) {
                        return;
                    }
                    var majorUnit = this.productMajorUnit;
                    if (this.productForm.is_carton_only) {
                        this.productForm.units_per_carton = 1;
                        this.productForm.small_unit_name = majorUnit;
                        this.productForm.small_unit_price = this.productForm.carton_price || '';
                    } else {
                        if (Number(this.productForm.units_per_carton) === 1) {
                            this.productForm.units_per_carton = 12;
                        }
                        if (!this.productForm.small_unit_name || this.productForm.small_unit_name === majorUnit || this.productForm.small_unit_name === 'كرتون') {
                            this.productForm.small_unit_name = 'باكت';
                        }
                        if (String(this.productForm.small_unit_price || '') === String(this.productForm.carton_price || '')) {
                            this.productForm.small_unit_price = '';
                        }
                    }
                },

                syncCartonOnlyPrice: function () {
                    if (this.productForm.is_carton_only && !this.productForm.units_per_carton_locked) {
                        this.productForm.units_per_carton = 1;
                        this.productForm.small_unit_name = this.productMajorUnit;
                        this.productForm.small_unit_price = this.productForm.carton_price;
                    }
                },

                submitSaveProduct: function () {
                    var self = this;
                    var isCartonOnly = Boolean(this.productForm.is_carton_only);
                    var isLocked = Boolean(this.productForm.units_per_carton_locked);
                    var majorUnit = String(this.productForm.major_unit_name || '').trim() || 'كرتون';
                    this.productForm.major_unit_name = majorUnit;
                    this.productForm.large_unit_name = majorUnit;
                    if (isCartonOnly && !isLocked) {
                        this.productForm.units_per_carton = 1;
                        this.productForm.small_unit_name = majorUnit;
                        this.productForm.small_unit_price = this.productForm.carton_price;
                    }
                    var cleanName = String(this.productForm.name || '').trim();
                    var units = Number(this.productForm.units_per_carton) || (isCartonOnly ? 1 : 0);
                    var cartonPrice = Number(this.productForm.carton_price) || 0;
                    var smallPrice = (isCartonOnly && !isLocked)
                        ? cartonPrice
                        : (Number(this.productForm.small_unit_price) || (isCartonOnly ? cartonPrice : 0));
                    if (cleanName.length < 2) {
                        this.productFormError = 'اسم المنتج يجب ألا يقل عن حرفين.';
                        return;
                    }
                    if (units < 1 || cartonPrice <= 0 || smallPrice <= 0) {
                        this.productFormError = isCartonOnly
                            ? ('يرجى إدخال سعر ' + majorUnit + ' (> 0).')
                            : ('يرجى التحقق من التعبئة وأسعار ' + majorUnit + ' والوحدة (> 0).');
                        return;
                    }
                    if (this.productForm.has_clearance) {
                        var clPrice = Number(this.productForm.clearance_carton_price) || 0;
                        if (clPrice <= 0 || clPrice >= cartonPrice) {
                            this.productFormError = 'سعر التصفية يجب أن يكون أكبر من صفر وأقل من السعر الأساسي.';
                            return;
                        }
                    }

                    var payload = {
                        category_id: this.productForm.category_id ? Number(this.productForm.category_id) : null,
                        sku: String(this.productForm.sku || '').trim() || null,
                        name: cleanName,
                        currency_code: String(this.productForm.currency_code || 'SAR').toUpperCase() === 'YER' ? 'YER' : 'SAR',
                        major_unit_name: majorUnit,
                        small_unit_name: String(this.productForm.small_unit_name || '').trim() || 'باكت',
                        large_unit_name: majorUnit,
                        units_per_carton: units,
                        is_carton_only: isCartonOnly,
                        carton_price: cartonPrice,
                        small_unit_price: smallPrice,
                        is_active: Boolean(this.productForm.is_active),
                        has_clearance: Boolean(this.productForm.has_clearance),
                        clearance_carton_price: this.productForm.has_clearance ? Number(this.productForm.clearance_carton_price) : null,
                        clearance_max_cartons: this.productForm.has_clearance ? (Number(this.productForm.clearance_max_cartons) || 10) : null,
                        device_created_at: window.JawasAdminApi.nowAdenIso()
                    };

                    var queueProductOffline = function () {
                        var isEdit = Boolean(self.productForm.id);
                        var clientUuid = window.JawasAdminApi.generateUuid();
                        var catObj = (self.categories || []).find(function (c) {
                            return String(c.id) === String(self.productForm.category_id);
                        });
                        if (!isEdit) {
                            var offlineId = 'offline_' + clientUuid;
                            self.products.unshift({
                                id: offlineId,
                                category_id: payload.category_id,
                                category_name: catObj ? catObj.name : 'أصناف',
                                sku: payload.sku,
                                name: payload.name,
                                currency_code: payload.currency_code,
                                major_unit_name: payload.major_unit_name,
                                small_unit_name: payload.small_unit_name,
                                large_unit_name: payload.large_unit_name,
                                units_per_carton: payload.units_per_carton,
                                is_carton_only: payload.is_carton_only || payload.units_per_carton === 1,
                                units_per_carton_locked: false,
                                carton_price: String(payload.carton_price),
                                small_unit_price: String(payload.small_unit_price),
                                is_active: payload.is_active,
                                has_clearance: payload.has_clearance,
                                clearance_carton_price: payload.clearance_carton_price ? String(payload.clearance_carton_price) : null,
                                active_distributor_clearances_count: 0,
                                pending_sync: true
                            });
                            window.JawasAdminOffline.enqueueOperation('product.create', payload, 'إضافة منتج: ' + payload.name, clientUuid);
                        } else {
                            var idx = self.products.findIndex(function (p) {
                                return String(p.id) === String(self.productForm.id);
                            });
                            if (idx !== -1) {
                                self.products[idx] = Object.assign({}, self.products[idx], payload, {
                                    carton_price: String(payload.carton_price),
                                    small_unit_price: String(payload.small_unit_price),
                                    clearance_carton_price: payload.clearance_carton_price ? String(payload.clearance_carton_price) : null,
                                    pending_sync: true
                                });
                            }
                            var opPayload = Object.assign({}, payload);
                            if (String(self.productForm.id).indexOf('offline_') === 0) {
                                opPayload.product_client_uuid = String(self.productForm.id).slice('offline_'.length);
                            } else {
                                opPayload.product_id = Number(self.productForm.id);
                            }
                            window.JawasAdminOffline.enqueueOperation('product.update', opPayload, 'تعديل منتج: ' + payload.name);
                        }
                        self.persistLocalSnapshot();
                        self.productSubmitting = false;
                        self.productModalOpen = false;
                        self.notify('تم حفظ المنتج محلياً وسيتم رفعه تلقائياً عند الاتصال.', 'warning');
                    };

                    this.productSubmitting = true;
                    this.productFormError = '';

                    if (!this.isOnline || (this.productForm.id && String(this.productForm.id).indexOf('offline_') === 0)) {
                        queueProductOffline();
                        return;
                    }

                    var isEditMode = Boolean(this.productForm.id);
                    var req = isEditMode
                        ? window.JawasAdminApi.updateProduct(this.productForm.id, payload)
                        : window.JawasAdminApi.createProduct(Object.assign({ client_uuid: window.JawasAdminApi.generateUuid() }, payload));

                    req.then(function (res) {
                        if (!res.ok && res.isNetworkError) {
                            queueProductOffline();
                            return;
                        }
                        self.productSubmitting = false;
                        if (!res.ok) {
                            self.productFormError = res.message || 'تعذر حفظ بيانات المنتج.';
                            return;
                        }
                        self.productModalOpen = false;
                        self.notify(isEditMode ? 'تم تحديث بيانات المنتج بنجاح ✓' : 'تمت إضافة المنتج بنجاح ✓', 'success');
                        self.refreshBootstrap(false);
                    });
                },

                submitToggleProduct: function (prod) {
                    var self = this;
                    if (!prod) {
                        return;
                    }
                    var isDisabling = Boolean(prod.is_active);
                    var queueToggleOffline = function () {
                        prod.is_active = !prod.is_active;
                        prod.pending_sync = true;
                        var payload = {};
                        if (String(prod.id).indexOf('offline_') === 0) {
                            payload.product_client_uuid = String(prod.id).slice('offline_'.length);
                        } else {
                            payload.product_id = Number(prod.id);
                        }
                        window.JawasAdminOffline.enqueueOperation('product.toggle', payload, (prod.is_active ? 'تفعيل منتج: ' : 'تعطيل منتج: ') + prod.name);
                        self.persistLocalSnapshot();
                        self.notify('تم حفظ تعديل حالة المنتج أوفلاين.', 'warning');
                    };

                    this.openConfirm({
                        title: isDisabling ? 'تعطيل المنتج' : 'تفعيل المنتج',
                        message: isDisabling
                            ? 'سيتم إخفاء هذا الصنف من عُهد ومبيعات الموزعين الجديدة مع بقاء السجلات السابقة.'
                            : 'سيصبح هذا الصنف متاحاً لعُهد ومبيعات الموزعين فوراً.',
                        targetLabel: prod.name || '',
                        targetMeta: prod.sku ? ('الرمز: ' + prod.sku) : '',
                        confirmText: isDisabling ? 'تأكيد التعطيل' : 'تأكيد التفعيل',
                        variant: isDisabling ? 'warning' : 'success',
                        onConfirm: function () {
                            if (!self.isOnline || String(prod.id).indexOf('offline_') === 0) {
                                queueToggleOffline();
                                return;
                            }
                            return window.JawasAdminApi.toggleProduct(prod.id).then(function (res) {
                                if (!res.ok && res.isNetworkError) {
                                    queueToggleOffline();
                                    return;
                                }
                                if (!res.ok) {
                                    self.notify(res.message, 'error');
                                    return;
                                }
                                self.notify(res.data && res.data.is_active ? 'تم تفعيل المنتج ✓' : 'تم تعطيل المنتج ✓', 'success');
                                self.refreshBootstrap(false);
                            });
                        }
                    });
                },

                /* ---------------- Currencies (Online + Offline) ---------------- */
                openEditCurrencyModal: function (curr) {
                    if (!curr || curr.is_base) {
                        return;
                    }
                    this.currencyFormError = '';
                    this.currencyForm = {
                        code: curr.code,
                        name_ar: curr.name_ar || curr.name,
                        rate_mode: this.rateModeForCurrency(curr.code, curr.rate_mode, Boolean(curr.is_base)),
                        exchange_rate: curr.exchange_rate,
                        is_active: Boolean(curr.is_active)
                    };
                    this.currencyModalOpen = true;
                },

                submitSaveCurrency: function () {
                    var self = this;
                    var rate = Number(this.currencyForm.exchange_rate) || 0;
                    if (rate <= 0) {
                        this.currencyFormError = 'سعر الصرف يجب أن يكون أكبر من صفر.';
                        return;
                    }

                    var payload = {
                        code: this.currencyForm.code,
                        exchange_rate: rate,
                        is_active: Boolean(this.currencyForm.is_active),
                        device_created_at: window.JawasAdminApi.nowAdenIso()
                    };

                    var queueCurrencyOffline = function () {
                        var idx = self.currencies.findIndex(function (c) {
                            return c.code === self.currencyForm.code;
                        });
                        if (idx !== -1) {
                            self.currencies[idx] = Object.assign({}, self.currencies[idx], {
                                exchange_rate: String(rate),
                                is_active: payload.is_active,
                                pending_sync: true
                            });
                        }
                        window.JawasAdminOffline.enqueueOperation(
                            'currency.update',
                            payload,
                            'تحديث سعر صرف ' + self.currencyForm.code + ': ' + rate
                        );
                        self.persistLocalSnapshot();
                        self.currencySubmitting = false;
                        self.currencyModalOpen = false;
                        self.notify('تم حفظ سعر الصرف محلياً وسيتم رفعه عند الاتصال.', 'warning');
                    };

                    this.currencySubmitting = true;
                    this.currencyFormError = '';

                    if (!this.isOnline) {
                        queueCurrencyOffline();
                        return;
                    }

                    window.JawasAdminApi.updateCurrency(this.currencyForm.code, payload).then(function (res) {
                        if (!res.ok && res.isNetworkError) {
                            queueCurrencyOffline();
                            return;
                        }
                        self.currencySubmitting = false;
                        if (!res.ok) {
                            self.currencyFormError = res.message || 'تعذر تحديث سعر الصرف.';
                            return;
                        }
                        self.currencyModalOpen = false;
                        self.notify('تم تحديث سعر الصرف بنجاح ✓', 'success');
                        self.refreshBootstrap(false);
                    });
                },

                /* ---------------- Settlement Cycles & Custodies ---------------- */
                openNewCycleModal: function (preselectedDistributorId) {
                    this.openCycleFormError = '';
                    var eligible = this.eligibleDistributorsForNewCycle;
                    var initialId = '';
                    if (preselectedDistributorId) {
                        initialId = String(preselectedDistributorId);
                    } else if (eligible.length > 0) {
                        initialId = String(eligible[0].id);
                    }
                    this.openCycleForm = {
                        distributor_id: initialId,
                        notes: ''
                    };
                    this.openCycleModalOpen = true;
                },

                submitOpenCycle: function () {
                    var self = this;
                    var distId = this.openCycleForm.distributor_id;
                    if (!distId) {
                        this.openCycleFormError = 'يرجى اختيار الموزع الميداني.';
                        return;
                    }

                    var distObj = (this.distributors || []).find(function (d) {
                        return String(d.id) === String(distId);
                    });

                    var payload = {
                        notes: String(this.openCycleForm.notes || '').trim() || null,
                        device_created_at: window.JawasAdminApi.nowAdenIso()
                    };

                    var queueOpenCycleOffline = function () {
                        var clientUuid = window.JawasAdminApi.generateUuid();
                        var opPayload = Object.assign({}, payload);
                        if (String(distId).indexOf('offline_') === 0) {
                            opPayload.distributor_client_uuid = String(distId).slice('offline_'.length);
                        } else {
                            opPayload.distributor_id = Number(distId);
                        }

                        var nowIso = window.JawasAdminApi.nowAdenIso();
                        var tempCycleId = 'offline_' + clientUuid;
                        var regionNames = distObj && Array.isArray(distObj.assigned_regions)
                            ? distObj.assigned_regions.map(function (r) { return r.name; })
                            : [];

                        self.settlementCycles.unshift({
                            id: tempCycleId,
                            distributor_id: distId,
                            distributor_name: distObj ? distObj.name : 'موزع',
                            distributor_phone: distObj ? (distObj.phone_local || distObj.phone) : '',
                            regions: regionNames,
                            status: 'open',
                            opened_at: nowIso,
                            closed_at: null,
                            days_open: 0,
                            hours_open: 0,
                            total_hours_open: 0,
                            severity: 'normal',
                            custodies_count: 0,
                            unmatched_custodies_count: 0,
                            invoices_count: 0,
                            total_sales_yer: 0,
                            expected_cash_yer: 0,
                            pending_sync: true
                        });

                        if (distObj) {
                            distObj.active_cycle = {
                                id: tempCycleId,
                                status: 'open',
                                opened_at: nowIso,
                                expected_cash: '0.00'
                            };
                        }

                        window.JawasAdminOffline.enqueueOperation(
                            'cycle.open',
                            opPayload,
                            'فتح دورة لموزع: ' + (distObj ? distObj.name : distId),
                            clientUuid
                        );
                        self.persistLocalSnapshot();
                        self.openCycleSubmitting = false;
                        self.openCycleModalOpen = false;
                        self.notify('تم تسجيل فتح الدورة محلياً وسيتم رفعها عند الاتصال.', 'warning');
                    };

                    this.openCycleSubmitting = true;
                    this.openCycleFormError = '';

                    if (!this.isOnline || String(distId).indexOf('offline_') === 0) {
                        queueOpenCycleOffline();
                        return;
                    }

                    window.JawasAdminApi.openCycle(Object.assign({
                        client_uuid: window.JawasAdminApi.generateUuid(),
                        distributor_id: Number(distId)
                    }, payload)).then(function (res) {
                        if (!res.ok && res.isNetworkError) {
                            queueOpenCycleOffline();
                            return;
                        }
                        self.openCycleSubmitting = false;
                        if (!res.ok) {
                            self.openCycleFormError = res.message || 'تعذر فتح دورة التصفية.';
                            return;
                        }
                        self.openCycleModalOpen = false;
                        self.notify('تم فتح دورة التصفية الجديدة بنجاح ✓', 'success');
                        self.refreshBootstrap(false);
                    });
                },

                openCycleAuditModalById: function (cycleId) {
                    var found = (this.settlementCycles || []).find(function (c) {
                        return String(c.id) === String(cycleId);
                    });
                    if (found) {
                        this.openCycleAuditModal(found);
                        return;
                    }
                    this.openCycleAuditModal({ id: cycleId, distributor_name: 'الموزع', status: 'open', expected_cash_yer: 0, total_sales_yer: 0 });
                },

                openCycleAuditModal: function (cycle) {
                    var self = this;
                    if (!cycle || String(cycle.id).indexOf('offline_') === 0) {
                        this.notify('هذه الدورة بانتظار المزامنة عند توفر الإنترنت.', 'warning');
                        return;
                    }

                    var prevTab = this.activeTab;
                    if (prevTab !== 'cycle-details') {
                        this.cycleReturnTab = prevTab === 'distributor-profile' ? 'distributor-profile' : 'cycles';
                    }

                    var cid = Number(cycle.id);
                    var offlineInvoices = (this.recentInvoices || []).filter(function (inv) {
                        return Number(inv.settlement_cycle_id) === cid;
                    });
                    var offlinePayments = (this.recentPayments || []).filter(function (pay) {
                        return !pay.is_office_payment && Number(pay.settlement_cycle_id) === cid;
                    });
                    var fallbackStocks = (this.distributorProfileData && this.distributorProfileData.active_cycle && Number(this.distributorProfileData.active_cycle.id) === cid && Array.isArray(this.distributorProfileData.van_stocks))
                        ? this.distributorProfileData.van_stocks
                        : [];

                    this.cycleDetailsTab = 'overview';
                    this.closeCycleForm = {
                        delivered_cash_yer: '',
                        delivered_cash_sar: '',
                        delivered_cash_usd: '',
                        actual_cash_yer: '',
                        remaining_stock_action: '',
                        open_next_cycle_immediately: false,
                        notes: ''
                    };
                    this.closeCycleError = '';
                    this.cycleDetailOfflineMode = false;
                    this.selectedCycleDetail = {
                        cycle: cycle,
                        custodies: [],
                        van_stocks: fallbackStocks,
                        remaining_stock: fallbackStocks,
                        invoices: offlineInvoices,
                        payments: offlinePayments,
                        carried_over_from_cycle: null,
                        remaining_stock_action: cycle.remaining_stock_action || 'none',
                        remaining_stock_value_yer: Number(cycle.remaining_stock_value_yer || 0),
                        remaining_stock_snapshot: Array.isArray(cycle.remaining_stock_snapshot) ? cycle.remaining_stock_snapshot : [],
                        carried_over_to_cycle_id: cycle.carried_over_to_cycle_id || null,
                        inventory_reconciliation: {
                            total_received_custodies_yer: Number(cycle.total_custodies_value_yer || 0),
                            carried_over_in_value_yer: 0,
                            total_stock_charged_yer: Number(cycle.total_custodies_value_yer || 0),
                            total_sales_yer: Number(cycle.total_sales_yer || 0),
                            remaining_van_stock_value_yer: Number(cycle.remaining_stock_value_yer || 0)
                        },
                        financial_summary: {
                            total_custodies_value_yer: Number(cycle.total_custodies_value_yer || 0),
                            total_sales_yer: Number(cycle.total_sales_yer || 0),
                            cash_sales_yer: 0,
                            credit_sales_yer: 0,
                            payments_collected_yer: Number(cycle.total_collections_yer || 0),
                            expected_cash_yer: Number(cycle.expected_cash_yer || 0),
                            currency_breakdown: []
                        },
                        recent_invoices: offlineInvoices,
                        recent_payments: offlinePayments
                    };
                    this.activeTab = 'cycle-details';
                    this.sidebarOpen = false;
                    this.lastAutoRefreshedTab = 'cycle-details';

                    if (!this.isOnline) {
                        this.cycleDetailOfflineMode = true;
                        this.loadingCycleDetail = false;
                        return;
                    }

                    this.loadingCycleDetail = true;
                    window.JawasAdminApi.fetchCycleDetail(cycle.id).then(function (res) {
                        self.loadingCycleDetail = false;
                        if (res.ok && res.data) {
                            self.selectedCycleDetail = res.data;
                            self.cycleDetailOfflineMode = false;
                        } else if (res.isNetworkError) {
                            self.cycleDetailOfflineMode = true;
                        } else {
                            self.notify(res.message || 'تعذر جلب تفاصيل الدورة.', 'error');
                        }
                    });
                },

                backFromCycleDetails: function () {
                    this.activeTab = this.cycleReturnTab || 'cycles';
                },

                submitCloseCycle: function () {
                    var self = this;
                    if (!this.isOnline) {
                        this.closeCycleError = 'إغلاق الدورة وتصفيتها يتطلب اتصالاً مباشراً بالإنترنت لضمان وصول جميع فواتير الموزع.';
                        return;
                    }
                    if (!this.selectedCycleDetail || !this.selectedCycleDetail.cycle) {
                        return;
                    }
                    var yerRaw = this.closeCycleForm.delivered_cash_yer;
                    var sarRaw = this.closeCycleForm.delivered_cash_sar;
                    var usdRaw = this.closeCycleForm.delivered_cash_usd;
                    if (
                        yerRaw === '' || isNaN(Number(yerRaw)) || Number(yerRaw) < 0
                        || sarRaw === '' || isNaN(Number(sarRaw)) || Number(sarRaw) < 0
                    ) {
                        this.closeCycleError = 'يرجى إدخال مبالغ النقد المُسلّم بالريال اليمني والسعودي (0 أو أكثر).';
                        return;
                    }

                    var hasRemainingStock = Array.isArray(this.selectedCycleDetail.van_stocks) && this.selectedCycleDetail.van_stocks.length > 0;
                    if (hasRemainingStock && ['carry_over', 'return_to_warehouse'].indexOf(this.closeCycleForm.remaining_stock_action) === -1) {
                        this.closeCycleError = 'يوجد مخزون متبقٍ في السيارة، يرجى تحديد مصير البضاعة (إرجاع للمستودع أو ترحيل للدورة القادمة).';
                        return;
                    }

                    this.closingCycle = true;
                    this.closeCycleError = '';
                    var cycleId = this.selectedCycleDetail.cycle.id;

                    var payload = {
                        delivered_cash_yer: Number(yerRaw),
                        delivered_cash_sar: Number(sarRaw),
                        delivered_cash_usd: usdRaw !== '' && !isNaN(Number(usdRaw)) ? Number(usdRaw) : 0,
                        notes: String(this.closeCycleForm.notes || '').trim() || null
                    };
                    if (hasRemainingStock) {
                        payload.remaining_stock_action = this.closeCycleForm.remaining_stock_action;
                        payload.open_next_cycle_immediately = this.closeCycleForm.remaining_stock_action === 'carry_over'
                            ? Boolean(this.closeCycleForm.open_next_cycle_immediately)
                            : false;
                    }

                    window.JawasAdminApi.closeCycle(cycleId, payload).then(function (res) {
                        self.closingCycle = false;
                        if (!res.ok) {
                            self.closeCycleError = res.message || 'تعذر إغلاق وتصفية الدورة.';
                            return;
                        }
                        self.selectedCycleDetail = res.data;
                        var toastMsg = (res.data && res.data.opened_cycle)
                            ? ('تم إغلاق الدورة وفتح الدورة الجديدة #' + res.data.opened_cycle.id + ' بالبضاعة المرحّلة ✓')
                            : 'تم اعتماد التصفية وإغلاق الدورة بنجاح ✓';
                        self.notify(toastMsg, 'success');
                        self.refreshBootstrap(false);
                    });
                },

                openCustodyPhotoLightbox: function (custody) {
                    var self = this;
                    this.closePhotoLightbox();
                    this.photoLightboxTitle = 'صورة الفاتورة الورقية #' + (custody.paper_invoice_number || '');
                    this.photoLightboxError = '';
                    this.photoLightboxOpen = true;
                    this.loadingPhoto = true;

                    window.JawasAdminApi.fetchCustodyPhotoBlobUrl(custody.id).then(function (res) {
                        self.loadingPhoto = false;
                        if (res.ok && res.objectUrl) {
                            self.photoLightboxUrl = res.objectUrl;
                        } else {
                            self.photoLightboxError = res.message || 'تعذر عرض الصورة.';
                        }
                    });
                },

                closePhotoLightbox: function () {
                    if (this.photoLightboxUrl && typeof URL !== 'undefined' && typeof URL.revokeObjectURL === 'function') {
                        try {
                            URL.revokeObjectURL(this.photoLightboxUrl);
                        } catch (err) {}
                    }
                    this.photoLightboxUrl = '';
                    this.photoLightboxError = '';
                    this.loadingPhoto = false;
                    this.photoLightboxOpen = false;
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
                    this.notificationsOpen = false;
                    this.profileMenuOpen = false;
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
                    if (!region) {
                        return;
                    }
                    var isDisabling = Boolean(region.is_active);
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

                    this.openConfirm({
                        title: isDisabling ? 'تعطيل المنطقة' : 'تفعيل المنطقة',
                        message: isDisabling
                            ? 'هل تريد تعطيل هذه المنطقة مؤقتاً؟ لن تظهر في خطوط السير النشطة عند الإضافة.'
                            : 'سيتم إعادة تفعيل هذه المنطقة في النظام وخطوط السير.',
                        targetLabel: region.name || '',
                        confirmText: isDisabling ? 'تأكيد التعطيل' : 'تأكيد التفعيل',
                        variant: isDisabling ? 'warning' : 'success',
                        onConfirm: function () {
                            if (!self.isOnline || String(region.id).indexOf('offline_') === 0) {
                                queueToggleOffline();
                                return;
                            }
                            return window.JawasAdminApi.toggleRegion(region.id).then(function (res) {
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
                        }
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
                    if (!dist) {
                        return;
                    }
                    var isDisabling = Boolean(dist.is_active);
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

                    this.openConfirm({
                        title: isDisabling ? 'تعطيل حساب الموزع' : 'تفعيل حساب الموزع',
                        message: isDisabling
                            ? 'سيتم إيقاف دخول هذا الموزع وسحب جلساته الفعالة فوراً لحين إعادة تفعيله.'
                            : 'سيتم إعادة تفعيل حساب الموزع ليتمكن من الدخول والمزامنة.',
                        targetLabel: dist.name || '',
                        targetMeta: dist.phone_local || dist.phone || '',
                        confirmText: isDisabling ? 'تعطيل الموزع' : 'تفعيل الموزع',
                        variant: isDisabling ? 'danger' : 'success',
                        onConfirm: function () {
                            if (!self.isOnline || String(dist.id).indexOf('offline_') === 0) {
                                queueToggleOffline();
                                return;
                            }
                            return window.JawasAdminApi.toggleDistributor(dist.id).then(function (res) {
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
                        }
                    });
                },

                openResetDeviceModal: function (dist) {
                    var self = this;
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
                        self.notify('تم حفظ طلب تصفير الجهاز أوفلاين.', 'warning');
                    };

                    this.openConfirm({
                        title: 'تأكيد تصفير قفل الجهاز',
                        message: 'سيؤدي هذا إلى فك ارتباط الجهاز الحالي وإلغاء جلسات الدخول السابقة ليتمكن الموزع من الدخول بهاتفه الجديد فوراً.',
                        targetLabel: dist.name || '',
                        targetMeta: dist.device_id_preview ? ('معرّف الجهاز الحالي: ' + dist.device_id_preview) : (dist.phone_local || ''),
                        confirmText: 'تأكيد التصفير',
                        variant: 'warning',
                        onConfirm: function () {
                            if (!self.isOnline || String(dist.id).indexOf('offline_') === 0) {
                                queueResetOffline();
                                return;
                            }
                            return window.JawasAdminApi.resetDistributorDevice(dist.id).then(function (res) {
                                if (!res.ok && res.isNetworkError) {
                                    queueResetOffline();
                                    return;
                                }
                                if (!res.ok) {
                                    self.notify(res.message, 'error');
                                    return;
                                }
                                self.notify('تم تصفير قفل الجهاز وسحب الجلسات بنجاح ✓', 'success');
                                self.refreshBootstrap(false);
                            });
                        }
                    });
                },

                get salesChartDays() {
                    return (this.charts && Array.isArray(this.charts.sales_vs_collections_7d))
                        ? this.charts.sales_vs_collections_7d
                        : [];
                },

                get salesChartMaxY() {
                    var maxVal = 0;
                    var list = this.salesChartDays;
                    for (var i = 0; i < list.length; i++) {
                        var s = Number(list[i].sales_yer) || 0;
                        var c = Number(list[i].collections_yer) || 0;
                        if (s > maxVal) {
                            maxVal = s;
                        }
                        if (c > maxVal) {
                            maxVal = c;
                        }
                    }
                    if (maxVal <= 0) {
                        return 100000;
                    }
                    var magnitude = Math.pow(10, Math.floor(Math.log10(maxVal)));
                    var normalized = maxVal / magnitude;
                    var niceFactor = 10;
                    if (normalized <= 1) {
                        niceFactor = 1;
                    } else if (normalized <= 2) {
                        niceFactor = 2;
                    } else if (normalized <= 2.5) {
                        niceFactor = 2.5;
                    } else if (normalized <= 4) {
                        niceFactor = 4;
                    } else if (normalized <= 5) {
                        niceFactor = 5;
                    } else if (normalized <= 8) {
                        niceFactor = 8;
                    }
                    return niceFactor * magnitude;
                },

                get salesChartHasData() {
                    var list = this.salesChartDays;
                    for (var i = 0; i < list.length; i++) {
                        if ((Number(list[i].sales_yer) || 0) > 0 || (Number(list[i].collections_yer) || 0) > 0) {
                            return true;
                        }
                    }
                    return false;
                },

                salesSlotCenterX: function (idx) {
                    var count = Math.max(1, this.salesChartDays.length);
                    return 62 + ((idx + 0.5) * (562 / count));
                },

                salesBarHeight: function (val) {
                    var num = Number(val) || 0;
                    if (num <= 0) {
                        return 0;
                    }
                    var maxY = this.salesChartMaxY || 1;
                    return Math.max(4, Math.round((num / maxY) * 174 * 10) / 10);
                },

                salesBarY: function (val) {
                    return 196 - this.salesBarHeight(val);
                },

                get hoveredDayItem() {
                    if (this.hoveredDayIndex === null || this.hoveredDayIndex === undefined) {
                        return null;
                    }
                    return this.salesChartDays[this.hoveredDayIndex] || null;
                },

                get donutSegments() {
                    var topItems = (this.charts && Array.isArray(this.charts.top_debt_customers))
                        ? this.charts.top_debt_customers.slice(0, 5)
                        : [];
                    var otherSummary = (this.charts && this.charts.other_debt_summary && typeof this.charts.other_debt_summary === 'object')
                        ? this.charts.other_debt_summary
                        : { customers_count: 0, total_debt_yer: 0, percentage: 0 };

                    var palette = ['#F43F5E', '#3C50E0', '#10B981', '#F59E0B', '#8B5CF6'];
                    var circumference = 2 * Math.PI * 42;
                    var offsetAccum = 0;
                    var result = [];

                    for (var i = 0; i < topItems.length; i++) {
                        var item = topItems[i];
                        var pct = Math.max(0, Number(item.percentage) || 0);
                        var segLen = (pct / 100) * circumference;
                        result.push({
                            key: 'customer-' + item.customer_id,
                            is_other: false,
                            customer_id: item.customer_id,
                            customer_name: item.customer_name,
                            region_name: item.region_name || '',
                            current_balance: Number(item.current_balance) || 0,
                            percentage: pct,
                            color: palette[i % palette.length],
                            dashArray: segLen.toFixed(2) + ' ' + circumference.toFixed(2),
                            dashOffset: (-offsetAccum).toFixed(2)
                        });
                        offsetAccum += segLen;
                    }

                    var otherDebt = Number(otherSummary.total_debt_yer) || 0;
                    var otherCount = Number(otherSummary.customers_count) || 0;
                    if (otherDebt > 0 && otherCount > 0) {
                        var otherPct = Math.max(0, Number(otherSummary.percentage) || 0);
                        var remainingLen = Math.max(0, circumference - offsetAccum);
                        var otherLen = remainingLen > 0 ? remainingLen : (otherPct / 100) * circumference;
                        result.push({
                            key: 'other-customers',
                            is_other: true,
                            customer_id: null,
                            customer_name: 'بقالات أخرى (' + otherCount + ')',
                            region_name: '',
                            customers_count: otherCount,
                            current_balance: otherDebt,
                            percentage: otherPct,
                            color: '#64748B',
                            dashArray: otherLen.toFixed(2) + ' ' + circumference.toFixed(2),
                            dashOffset: (-offsetAccum).toFixed(2)
                        });
                    }

                    return result;
                },

                get hoveredDebtSegment() {
                    if (this.hoveredDebtIndex === null || this.hoveredDebtIndex === undefined) {
                        return null;
                    }
                    return this.donutSegments[this.hoveredDebtIndex] || null;
                },

                formatCompactAmount: function (val) {
                    var n = Number(val) || 0;
                    if (n === 0) {
                        return '0';
                    }
                    if (n >= 1000000) {
                        return (n / 1000000).toFixed(n % 1000000 === 0 ? 0 : 1) + 'M';
                    }
                    if (n >= 1000) {
                        return (n / 1000).toFixed(n >= 10000 || n % 1000 === 0 ? 0 : 1) + 'K';
                    }
                    return String(Math.round(n));
                },

                formatCycleDuration: function (cycle) {
                    if (!cycle) {
                        return '—';
                    }
                    var days = Number(cycle.days_open) || 0;
                    var hours = Number(cycle.hours_open) || 0;
                    var totalHours = Number(cycle.total_hours_open) || 0;
                    if (totalHours === 0 && days === 0) {
                        return 'أقل من ساعة';
                    }
                    if (days > 0) {
                        return days + ' يوم' + (hours > 0 ? ' و ' + hours + ' س' : '');
                    }
                    return hours + ' ساعة';
                },

                openDistributorFromCycle: function (cycle) {
                    this.distributorFilter = 'all';
                    this.distributorSearch = (cycle && cycle.distributor_name) ? cycle.distributor_name : '';
                    this.selectTab('distributors');
                },

                /* ---------------- Batch 3: Customers, Statement, Direct Office Payment ---------------- */
                formatBalanceLabel: function (val, currencyCode) {
                    var n = Math.round((Number(val) || 0) * 100) / 100;
                    var sym = this.currencySymbolFor(currencyCode || 'SAR');
                    if (n > 0.009) {
                        return 'عليه ' + this.formatMoney(n) + ' ' + sym;
                    }
                    if (n < -0.009) {
                        return 'له ' + this.formatMoney(Math.abs(n)) + ' ' + sym;
                    }
                    return 'خالص';
                },

                formatBalanceBadgeClass: function (val) {
                    var n = Math.round((Number(val) || 0) * 100) / 100;
                    if (n > 0.009) {
                        return 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300';
                    }
                    if (n < -0.009) {
                        return 'bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300';
                    }
                    return 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]';
                },

                get filteredCustomers() {
                    var q = window.JawasAdminApi.normalizeArabicText(this.customerSearch || '');
                    var regFilter = String(this.customerRegionFilter || '').trim();
                    var balFilter = this.customerBalanceFilter;
                    var actFilter = this.customerActiveFilter;

                    return (this.customers || []).filter(function (c) {
                        if (regFilter !== '' && String(c.region_id || '') !== regFilter) {
                            return false;
                        }
                        if (actFilter === 'active' && !c.is_active) {
                            return false;
                        }
                        if (actFilter === 'inactive' && c.is_active) {
                            return false;
                        }
                        var bal = Number(c.current_balance) || 0;
                        var balYer = Number(c.balance_yer) || 0;
                        if (balFilter === 'debt' && bal <= 0.009 && balYer <= 0.009) {
                            return false;
                        }
                        if (balFilter === 'credit' && bal >= -0.009 && balYer >= -0.009) {
                            return false;
                        }
                        if (balFilter === 'settled' && (Math.abs(bal) > 0.009 || Math.abs(balYer) > 0.009)) {
                            return false;
                        }
                        if (q !== '') {
                            var hay = window.JawasAdminApi.normalizeArabicText(
                                (c.name || '') + ' ' + (c.phone || '') + ' ' + (c.phone_local || '') + ' ' + (c.address || '') + ' ' + (c.region_name || '')
                            );
                            if (hay.indexOf(q) === -1) {
                                return false;
                            }
                        }
                        return true;
                    });
                },

                get customerSummaryStats() {
                    var list = this.filteredCustomers;
                    var totalDebt = 0;
                    var totalDebtYer = 0;
                    var indebtedCount = 0;
                    var totalCredit = 0;
                    var totalCreditYer = 0;

                    for (var i = 0; i < list.length; i++) {
                        var bal = Number(list[i].current_balance) || 0;
                        var balYer = Number(list[i].balance_yer) || 0;
                        if (bal > 0.009 || balYer > 0.009) {
                            indebtedCount++;
                        }
                        if (bal > 0.009) {
                            totalDebt += bal;
                        } else if (bal < -0.009) {
                            totalCredit += Math.abs(bal);
                        }
                        if (balYer > 0.009) {
                            totalDebtYer += balYer;
                        } else if (balYer < -0.009) {
                            totalCreditYer += Math.abs(balYer);
                        }
                    }

                    return {
                        total_debt_yer: Math.round(totalDebt * 100) / 100,
                        total_debt_yer_currency: Math.round(totalDebtYer * 100) / 100,
                        indebted_customers_count: indebtedCount,
                        total_credit_yer: Math.round(totalCredit * 100) / 100,
                        total_credit_yer_currency: Math.round(totalCreditYer * 100) / 100
                    };
                },

                normalizeLocalYemeniPhoneInput: function (raw) {
                    var str = String(raw || '').trim();
                    if (!str) {
                        return '';
                    }
                    var western = window.JawasAdminApi.toWesternDigits(str).replace(/\D/g, '');
                    if (western.indexOf('00967') === 0) {
                        western = western.slice(5);
                    } else if (western.indexOf('967') === 0 && western.length === 12) {
                        western = western.slice(3);
                    }
                    return western;
                },

                openCreateCustomerModal: function () {
                    this.customerFormError = '';
                    var defaultReg = (this.regions && this.regions.length > 0) ? String(this.regions[0].id) : '';
                    this.customerForm = {
                        id: null,
                        name: '',
                        region_id: defaultReg,
                        phone_local: '',
                        address: '',
                        opening_balance: '0',
                        is_active: true
                    };
                    this.customerModalOpen = true;
                },

                openEditCustomerModal: function (cust) {
                    this.customerFormError = '';
                    this.customerForm = {
                        id: cust.id,
                        name: cust.name || '',
                        region_id: cust.region_id ? String(cust.region_id) : '',
                        phone_local: cust.phone_local || '',
                        address: cust.address || '',
                        opening_balance: '0',
                        is_active: Boolean(cust.is_active)
                    };
                    this.customerModalOpen = true;
                },

                submitSaveCustomer: function () {
                    var self = this;
                    var cleanName = String(this.customerForm.name || '').trim();
                    var rawRegion = String(this.customerForm.region_id || '').trim();
                    var cleanPhone = this.normalizeLocalYemeniPhoneInput(this.customerForm.phone_local);
                    var cleanAddress = String(this.customerForm.address || '').trim();
                    var openingBalance = Number(this.customerForm.opening_balance) || 0;

                    if (cleanName.length < 2) {
                        this.customerFormError = 'اسم البقالة / العميل مطلوب ويجب ألا يقل عن حرفين.';
                        return;
                    }
                    if (!rawRegion) {
                        this.customerFormError = 'يرجى تحديد المنطقة.';
                        return;
                    }
                    if (cleanPhone !== '' && !/^\d{9}$/.test(cleanPhone)) {
                        this.customerFormError = 'رقم الهاتف يجب أن يتكون من 9 أرقام يمنية صحيحة.';
                        return;
                    }
                    if (!this.customerForm.id && openingBalance < 0) {
                        this.customerFormError = 'الرصيد الافتتاحي لا يمكن أن يكون سالباً.';
                        return;
                    }

                    var matchedRegion = (this.regions || []).find(function (r) {
                        return String(r.id) === rawRegion;
                    });

                    var queueCustomerOffline = function () {
                        var isEdit = Boolean(self.customerForm.id);
                        var clientUuid = window.JawasAdminApi.generateUuid();
                        var payload = {
                            name: cleanName,
                            phone: cleanPhone || null,
                            address: cleanAddress || null,
                            is_active: Boolean(self.customerForm.is_active)
                        };
                        if (rawRegion.indexOf('offline_') === 0) {
                            payload.region_client_uuid = rawRegion.slice('offline_'.length);
                        } else {
                            payload.region_id = Number(rawRegion);
                        }

                        if (!isEdit) {
                            payload.opening_balance = Math.round(openingBalance * 100) / 100;
                            self.customers.unshift({
                                id: 'offline_' + clientUuid,
                                client_uuid: clientUuid,
                                name: cleanName,
                                phone: cleanPhone ? ('967' + cleanPhone) : null,
                                phone_local: cleanPhone || null,
                                region_id: rawRegion,
                                region_name: matchedRegion ? matchedRegion.name : '',
                                address: cleanAddress || null,
                                current_balance: String(payload.opening_balance.toFixed(2)),
                                balance_yer: '0.00',
                                balance_status: payload.opening_balance > 0 ? 'debt' : 'settled',
                                is_active: Boolean(self.customerForm.is_active),
                                invoices_count: 0,
                                payments_count: 0,
                                pending_sync: true
                            });
                            window.JawasAdminOffline.enqueueOperation('customer.create', payload, 'إضافة بقالة: ' + cleanName, clientUuid);
                        } else {
                            var target = (self.customers || []).find(function (c) {
                                return String(c.id) === String(self.customerForm.id);
                            });
                            if (target) {
                                target.name = cleanName;
                                target.phone = cleanPhone ? ('967' + cleanPhone) : null;
                                target.phone_local = cleanPhone || null;
                                target.region_id = rawRegion;
                                target.region_name = matchedRegion ? matchedRegion.name : target.region_name;
                                target.address = cleanAddress || null;
                                target.is_active = Boolean(self.customerForm.is_active);
                                target.pending_sync = true;
                            }
                            if (String(self.customerForm.id).indexOf('offline_') === 0) {
                                payload.customer_client_uuid = String(self.customerForm.id).slice('offline_'.length);
                            } else {
                                payload.customer_id = Number(self.customerForm.id);
                            }
                            window.JawasAdminOffline.enqueueOperation('customer.update', payload, 'تعديل بقالة: ' + cleanName, clientUuid);
                        }

                        self.persistLocalSnapshot();
                        self.customerSubmitting = false;
                        self.customerModalOpen = false;
                        self.notify('تم حفظ البقالة أوفلاين وستُزامن عند عودة الاتصال.', 'warning');
                    };

                    this.customerFormError = '';
                    this.customerSubmitting = true;

                    if (!this.isOnline || rawRegion.indexOf('offline_') === 0 || (this.customerForm.id && String(this.customerForm.id).indexOf('offline_') === 0)) {
                        queueCustomerOffline();
                        return;
                    }

                    var promise = this.customerForm.id
                        ? window.JawasAdminApi.updateCustomer(this.customerForm.id, {
                            name: cleanName,
                            region_id: Number(rawRegion),
                            phone: cleanPhone || null,
                            address: cleanAddress || null,
                            is_active: Boolean(this.customerForm.is_active),
                            device_created_at: window.JawasAdminApi.nowAdenIso()
                        })
                        : window.JawasAdminApi.createCustomer({
                            client_uuid: window.JawasAdminApi.generateUuid(),
                            name: cleanName,
                            region_id: Number(rawRegion),
                            phone: cleanPhone || null,
                            address: cleanAddress || null,
                            opening_balance: Math.round(openingBalance * 100) / 100,
                            is_active: Boolean(this.customerForm.is_active),
                            device_created_at: window.JawasAdminApi.nowAdenIso()
                        });

                    promise.then(function (res) {
                        self.customerSubmitting = false;
                        if (res.isNetworkError) {
                            queueCustomerOffline();
                            return;
                        }
                        if (!res.ok) {
                            self.customerFormError = res.message || 'تعذر حفظ بيانات البقالة.';
                            return;
                        }
                        if (res.data) {
                            var idx = self.customers.findIndex(function (c) {
                                return Number(c.id) === Number(res.data.id);
                            });
                            if (idx >= 0) {
                                self.customers.splice(idx, 1, res.data);
                            } else {
                                self.customers.unshift(res.data);
                            }
                            if (self.activeTab === 'customer-profile' && self.statementCustomer && Number(self.statementCustomer.id) === Number(res.data.id)) {
                                self.statementCustomer = Object.assign({}, self.statementCustomer, res.data);
                                self.loadCustomerStatement({ silent: true });
                            }
                            self.persistLocalSnapshot();
                        }
                        self.customerModalOpen = false;
                        self.notify(res.message || 'تم حفظ بيانات البقالة بنجاح ✓', 'success');
                        self.refreshBootstrap(false);
                    });
                },

                submitToggleCustomer: function (cust) {
                    var self = this;
                    if (!cust) {
                        return;
                    }
                    var nextState = !Boolean(cust.is_active);
                    var isDisabling = !nextState;
                    var label = nextState ? 'تفعيل' : 'تعطيل';

                    var queueToggleOffline = function () {
                        var clientUuid = window.JawasAdminApi.generateUuid();
                        cust.is_active = nextState;
                        cust.pending_sync = true;
                        var payload = {};
                        if (String(cust.id).indexOf('offline_') === 0) {
                            payload.customer_client_uuid = String(cust.id).slice('offline_'.length);
                        } else {
                            payload.customer_id = Number(cust.id);
                        }
                        window.JawasAdminOffline.enqueueOperation('customer.toggle', payload, label + ' بقالة: ' + cust.name, clientUuid);
                        self.persistLocalSnapshot();
                        self.notify('تم حفظ تغيير الحالة أوفلاين.', 'warning');
                    };

                    this.openConfirm({
                        title: isDisabling ? 'تعطيل حساب البقالة' : 'تفعيل حساب البقالة',
                        message: isDisabling
                            ? 'سيتم إيقاف التعاملات الجديدة مع هذه البقالة مع بقاء كامل كشف حسابها ومديونيتها محفوظة.'
                            : 'سيتم إعادة تفعيل هذه البقالة لتظهر في فواتير وسندات الموزعين.',
                        targetLabel: cust.name || '',
                        targetMeta: cust.region_name || '',
                        confirmText: isDisabling ? 'تأكيد التعطيل' : 'تأكيد التفعيل',
                        variant: isDisabling ? 'warning' : 'success',
                        onConfirm: function () {
                            if (!self.isOnline || String(cust.id).indexOf('offline_') === 0) {
                                queueToggleOffline();
                                return;
                            }
                            return window.JawasAdminApi.toggleCustomer(cust.id, { device_created_at: window.JawasAdminApi.nowAdenIso() }).then(function (res) {
                                if (res.isNetworkError) {
                                    queueToggleOffline();
                                    return;
                                }
                                if (!res.ok) {
                                    self.notify(res.message || 'تعذر تغيير حالة البقالة.', 'error');
                                    return;
                                }
                                if (res.data) {
                                    cust.is_active = Boolean(res.data.is_active);
                                    if (self.statementCustomer && Number(self.statementCustomer.id) === Number(cust.id)) {
                                        self.statementCustomer.is_active = Boolean(res.data.is_active);
                                    }
                                    self.persistLocalSnapshot();
                                }
                                self.notify(res.message || 'تم تحديث حالة البقالة ✓', 'success');
                            });
                        }
                    });
                },

                openOfficePaymentModal: function (cust) {
                    if (!cust || cust.pending_sync) {
                        this.notify('يرجى مزامنة البقالة أولاً قبل تسجيل تسديد مباشر.', 'warning');
                        return;
                    }
                    this.officePaymentTarget = cust;
                    this.officePaymentError = '';
                    var balSar = Number(cust.current_balance || 0);
                    var balYer = Number(cust.balance_yer || 0);
                    var defaultTarget = (Math.abs(balSar) < 0.01 && Math.abs(balYer) >= 0.01) ? 'YER' : 'SAR';
                    var defaultCurr = defaultTarget;
                    var activeCurrencies = (this.currencies || []).filter(function (c) { return c.is_active; });
                    if (activeCurrencies.length > 0 && !activeCurrencies.some(function (c) { return c.code === defaultCurr; })) {
                        defaultCurr = activeCurrencies[0].code;
                    }
                    this.officePaymentForm = {
                        amount: '',
                        currency_code: defaultCurr,
                        target_currency_code: defaultTarget,
                        notes: ''
                    };
                    this.officePaymentModalOpen = true;
                },

                get computedOfficePaymentYer() {
                    var amount = Number(this.officePaymentForm.amount) || 0;
                    var code = String(this.officePaymentForm.currency_code || 'SAR').toUpperCase();
                    var cur = (this.currencies || []).find(function (c) { return String(c.code).toUpperCase() === code; });
                    var rate = cur ? (Number(cur.exchange_rate) || 1) : 1;
                    return this.convertAmountToSar(amount, code, rate, cur ? cur.rate_mode : null);
                },

                get computedOfficePaymentTargetAmount() {
                    var amount = Math.max(0, Number(this.officePaymentForm.amount) || 0);
                    if (amount <= 0) {
                        return 0;
                    }
                    var payCode = String(this.officePaymentForm.currency_code || 'SAR').toUpperCase();
                    var targetCode = String(this.officePaymentForm.target_currency_code || 'SAR').toUpperCase();
                    if (payCode === targetCode) {
                        return Math.round(amount * 100) / 100;
                    }
                    var baseSar = this.computedOfficePaymentYer;
                    if (targetCode === 'SAR') {
                        return baseSar;
                    }
                    var yerCur = (this.currencies || []).find(function (c) {
                        return String(c.code).toUpperCase() === 'YER';
                    });
                    var yerRate = yerCur ? (Number(yerCur.exchange_rate) || 530) : 530;
                    return Math.round((baseSar * Math.max(0.0001, yerRate)) * 100) / 100;
                },

                get officePaymentRateRelationLabel() {
                    var payCode = String(this.officePaymentForm.currency_code || 'SAR').toUpperCase();
                    var targetCode = String(this.officePaymentForm.target_currency_code || 'SAR').toUpperCase();
                    if (payCode === targetCode) {
                        return '1.00';
                    }
                    var codeToShow = payCode === 'SAR' ? targetCode : payCode;
                    var cur = (this.currencies || []).find(function (c) {
                        return String(c.code).toUpperCase() === codeToShow;
                    });
                    return this.formatCurrencyRateRelation(cur || { code: codeToShow, exchange_rate: codeToShow === 'YER' ? 530 : 1 });
                },

                submitOfficePayment: function () {
                    var self = this;
                    if (!this.isOnline) {
                        this.officePaymentError = 'التسديد المباشر في الإدارة يتطلب اتصالاً مباشراً بالإنترنت.';
                        return;
                    }
                    if (!this.officePaymentTarget) {
                        return;
                    }
                    var amount = Number(this.officePaymentForm.amount) || 0;
                    if (amount <= 0) {
                        this.officePaymentError = 'يرجى إدخال مبلغ سداد أكبر من صفر.';
                        return;
                    }

                    this.officePaymentError = '';
                    this.officePaymentSubmitting = true;

                    window.JawasAdminApi.recordOfficePayment(this.officePaymentTarget.id, {
                        amount: amount,
                        currency_code: this.officePaymentForm.currency_code,
                        target_currency_code: this.officePaymentForm.target_currency_code || 'SAR',
                        notes: this.officePaymentForm.notes || null
                    }).then(function (res) {
                        self.officePaymentSubmitting = false;
                        if (!res.ok) {
                            self.officePaymentError = res.message || 'تعذر اعتماد سند التسديد المباشر.';
                            return;
                        }
                        self.officePaymentModalOpen = false;
                        if (res.data && res.data.customer) {
                            var idx = self.customers.findIndex(function (c) {
                                return Number(c.id) === Number(res.data.customer.id);
                            });
                            if (idx >= 0) {
                                self.customers.splice(idx, 1, res.data.customer);
                            }
                            if (self.statementCustomer && Number(self.statementCustomer.id) === Number(res.data.customer.id)) {
                                self.statementCustomer = res.data.customer;
                            }
                        }
                        if (res.data && res.data.payment) {
                            self.recentPayments.unshift(res.data.payment);
                        }
                        self.persistLocalSnapshot();
                        self.notify('تم تسجيل سند التسديد المباشر بنجاح ✓', 'success');
                        self.refreshBootstrap(false);
                        if (self.activeTab === 'customer-profile' && self.statementCustomer) {
                            self.loadCustomerStatement({ silent: true });
                        }
                        if (res.data && res.data.payment) {
                            self.openArchivePaymentModal(res.data.payment);
                        }
                    });
                },

                openCustomerStatementById: function (customerId) {
                    var found = (this.customers || []).find(function (c) {
                        return Number(c.id) === Number(customerId);
                    });
                    if (!found) {
                        found = {
                            id: Number(customerId),
                            name: 'كشف حساب البقالة #' + customerId,
                            region_name: '',
                            current_balance: 0
                        };
                    }
                    this.openCustomerStatementModal(found);
                },

                openCustomerStatementModal: function (cust) {
                    if (!cust) {
                        return;
                    }
                    if (this.activeTab !== 'customer-profile') {
                        this.customerReturnTab = this.activeTab || 'customers';
                    }
                    this.statementCustomer = cust;
                    this.statementData = null;
                    var balSar = Number(cust.current_balance || 0);
                    var balYer = Number(cust.balance_yer || 0);
                    this.activeStatementCurrency = (Math.abs(balSar) < 0.01 && Math.abs(balYer) >= 0.01) ? 'YER' : 'SAR';
                    this.statementFilters = { type: '', from_date: '', to_date: '' };
                    this.statementOfflineMode = false;
                    this.customerProfileTab = 'ledger';
                    this.activeTab = 'customer-profile';
                    this.sidebarOpen = false;
                    this.loadCustomerStatement();
                    try {
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    } catch (err) {}
                },

                backFromCustomerProfile: function () {
                    var target = this.customerReturnTab && this.customerReturnTab !== 'customer-profile'
                        ? this.customerReturnTab
                        : 'customers';
                    this.selectTab(target);
                },

                resetCustomerStatementFilters: function () {
                    this.statementFilters = { type: '', from_date: '', to_date: '' };
                    this.loadCustomerStatement();
                },

                loadCustomerStatement: function (options) {
                    var self = this;
                    var isSilent = Boolean(options && options.silent);
                    if (!this.statementCustomer) {
                        return Promise.resolve();
                    }
                    if (!this.isOnline) {
                        this.statementOfflineMode = true;
                        this.statementData = this.buildOfflineCustomerStatement(this.statementCustomer);
                        return Promise.resolve();
                    }

                    if (!isSilent || !this.statementData) {
                        this.statementLoading = true;
                    }
                    this.statementOfflineMode = false;

                    return window.JawasAdminApi.fetchCustomerStatement(this.statementCustomer.id, {
                        currency: this.activeStatementCurrency || 'SAR',
                        type: this.statementFilters.type || '',
                        from_date: this.statementFilters.from_date || '',
                        to_date: this.statementFilters.to_date || ''
                    }).then(function (res) {
                        self.statementLoading = false;
                        if (res.isNetworkError || !res.ok || !res.data) {
                            if (!isSilent || !self.statementData) {
                                self.statementOfflineMode = true;
                                self.statementData = self.buildOfflineCustomerStatement(self.statementCustomer);
                            }
                            return;
                        }
                        self.statementData = res.data;
                        if (res.data.customer) {
                            self.statementCustomer = Object.assign({}, self.statementCustomer, res.data.customer);
                        }
                    }).catch(function () {
                        self.statementLoading = false;
                    });
                },

                buildOfflineCustomerStatement: function (cust) {
                    var cid = Number(cust.id);
                    var itemsByCurr = { SAR: [], YER: [] };
                    var totalsByCurr = {
                        SAR: { debit: 0, credit: 0 },
                        YER: { debit: 0, credit: 0 }
                    };
                    var custInvoices = [];
                    var custPayments = [];
                    var typeFilter = this.statementFilters.type;

                    (this.recentInvoices || []).forEach(function (inv) {
                        if (Number(inv.customer_id) !== cid) {
                            return;
                        }
                        custInvoices.push(inv);
                        var invCurr = String(inv.currency_code || 'SAR').toUpperCase() === 'YER' ? 'YER' : 'SAR';
                        var amt = Number(inv.total_amount) || 0;
                        totalsByCurr[invCurr].debit += amt;
                        if (typeFilter === '' || typeFilter === 'invoice') {
                            itemsByCurr[invCurr].push({
                                id: 'inv-' + inv.id,
                                entry_type: 'invoice',
                                type: 'invoice',
                                type_label: 'فاتورة مبيعات',
                                reference_id: inv.id,
                                reference_number: inv.invoice_number,
                                debit: amt.toFixed(2),
                                credit: '0.00',
                                balance_after: invCurr === 'YER' ? (cust.balance_yer || '0.00') : (cust.current_balance || '0.00'),
                                account_currency_code: invCurr,
                                currency_code: invCurr,
                                amount_original: amt.toFixed(2),
                                description: 'فاتورة مبيعات رقم ' + (inv.invoice_number || '') + ' — ' + (inv.distributor_name || ''),
                                actor_name: inv.distributor_name || '',
                                note: inv.notes || '',
                                created_at: inv.issued_at,
                                invoice: inv
                            });
                        }
                    });

                    (this.recentPayments || []).forEach(function (pay) {
                        if (Number(pay.customer_id) !== cid) {
                            return;
                        }
                        custPayments.push(pay);
                        var targetCurr = String(pay.target_currency_code || 'SAR').toUpperCase() === 'YER' ? 'YER' : 'SAR';
                        var creditAmt = Number(pay.target_amount != null ? pay.target_amount : (pay.amount_sar != null ? pay.amount_sar : pay.amount_yer)) || 0;
                        totalsByCurr[targetCurr].credit += creditAmt;
                        if (typeFilter === '' || typeFilter === 'payment') {
                            itemsByCurr[targetCurr].push({
                                id: 'pay-' + pay.id,
                                entry_type: 'payment',
                                type: 'payment',
                                type_label: 'سند قبض',
                                reference_id: pay.id,
                                reference_number: pay.receipt_number,
                                debit: '0.00',
                                credit: creditAmt.toFixed(2),
                                balance_after: targetCurr === 'YER' ? (cust.balance_yer || '0.00') : (cust.current_balance || '0.00'),
                                account_currency_code: targetCurr,
                                currency_code: pay.currency_code || 'SAR',
                                amount_original: String(pay.amount || 0),
                                description: 'سند قبض رقم ' + (pay.receipt_number || ''),
                                actor_name: pay.collected_by_name || pay.distributor_name || '',
                                note: pay.notes || '',
                                created_at: pay.paid_at,
                                payment: pay
                            });
                        }
                    });

                    ['SAR', 'YER'].forEach(function (code) {
                        itemsByCurr[code].sort(function (a, b) {
                            return new Date(b.created_at || 0).getTime() - new Date(a.created_at || 0).getTime();
                        });
                    });

                    var sarBal = Number(cust.current_balance || 0);
                    var yerBal = Number(cust.balance_yer || 0);
                    var activeCurr = String(this.activeStatementCurrency || 'SAR').toUpperCase() === 'YER' ? 'YER' : 'SAR';

                    return {
                        customer: cust,
                        summary: {
                            currency_code: activeCurr,
                            opening_balance: 0,
                            closing_balance: activeCurr === 'YER' ? yerBal : sarBal,
                            total_debit: totalsByCurr[activeCurr].debit.toFixed(2),
                            total_credit: totalsByCurr[activeCurr].credit.toFixed(2),
                            current_balance: activeCurr === 'YER' ? (cust.balance_yer || '0.00') : (cust.current_balance || '0.00'),
                            entries_count: itemsByCurr[activeCurr].length,
                            invoices_count: custInvoices.length,
                            payments_count: custPayments.length
                        },
                        ledgers: {
                            SAR: {
                                currency_code: 'SAR',
                                summary: {
                                    currency_code: 'SAR',
                                    opening_balance: 0,
                                    closing_balance: sarBal,
                                    total_debit: totalsByCurr.SAR.debit.toFixed(2),
                                    total_credit: totalsByCurr.SAR.credit.toFixed(2),
                                    current_balance: cust.current_balance || '0.00',
                                    entries_count: itemsByCurr.SAR.length
                                },
                                entries: itemsByCurr.SAR
                            },
                            YER: {
                                currency_code: 'YER',
                                summary: {
                                    currency_code: 'YER',
                                    opening_balance: 0,
                                    closing_balance: yerBal,
                                    total_debit: totalsByCurr.YER.debit.toFixed(2),
                                    total_credit: totalsByCurr.YER.credit.toFixed(2),
                                    current_balance: cust.balance_yer || '0.00',
                                    entries_count: itemsByCurr.YER.length
                                },
                                entries: itemsByCurr.YER
                            }
                        },
                        ledger: itemsByCurr[activeCurr],
                        entries: itemsByCurr[activeCurr],
                        invoices: custInvoices,
                        payments: custPayments
                    };
                },

                openLedgerEntryReceiptModal: function (entry) {
                    if (!entry) {
                        return;
                    }
                    if (entry.entry_type === 'invoice' && entry.reference_id) {
                        if (this.isOnline) {
                            this.openArchiveInvoiceModal({ id: entry.reference_id, invoice_number: entry.reference_number });
                            return;
                        }
                        if (entry.invoice) {
                            this.openArchiveInvoiceModal(entry.invoice);
                        }
                    } else if (entry.entry_type === 'payment' && entry.reference_id) {
                        if (this.isOnline) {
                            this.openArchivePaymentModal({ id: entry.reference_id, receipt_number: entry.reference_number });
                            return;
                        }
                        if (entry.payment) {
                            this.openArchivePaymentModal(entry.payment);
                        }
                    }
                },

                /* ---------------- Batch 3: Invoices & Payments Archive ---------------- */
                openTransactionsTab: function () {
                    return this.selectTab('transactions');
                },

                switchTransactionSubTab: function (subTab) {
                    this.txSubTab = subTab;
                    this.applyTransactionFilters(1, { silent: false });
                    this.refreshOnNavigation('transactions', { source: 'subtab' });
                },

                resetTransactionFilters: function () {
                    this.txFilters = {
                        search: '',
                        distributor_id: '',
                        region_id: '',
                        payment_type: '',
                        currency_code: '',
                        reprinted_only: false,
                        date_from: '',
                        date_to: ''
                    };
                    this.applyTransactionFilters(1);
                },

                applyTransactionFilters: function (page, options) {
                    var self = this;
                    var isSilent = Boolean(options && options.silent);
                    var targetPage = page || 1;
                    if (!this.isOnline) {
                        this.txArchiveInvoices = null;
                        this.txArchivePayments = null;
                        this.txPagination = { current_page: 1, per_page: 40, total: 0, last_page: 1 };
                        return Promise.resolve();
                    }

                    var hasCachedRows = this.txSubTab === 'invoices'
                        ? (this.displayedInvoices && this.displayedInvoices.length > 0)
                        : (this.displayedPayments && this.displayedPayments.length > 0);
                    if (!isSilent && !hasCachedRows) {
                        this.txLoading = true;
                    }

                    var params = Object.assign({}, this.txFilters, { page: targetPage, per_page: 40 });
                    if (this.txSubTab === 'invoices') {
                        return window.JawasAdminApi.fetchInvoices(params).then(function (res) {
                            self.txLoading = false;
                            if (res.ok && res.data) {
                                self.txArchiveInvoices = res.data;
                                self.txPagination = res.data.pagination || { current_page: 1, per_page: 40, total: 0, last_page: 1 };
                            }
                        }).catch(function () {
                            self.txLoading = false;
                        });
                    }
                    return window.JawasAdminApi.fetchPayments(params).then(function (res) {
                        self.txLoading = false;
                        if (res.ok && res.data) {
                            self.txArchivePayments = res.data;
                            self.txPagination = res.data.pagination || { current_page: 1, per_page: 40, total: 0, last_page: 1 };
                        }
                    }).catch(function () {
                        self.txLoading = false;
                    });
                },

                get filteredOfflineInvoices() {
                    var q = window.JawasAdminApi.normalizeArabicText(this.txFilters.search || '');
                    var distId = String(this.txFilters.distributor_id || '');
                    var regId = String(this.txFilters.region_id || '');
                    var payType = String(this.txFilters.payment_type || '');
                    var curr = String(this.txFilters.currency_code || '');
                    var repOnly = Boolean(this.txFilters.reprinted_only);
                    var dateFrom = String(this.txFilters.date_from || '');
                    var dateTo = String(this.txFilters.date_to || '');

                    return (this.recentInvoices || []).filter(function (inv) {
                        if (distId !== '' && distId !== 'office' && String(inv.distributor_id) !== distId) {
                            return false;
                        }
                        if (regId !== '' && String(inv.region_id || '') !== regId) {
                            return false;
                        }
                        if (payType !== '' && String(inv.payment_type) !== payType) {
                            return false;
                        }
                        if (curr !== '' && String(inv.currency_code || 'SAR') !== curr) {
                            return false;
                        }
                        if (repOnly && Number(inv.print_count || 0) <= 1) {
                            return false;
                        }
                        var dayStr = String(inv.issued_at || '').slice(0, 10);
                        if (dateFrom !== '' && dayStr && dayStr < dateFrom) {
                            return false;
                        }
                        if (dateTo !== '' && dayStr && dayStr > dateTo) {
                            return false;
                        }
                        if (q !== '') {
                            var hay = window.JawasAdminApi.normalizeArabicText(
                                (inv.invoice_number || '') + ' ' + (inv.customer_name || '') + ' ' + (inv.distributor_name || '')
                            );
                            if (hay.indexOf(q) === -1) {
                                return false;
                            }
                        }
                        return true;
                    });
                },

                get filteredOfflinePayments() {
                    var q = window.JawasAdminApi.normalizeArabicText(this.txFilters.search || '');
                    var distId = String(this.txFilters.distributor_id || '');
                    var regId = String(this.txFilters.region_id || '');
                    var curr = String(this.txFilters.currency_code || '');
                    var repOnly = Boolean(this.txFilters.reprinted_only);
                    var dateFrom = String(this.txFilters.date_from || '');
                    var dateTo = String(this.txFilters.date_to || '');

                    return (this.recentPayments || []).filter(function (pay) {
                        if (distId === 'office' && !pay.is_office_payment) {
                            return false;
                        }
                        if (distId !== '' && distId !== 'office' && String(pay.distributor_id || '') !== distId) {
                            return false;
                        }
                        if (regId !== '' && String(pay.region_id || '') !== regId) {
                            return false;
                        }
                        if (curr !== '' && String(pay.currency_code || 'SAR') !== curr) {
                            return false;
                        }
                        if (repOnly && Number(pay.print_count || 0) <= 1) {
                            return false;
                        }
                        var dayStr = String(pay.paid_at || '').slice(0, 10);
                        if (dateFrom !== '' && dayStr && dayStr < dateFrom) {
                            return false;
                        }
                        if (dateTo !== '' && dayStr && dayStr > dateTo) {
                            return false;
                        }
                        if (q !== '') {
                            var hay = window.JawasAdminApi.normalizeArabicText(
                                (pay.receipt_number || '') + ' ' + (pay.customer_name || '') + ' ' + (pay.distributor_name || '')
                            );
                            if (hay.indexOf(q) === -1) {
                                return false;
                            }
                        }
                        return true;
                    });
                },

                get displayedInvoices() {
                    if (this.isOnline && this.txArchiveInvoices && Array.isArray(this.txArchiveInvoices.items)) {
                        return this.txArchiveInvoices.items;
                    }
                    return this.filteredOfflineInvoices;
                },

                get displayedInvoiceSummary() {
                    if (this.isOnline && this.txArchiveInvoices && this.txArchiveInvoices.summary) {
                        return this.txArchiveInvoices.summary;
                    }
                    var list = this.filteredOfflineInvoices;
                    var sales = 0;
                    var paid = 0;
                    var credit = 0;
                    var byCurr = {
                        SAR: { count: 0, total_sales: 0, total_paid: 0, total_credit: 0 },
                        YER: { count: 0, total_sales: 0, total_paid: 0, total_credit: 0 }
                    };
                    for (var i = 0; i < list.length; i++) {
                        var invCurr = String(list[i].currency_code || 'SAR').toUpperCase();
                        var t = Number(list[i].total_amount) || 0;
                        var p = Number(list[i].paid_amount) || 0;
                        var c = Number(list[i].remaining_amount) || 0;
                        sales += t;
                        paid += p;
                        credit += c;
                        if (byCurr[invCurr]) {
                            byCurr[invCurr].count++;
                            byCurr[invCurr].total_sales += t;
                            byCurr[invCurr].total_paid += p;
                            byCurr[invCurr].total_credit += c;
                        }
                    }
                    return {
                        count: list.length,
                        total_sales_yer: Math.round(sales * 100) / 100,
                        total_paid_yer: Math.round(paid * 100) / 100,
                        total_credit_yer: Math.round(credit * 100) / 100,
                        by_currency: byCurr
                    };
                },

                get displayedPayments() {
                    if (this.isOnline && this.txArchivePayments && Array.isArray(this.txArchivePayments.items)) {
                        return this.txArchivePayments.items;
                    }
                    return this.filteredOfflinePayments;
                },

                get displayedPaymentSummary() {
                    if (this.isOnline && this.txArchivePayments && this.txArchivePayments.summary) {
                        return this.txArchivePayments.summary;
                    }
                    var list = this.filteredOfflinePayments;
                    var totalYer = 0;
                    var currMap = {};
                    for (var i = 0; i < list.length; i++) {
                        var amtYer = Number(list[i].amount_sar != null ? list[i].amount_sar : list[i].amount_yer) || 0;
                        var code = String(list[i].currency_code || 'SAR');
                        totalYer += amtYer;
                        if (!currMap[code]) {
                            currMap[code] = { currency_code: code, total_original: 0, total_yer: 0, count: 0 };
                        }
                        currMap[code].total_original += Number(list[i].amount) || 0;
                        currMap[code].total_yer += amtYer;
                        currMap[code].count++;
                    }
                    return {
                        count: list.length,
                        total_amount_yer: Math.round(totalYer * 100) / 100,
                        by_currency: Object.keys(currMap).map(function (k) { return currMap[k]; })
                    };
                },

                openArchiveInvoiceModal: function (inv) {
                    var self = this;
                    this.archiveDetailType = 'invoice';
                    this.archiveDetailItem = inv;
                    this.archiveDetailLoading = false;
                    this.archiveDetailModalOpen = true;

                    if (this.isOnline && inv && inv.id && (!Array.isArray(inv.items) || inv.items.length === 0)) {
                        this.archiveDetailLoading = true;
                        window.JawasAdminApi.fetchInvoiceDetail(inv.id).then(function (res) {
                            self.archiveDetailLoading = false;
                            if (res.ok && res.data) {
                                self.archiveDetailItem = res.data;
                            }
                        });
                    }
                },

                openArchivePaymentModal: function (pay) {
                    var self = this;
                    this.archiveDetailType = 'payment';
                    this.archiveDetailItem = pay;
                    this.archiveDetailLoading = false;
                    this.archiveDetailModalOpen = true;

                    if (this.isOnline && pay && pay.id && !pay.amount_yer) {
                        this.archiveDetailLoading = true;
                        window.JawasAdminApi.fetchPaymentDetail(pay.id).then(function (res) {
                            self.archiveDetailLoading = false;
                            if (res.ok && res.data) {
                                self.archiveDetailItem = res.data;
                            }
                        });
                    }
                },

                /* ---------------- Batch 3: Audit Logs Center ---------------- */
                openAuditLogsTab: function () {
                    return this.selectTab('auditLogs');
                },

                loadAuditLogsFromServer: function (page, options) {
                    var self = this;
                    var isSilent = Boolean(options && options.silent);
                    if (!this.isOnline) {
                        this.auditArchiveItems = null;
                        this.auditPagination = { current_page: 1, per_page: 50, total: 0, last_page: 1 };
                        return Promise.resolve();
                    }
                    var hasCachedRows = this.displayedAuditLogs && this.displayedAuditLogs.length > 0;
                    if (!isSilent && !hasCachedRows) {
                        this.auditLoading = true;
                    }
                    return window.JawasAdminApi.fetchAuditLogs({
                        search: this.auditFilters.search || '',
                        action: this.auditFilters.action || '',
                        severity: this.auditFilters.severity || '',
                        user_id: this.auditFilters.user_id || '',
                        date_from: this.auditFilters.date_from || '',
                        date_to: this.auditFilters.date_to || '',
                        page: page || 1,
                        per_page: 50
                    }).then(function (res) {
                        self.auditLoading = false;
                        if (res.ok && res.data) {
                            self.auditArchiveItems = res.data.items || [];
                            if (Array.isArray(res.data.action_types)) {
                                self.auditActionTypes = res.data.action_types;
                            }
                            self.auditPagination = res.data.pagination || { current_page: 1, per_page: 50, total: 0, last_page: 1 };
                        }
                    }).catch(function () {
                        self.auditLoading = false;
                    });
                },

                get availableAuditActions() {
                    if (Array.isArray(this.auditActionTypes) && this.auditActionTypes.length > 0) {
                        return this.auditActionTypes;
                    }
                    var map = {};
                    (this.auditLogs || []).forEach(function (l) {
                        if (l.action && !map[l.action]) {
                            map[l.action] = { value: l.action, label: l.action_label || l.action };
                        }
                    });
                    return Object.keys(map).map(function (k) { return map[k]; });
                },

                get displayedAuditLogs() {
                    if (this.isOnline && Array.isArray(this.auditArchiveItems)) {
                        return this.auditArchiveItems;
                    }
                    var q = window.JawasAdminApi.normalizeArabicText(this.auditFilters.search || '');
                    var act = String(this.auditFilters.action || '');
                    var sev = String(this.auditFilters.severity || '');
                    var dateFrom = String(this.auditFilters.date_from || '');
                    var dateTo = String(this.auditFilters.date_to || '');

                    return (this.auditLogs || []).filter(function (log) {
                        if (act !== '' && String(log.action) !== act) {
                            return false;
                        }
                        var logSev = log.severity || (log.is_red_flag ? 'danger' : 'normal');
                        if (sev !== '' && logSev !== sev) {
                            return false;
                        }
                        var dayStr = String(log.created_at || '').slice(0, 10);
                        if (dateFrom !== '' && dayStr && dayStr < dateFrom) {
                            return false;
                        }
                        if (dateTo !== '' && dayStr && dayStr > dateTo) {
                            return false;
                        }
                        if (q !== '') {
                            var hay = window.JawasAdminApi.normalizeArabicText(
                                (log.action_label || '') + ' ' + (log.summary || '') + ' ' + (log.actor_name || '') + ' ' + (log.entity_type || '')
                            );
                            if (hay.indexOf(q) === -1) {
                                return false;
                            }
                        }
                        return true;
                    });
                },

                /* ---------------- Batch 3: UTF-8 BOM CSV Exports & Official Print ---------------- */
                exportCustomersCsv: function () {
                    var self = this;
                    var rows = (this.filteredCustomers || []).map(function (c) {
                        return [
                            c.id,
                            c.name || '',
                            c.region_name || '',
                            c.phone_local || c.phone || '',
                            c.address || '',
                            self.formatBalanceLabel(c.current_balance, 'SAR'),
                            self.formatBalanceLabel(c.balance_yer || 0, 'YER'),
                            Number(c.invoices_count || 0),
                            Number(c.payments_count || 0),
                            c.is_active ? 'مفعلة' : 'معطلة'
                        ];
                    });
                    window.JawasAdminApi.exportCsv(
                        'jawas-customers.csv',
                        ['المعرف', 'اسم البقالة', 'المنطقة', 'الهاتف', 'العنوان', 'الرصيد السعودي', 'الرصيد اليمني', 'الفواتير', 'السندات', 'الحالة'],
                        rows
                    );
                },

                exportCustomerStatementCsv: function () {
                    var self = this;
                    if (!this.statementCustomer || !this.statementData) {
                        return;
                    }
                    var curr = String(this.activeStatementCurrency || 'SAR').toUpperCase();
                    var sym = this.currencySymbolFor(curr);
                    var rows = (this.statementLedgerEntries || []).map(function (e) {
                        return [
                            self.formatDateTime(e.device_created_at || e.created_at),
                            e.type_label || '',
                            e.reference_number || '',
                            Number(e.debit || 0),
                            Number(e.credit || 0),
                            self.formatBalanceLabel(e.balance_after, e.account_currency_code || curr),
                            e.note || ''
                        ];
                    });
                    window.JawasAdminApi.exportCsv(
                        'jawas-statement-' + this.statementCustomer.id + '-' + curr + '.csv',
                        ['التاريخ', 'النوع', 'المرجع', 'عليه (' + sym + ')', 'له (' + sym + ')', 'الرصيد بعد الحركة', 'ملاحظات'],
                        rows
                    );
                },

                exportTransactionsCsv: function () {
                    var self = this;
                    if (this.txSubTab === 'invoices') {
                        var invRows = (this.displayedInvoices || []).map(function (inv) {
                            return [
                                inv.invoice_number,
                                inv.customer_name || '',
                                inv.region_name || '',
                                inv.distributor_name || '',
                                inv.payment_type === 'cash' ? 'نقدي' : (inv.payment_type === 'partial' ? 'دفع جزئي' : 'آجل'),
                                inv.currency_code || 'SAR',
                                Number(inv.total_amount || 0),
                                Number(inv.paid_amount || 0),
                                Number(inv.remaining_amount || 0),
                                Number(inv.print_count || 0),
                                self.formatDateTime(inv.issued_at)
                            ];
                        });
                        window.JawasAdminApi.exportCsv(
                            'jawas-invoices.csv',
                            ['رقم الفاتورة', 'البقالة', 'المنطقة', 'الموزع', 'طريقة الدفع', 'عملة الفاتورة', 'الإجمالي', 'المدفوع', 'المتبقي', 'عدد الطباعات', 'التاريخ'],
                            invRows
                        );
                    } else {
                        var payRows = (this.displayedPayments || []).map(function (pay) {
                            return [
                                pay.receipt_number,
                                pay.customer_name || '',
                                pay.region_name || '',
                                pay.distributor_name || '',
                                pay.currency_code || 'SAR',
                                Number(pay.amount || 0),
                                pay.target_currency_code || 'SAR',
                                self.formatExchangeRate(pay.exchange_rate || 1),
                                Number(pay.target_amount != null ? pay.target_amount : (pay.amount_sar != null ? pay.amount_sar : (pay.amount_yer || 0))),
                                pay.notes || '',
                                self.formatDateTime(pay.paid_at)
                            ];
                        });
                        window.JawasAdminApi.exportCsv(
                            'jawas-payments.csv',
                            ['رقم السند', 'البقالة', 'المنطقة', 'جهة التحصيل', 'عملة الدفع', 'المبلغ المستلم', 'الحساب المستهدف', 'سعر الصرف', 'المبلغ المقيد في الحساب', 'ملاحظات', 'التاريخ'],
                            payRows
                        );
                    }
                },

                exportAuditLogsCsv: function () {
                    var self = this;
                    var rows = (this.displayedAuditLogs || []).map(function (log) {
                        return [
                            log.id,
                            log.severity_label || (log.is_red_flag ? 'حرج' : 'عادي'),
                            log.action_label || log.action || '',
                            log.summary || '',
                            log.actor_name || 'النظام',
                            (log.entity_type || '') + (log.entity_id ? ' #' + log.entity_id : ''),
                            self.formatDateTime(log.created_at)
                        ];
                    });
                    window.JawasAdminApi.exportCsv(
                        'jawas-audit-logs.csv',
                        ['المعرف', 'الدرجة', 'الحدث', 'التفاصيل', 'المنفذ', 'الكيان', 'التاريخ'],
                        rows
                    );
                },

                isCartonOnlyItem: function (item) {
                    if (!item) {
                        return false;
                    }
                    if (item.is_carton_only !== undefined && item.is_carton_only !== null) {
                        if (Boolean(item.is_carton_only)) {
                            return true;
                        }
                    }
                    if (item.units_per_carton !== undefined && item.units_per_carton !== null) {
                        if (Number(item.units_per_carton) === 1) {
                            return true;
                        }
                    }
                    if (item.product_id && Array.isArray(this.products)) {
                        var prod = this.products.find(function (p) {
                            return Number(p.id) === Number(item.product_id);
                        });
                        if (prod) {
                            return Boolean(prod.is_carton_only) || Number(prod.units_per_carton) === 1;
                        }
                    }
                    return false;
                },

                formatSmallUnitsCell: function (item) {
                    if (!item) {
                        return '—';
                    }
                    var s = Number(item.small_units_qty) || 0;
                    if (s === 0) {
                        return '—';
                    }
                    return s + ' ' + (item.small_unit_name || 'باكت');
                },

                formatVanStockQty: function (item) {
                    if (!item) {
                        return '0';
                    }
                    var upc = Math.max(1, Number(item.units_per_carton) || 1);
                    var base = item.quantity_base_units != null
                        ? Math.max(0, Number(item.quantity_base_units) || 0)
                        : (item.total_small_units != null ? Math.max(0, Number(item.total_small_units) || 0) : null);
                    var c = base !== null ? Math.floor(base / upc) : (Number(item.cartons_qty) || 0);
                    var s = base !== null ? (base % upc) : (Number(item.small_units_qty) || 0);
                    var largeName = item.major_unit_name || item.large_unit_name || 'كرتون';
                    var smallName = item.small_unit_name || 'باكت';
                    var parts = [];
                    if (c > 0) {
                        parts.push(c + ' ' + largeName);
                    }
                    if (s > 0) {
                        parts.push(s + ' ' + smallName);
                    }
                    if (parts.length > 0) {
                        return parts.join(' + ');
                    }
                    return '0 ' + largeName;
                },

                formatRemainingStockAction: function (cycleOrDetail) {
                    if (!cycleOrDetail) {
                        return '—';
                    }
                    var cycle = cycleOrDetail.cycle ? cycleOrDetail.cycle : cycleOrDetail;
                    var status = cycle.status || 'closed';
                    var action = cycleOrDetail.remaining_stock_action || cycle.remaining_stock_action || 'none';
                    var toId = cycleOrDetail.carried_over_to_cycle_id || cycle.carried_over_to_cycle_id || null;
                    var itemsCount = Array.isArray(cycleOrDetail.van_stocks)
                        ? cycleOrDetail.van_stocks.length
                        : (Array.isArray(cycleOrDetail.remaining_stock_snapshot) ? cycleOrDetail.remaining_stock_snapshot.length : 0);
                    var recVal = (cycleOrDetail.inventory_reconciliation && cycleOrDetail.inventory_reconciliation.remaining_van_stock_value_yer != null)
                        ? Number(cycleOrDetail.inventory_reconciliation.remaining_van_stock_value_yer)
                        : Number(cycleOrDetail.remaining_stock_value_yer || cycle.remaining_stock_value_yer || 0);

                    if (status === 'open') {
                        if (itemsCount > 0 || recVal > 0.009) {
                            return 'في السيارة (الدورة مفتوحة)';
                        }
                        return 'لا يوجد مخزون متبقٍ (الدورة مفتوحة)';
                    }
                    if (action === 'return_to_warehouse') {
                        return 'مرتجع للمستودع';
                    }
                    if (action === 'carry_over') {
                        return toId ? ('مُرحّل إلى الدورة #' + toId) : 'مرحّل للدورة القادمة';
                    }
                    return 'مصفّر بالكامل';
                },

                remainingStockBadgeClass: function (cycleOrDetail) {
                    if (!cycleOrDetail) {
                        return 'bg-slate-100 dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300';
                    }
                    var cycle = cycleOrDetail.cycle ? cycleOrDetail.cycle : cycleOrDetail;
                    if ((cycle.status || 'closed') === 'open') {
                        return 'bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300';
                    }
                    var action = cycleOrDetail.remaining_stock_action || cycle.remaining_stock_action || 'none';
                    if (action === 'carry_over') {
                        return 'bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300';
                    }
                    if (action === 'return_to_warehouse') {
                        return 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300';
                    }
                    return 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]';
                },

                printCycleBadgeTitle: function (detail) {
                    if (!detail) {
                        return 'كشف تصفية دورة ومرتجع بضاعة';
                    }
                    var cycle = detail.cycle ? detail.cycle : detail;
                    if ((cycle.status || 'closed') === 'open') {
                        return 'كشف جرد ومراجعة دورة مفتوحة';
                    }
                    var action = detail.remaining_stock_action || cycle.remaining_stock_action || 'none';
                    if (action === 'carry_over') {
                        return 'كشف تصفية دورة وترحيل مخزون';
                    }
                    return 'كشف تصفية دورة ومرتجع بضاعة';
                },

                formatCycleStockActionLabel: function (detail) {
                    return this.formatRemainingStockAction(detail);
                },

                openDistributorProfile: function (dist) {
                    var self = this;
                    if (!dist) {
                        return;
                    }
                    this.distributorProfileTarget = dist;
                    this.distributorProfileTab = 'stocks';
                    this.distributorProfileOfflineMode = false;
                    this.distributorProfileData = this.buildOfflineDistributorProfile(dist);
                    this.activeTab = 'distributor-profile';
                    this.sidebarOpen = false;
                    this.lastAutoRefreshedTab = 'distributor-profile';

                    if (!this.isOnline || String(dist.id).indexOf('offline_') === 0) {
                        this.distributorProfileOfflineMode = true;
                        this.distributorProfileLoading = false;
                        return;
                    }

                    this.distributorProfileLoading = true;
                    window.JawasAdminApi.fetchDistributorProfile(dist.id).then(function (res) {
                        self.distributorProfileLoading = false;
                        if (res.ok && res.data) {
                            self.distributorProfileData = res.data;
                            self.distributorProfileOfflineMode = false;
                        } else if (res.isNetworkError) {
                            self.distributorProfileOfflineMode = true;
                        }
                    }).catch(function () {
                        self.distributorProfileLoading = false;
                    });
                },

                buildOfflineDistributorProfile: function (dist) {
                    var did = Number(dist.id);
                    var cycles = (this.settlementCycles || []).filter(function (c) {
                        return Number(c.distributor_id) === did;
                    });
                    var activeCycle = cycles.find(function (c) { return c.status === 'open'; }) || null;
                    var recentInvoices = (this.recentInvoices || []).filter(function (i) {
                        return Number(i.distributor_id) === did;
                    });
                    var recentPayments = (this.recentPayments || []).filter(function (p) {
                        return !p.is_office_payment && Number(p.distributor_id) === did;
                    });
                    var regIds = (dist.assigned_regions || []).map(function (r) { return Number(r.id); });
                    var routeCustomers = (this.customers || []).filter(function (c) {
                        return regIds.indexOf(Number(c.region_id)) !== -1;
                    });
                    return {
                        distributor: dist,
                        active_cycle: activeCycle,
                        pending_carryover: null,
                        van_stocks: [],
                        total_van_stock_value_yer: 0,
                        stats: {
                            current_cycle: {
                                total_custodies_yer: activeCycle ? Number(activeCycle.total_custodies_value_yer || 0) : 0,
                                carried_over_value_yer: 0,
                                total_sales_yer: activeCycle ? Number(activeCycle.total_sales_yer || 0) : 0,
                                cash_sales_yer: 0,
                                credit_sales_yer: 0,
                                payments_collected_yer: activeCycle ? Number(activeCycle.total_collections_yer || 0) : 0,
                                expected_cash_yer: activeCycle ? Number(activeCycle.expected_cash_yer || 0) : 0,
                                invoices_count: activeCycle ? Number(activeCycle.invoices_count || 0) : 0,
                                payments_count: activeCycle ? Number(activeCycle.payments_count || 0) : 0,
                                currency_breakdown: []
                            },
                            lifetime: {
                                total_sales_yer: recentInvoices.reduce(function (s, i) { return s + (Number(i.total_amount) || 0); }, 0),
                                total_collections_yer: recentPayments.reduce(function (s, p) { return s + (Number(p.amount_yer) || 0); }, 0),
                                total_invoices_count: recentInvoices.length,
                                total_payments_count: recentPayments.length,
                                total_cycles_count: cycles.length,
                                closed_cycles_count: cycles.filter(function (c) { return c.status === 'closed'; }).length
                            }
                        },
                        recent_custodies: [],
                        recent_invoices: recentInvoices,
                        recent_payments: recentPayments,
                        cycles_history: cycles,
                        route_customers: routeCustomers
                    };
                },

                triggerAdminPrint: function (type, data) {
                    if (!type || !data) {
                        return;
                    }
                    this.printDocument = {
                        type: type,
                        data: data,
                        printedAt: this.formatDateTime(new Date().toISOString())
                    };
                    this.$nextTick(function () {
                        var runPrint = function () {
                            try {
                                window.print();
                            } catch (err) {}
                        };
                        if (typeof window.requestAnimationFrame === 'function') {
                            window.requestAnimationFrame(runPrint);
                        } else {
                            setTimeout(runPrint, 30);
                        }
                    });
                },

                printAdminDocument: function (target) {
                    if (target === 'statement') {
                        this.triggerAdminPrint('statement', {
                            currency_code: this.activeStatementCurrency || 'SAR',
                            customer: this.statementCustomer,
                            summary: this.activeStatementSummary || {},
                            entries: this.statementLedgerEntries,
                            filters: this.statementFilters
                        });
                        return;
                    }
                    if (target === 'transaction') {
                        this.triggerAdminPrint(this.archiveDetailType, this.archiveDetailItem);
                    }
                },

                openDistributorClearanceModal: function (stock) {
                    if (!stock) {
                        return;
                    }
                    var wholeCartons = Math.max(0, Number(stock.whole_cartons !== undefined ? stock.whole_cartons : stock.cartons_qty) || 0);
                    if (wholeCartons < 1) {
                        this.notify('تخصيص سعر التصفية يتطلب وجود وحدة كبرى واحدة على الأقل في السيارة.', 'warning');
                        return;
                    }
                    var prod = (this.products || []).find(function (p) {
                        return Number(p.id) === Number(stock.product_id);
                    });
                    var majorUnit = stock.major_unit_name || stock.large_unit_name || (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
                    var prodCurrency = String(stock.currency_code || (prod && prod.currency_code) || 'SAR').toUpperCase();
                    var standardCartonPrice = Number(stock.carton_price || (prod && prod.carton_price) || 0);
                    var existing = stock.active_clearance || null;

                    this.distributorClearanceError = '';
                    this.distributorClearanceTargetStock = {
                        product_id: Number(stock.product_id),
                        product_name: stock.product_name || (prod && prod.name) || '',
                        currency_code: prodCurrency,
                        major_unit_name: majorUnit,
                        whole_cartons: wholeCartons,
                        standard_carton_price: standardCartonPrice,
                        active_clearance: existing
                    };
                    this.distributorClearanceForm = {
                        clearance_price: existing ? String(existing.clearance_price) : '',
                        max_cartons: existing ? Math.min(wholeCartons, Number(existing.max_cartons) || wholeCartons) : wholeCartons,
                        reason: existing && existing.reason ? String(existing.reason) : ''
                    };
                    this.distributorClearanceModalOpen = true;
                },

                submitDistributorClearance: function () {
                    var self = this;
                    if (!this.isOnline) {
                        this.distributorClearanceError = 'تخصيص سعر التصفية يتطلب اتصالاً مباشراً بالإنترنت.';
                        return;
                    }
                    var distId = (this.distributorProfileData && this.distributorProfileData.distributor && this.distributorProfileData.distributor.id)
                        || (this.distributorProfileTarget && this.distributorProfileTarget.id);
                    var target = this.distributorClearanceTargetStock;
                    if (!distId || !target) {
                        return;
                    }
                    var price = Number(this.distributorClearanceForm.clearance_price) || 0;
                    var maxCartons = Math.floor(Number(this.distributorClearanceForm.max_cartons) || 0);
                    if (price <= 0) {
                        this.distributorClearanceError = 'سعر التصفية يجب أن يكون أكبر من صفر.';
                        return;
                    }
                    if (target.standard_carton_price > 0 && price >= target.standard_carton_price) {
                        this.distributorClearanceError = 'سعر التصفية يجب أن يكون أقل من السعر الأساسي (' + this.formatMoney(target.standard_carton_price) + ' ' + this.currencySymbolFor(target.currency_code || 'SAR') + ').';
                        return;
                    }
                    if (maxCartons < 1 || maxCartons > Number(target.whole_cartons || 0)) {
                        this.distributorClearanceError = 'الحد الأقصى للكمية يجب أن يكون بين 1 و ' + target.whole_cartons + ' ' + target.major_unit_name + '.';
                        return;
                    }

                    this.distributorClearanceSubmitting = true;
                    this.distributorClearanceError = '';
                    window.JawasAdminApi.createDistributorClearance(distId, {
                        product_id: target.product_id,
                        clearance_price: price,
                        max_cartons: maxCartons,
                        reason: String(this.distributorClearanceForm.reason || '').trim() || null
                    }).then(function (res) {
                        self.distributorClearanceSubmitting = false;
                        if (!res.ok) {
                            self.distributorClearanceError = res.message || 'تعذر حفظ سعر التصفية للموزع.';
                            return;
                        }
                        self.distributorClearanceModalOpen = false;
                        self.notify('تم اعتماد سعر التصفية الخاص للموزع بنجاح ✓', 'success');
                        self.refreshOpenDistributorProfileSilently();
                        self.refreshBootstrap(false);
                    });
                },

                openConfirm: function (options) {
                    var opts = options || {};
                    _adminConfirmCallback = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
                    this.confirmModal = {
                        open: true,
                        title: opts.title || 'تأكيد الإجراء',
                        message: opts.message || 'هل أنت متأكد من المتابعة في هذا الإجراء؟',
                        targetLabel: opts.targetLabel || '',
                        targetMeta: opts.targetMeta || '',
                        confirmText: opts.confirmText || 'تأكيد',
                        cancelText: opts.cancelText || 'إلغاء',
                        variant: opts.variant || 'danger',
                        busy: false
                    };
                },

                closeConfirm: function (force) {
                    if (this.confirmModal.busy && !force) {
                        return;
                    }
                    _adminConfirmCallback = null;
                    this.confirmModal.open = false;
                    this.confirmModal.busy = false;
                },

                executeConfirm: function () {
                    var self = this;
                    if (this.confirmModal.busy) {
                        return;
                    }
                    var callback = _adminConfirmCallback;
                    if (typeof callback !== 'function') {
                        this.closeConfirm(true);
                        return;
                    }
                    this.confirmModal.busy = true;
                    Promise.resolve().then(function () {
                        return callback();
                    }).finally(function () {
                        self.confirmModal.busy = false;
                        self.closeConfirm(true);
                    });
                },

                cancelDistributorClearance: function (stock) {
                    var self = this;
                    if (!this.isOnline) {
                        this.notify('إلغاء سعر التصفية يتطلب اتصالاً مباشراً بالإنترنت.', 'warning');
                        return;
                    }
                    var distId = (this.distributorProfileData && this.distributorProfileData.distributor && this.distributorProfileData.distributor.id)
                        || (this.distributorProfileTarget && this.distributorProfileTarget.id);
                    var clearance = stock && stock.active_clearance ? stock.active_clearance : null;
                    if (!distId || !clearance || !clearance.id) {
                        return;
                    }
                    this.openConfirm({
                        title: 'إلغاء سعر التصفية للموزع',
                        message: 'سيعود بيع الصنف بالسعر الرسمي المعتاد عند إتمام الإلغاء.',
                        targetLabel: stock.product_name || 'الصنف المحدد',
                        targetMeta: 'السعر المخصوم الحالي: ' + this.formatMoney(clearance.clearance_price || 0) + ' ' + this.currencySymbolFor(stock.currency_code || 'SAR'),
                        confirmText: 'إلغاء التصفية',
                        variant: 'danger',
                        onConfirm: function () {
                            return window.JawasAdminApi.deleteDistributorClearance(distId, clearance.id).then(function (res) {
                                if (!res.ok) {
                                    self.notify(res.message || 'تعذر إلغاء سعر التصفية.', 'error');
                                    return;
                                }
                                self.notify('تم إلغاء سعر التصفية الخاص للموزع ✓', 'success');
                                self.refreshOpenDistributorProfileSilently();
                                self.refreshBootstrap(false);
                            });
                        }
                    });
                },

                formatMoney: function (val) {
                    var n = Number(val) || 0;
                    return n.toLocaleString('en-US', { maximumFractionDigits: 2 });
                },

                formatExchangeRate: function (rate) {
                    if (window.JawasAdminApi && typeof window.JawasAdminApi.formatExchangeRate === 'function') {
                        return window.JawasAdminApi.formatExchangeRate(rate);
                    }
                    var n = Number(rate);
                    return isFinite(n) ? n.toFixed(2) : '0.00';
                },

                formatDateTime: function (isoStr) {
                    if (window.JawasAdminApi && typeof window.JawasAdminApi.formatDateTime === 'function') {
                        return window.JawasAdminApi.formatDateTime(isoStr);
                    }
                    return isoStr ? String(isoStr) : '';
                }
            };
        });
    });
</script>
</body>
</html>
