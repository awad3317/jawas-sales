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
    <link rel="stylesheet" href="{{ asset('assets/css/admin-overrides.css') }}?v=5">
    <script src="{{ asset('js/jawas-admin-api.js') }}?v={{ $adminApiVersion }}"></script>
    <script src="{{ asset('js/jawas-admin-offline.js') }}?v={{ $adminOfflineVersion }}"></script>
    <script defer src="{{ asset('assets/js/alpine.min.js') }}"></script>
</head>
<body class="bg-[#F1F5F9] dark:bg-[#1A222C] text-[#1C2434] dark:text-[#F1F5F9] antialiased selection:bg-[#059669] selection:text-white">
<div
    x-data="adminApp()"
    @keydown.escape.window="closeNotificationBell(); profileMenuOpen = false; sidebarOpen = false; regionModalOpen = false; distributorModalOpen = false; resetDeviceModalOpen = false; outboxModalOpen = false; selectedNotificationInvoice = null;"
    class="min-h-screen flex flex-col"
>
    {{-- Sleek 2px Top Sync/Bootstrap Progress Bar --}}
    <div x-cloak x-show="loadingBootstrap || syncing" class="ta-top-loader" aria-hidden="true"></div>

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
                        <div class="flex items-center gap-2">
                            <span class="text-[15px] font-extrabold tracking-tight text-white truncate">جواس الإدارة</span>
                            <span class="px-1.5 py-0.5 rounded bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[9px] font-bold">PWA</span>
                        </div>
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

            {{-- Grouped Navigation --}}
            <nav class="flex-1 px-3 py-5 overflow-y-auto no-scrollbar">
                <div
                    x-show="!sidebarCollapsed"
                    class="text-[11px] font-semibold text-[#8A99AF] px-3 mb-2"
                >القائمة الرئيسية</div>

                <div class="space-y-1">
                    <button
                        type="button"
                        @click="activeTab = 'dashboard'; sidebarOpen = false"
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
                        @click="activeTab = 'regions'; sidebarOpen = false"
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
                        @click="activeTab = 'distributors'; sidebarOpen = false"
                        title="الموزعون الميدانيون"
                        class="ta-nav-item w-full px-3.5 py-2.5 rounded-lg text-[13px] font-bold flex items-center justify-between gap-2.5"
                        :class="activeTab === 'distributors' ? 'ta-nav-active' : ''"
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
                </div>

                {{-- Upcoming Batches --}}
                <div
                    x-show="!sidebarCollapsed"
                    class="text-[11px] font-semibold text-[#8A99AF] px-3 mt-7 mb-2"
                >الدفعات القادمة</div>

                <div class="space-y-1">
                    <div
                        title="المنتجات والعُهد (قريباً)"
                        class="px-3.5 py-2 rounded-lg text-[12.5px] font-semibold text-[#8A99AF] flex items-center justify-between gap-2 cursor-not-allowed opacity-75"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-[19px] h-[19px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.27 6.96L12 12.01l8.73-5.05M12 22.08V12" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">المنتجات والعُهد</span>
                        </span>
                        <span x-show="!sidebarCollapsed" class="px-1.5 py-0.5 rounded bg-[#2E3A47] text-[10px] font-bold">قريباً</span>
                    </div>

                    <div
                        title="المديونيات والتسويات (قريباً)"
                        class="px-3.5 py-2 rounded-lg text-[12.5px] font-semibold text-[#8A99AF] flex items-center justify-between gap-2 cursor-not-allowed opacity-75"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-[19px] h-[19px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                <rect x="2" y="5" width="20" height="14" rx="2" />
                                <line x1="2" y1="10" x2="22" y2="10" />
                            </svg>
                            <span x-show="!sidebarCollapsed" class="truncate">المديونيات والتسويات</span>
                        </span>
                        <span x-show="!sidebarCollapsed" class="px-1.5 py-0.5 rounded bg-[#2E3A47] text-[10px] font-bold">قريباً</span>
                    </div>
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
                                                <span class="text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums shrink-0" x-text="formatMoney(inv.total_amount) + ' ر.ي'"></span>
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
                @include('admin.partials.regions')
                @include('admin.partials.distributors')
            </main>

            {{-- Refined Mobile Bottom Navigation Bar (<lg) --}}
            <nav class="lg:hidden admin-safe-bottom-nav fixed bottom-0 inset-x-0 z-30 bg-white dark:bg-[#24303F] border-t border-[#E2E8F0] dark:border-[#2E3A47] grid grid-cols-4 shadow-2xl">
                <button
                    type="button"
                    @click="activeTab = 'dashboard'"
                    class="relative py-2 flex flex-col items-center justify-center gap-1 text-[11px] font-bold transition"
                    :class="activeTab === 'dashboard' ? 'text-[#059669] dark:text-[#10B981]' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >
                    <span x-show="activeTab === 'dashboard'" class="absolute top-0 inset-x-4 h-0.5 rounded-b bg-[#10B981]"></span>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                        <rect x="14" y="14" width="7" height="7" rx="1.5" />
                    </svg>
                    <span>الرئيسية</span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'regions'"
                    class="relative py-2 flex flex-col items-center justify-center gap-1 text-[11px] font-bold transition"
                    :class="activeTab === 'regions' ? 'text-[#059669] dark:text-[#10B981]' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >
                    <span x-show="activeTab === 'regions'" class="absolute top-0 inset-x-4 h-0.5 rounded-b bg-[#10B981]"></span>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z" />
                        <circle cx="12" cy="10" r="3" />
                    </svg>
                    <span>المناطق</span>
                </button>

                <button
                    type="button"
                    @click="activeTab = 'distributors'"
                    class="relative py-2 flex flex-col items-center justify-center gap-1 text-[11px] font-bold transition"
                    :class="activeTab === 'distributors' ? 'text-[#059669] dark:text-[#10B981]' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >
                    <span x-show="activeTab === 'distributors'" class="absolute top-0 inset-x-4 h-0.5 rounded-b bg-[#10B981]"></span>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                    </svg>
                    <span>الموزعون</span>
                </button>

                <button
                    type="button"
                    @click="openOutboxModal()"
                    class="relative py-2 flex flex-col items-center justify-center gap-1 text-[11px] font-bold transition"
                    :class="outboxItems.length > 0 ? 'text-[#D97706] dark:text-amber-400' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M23 4v6h-6M1 20v-6h6" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15" />
                    </svg>
                    <span>المزامنة (<span class="tabular-nums" x-text="outboxItems.length">0</span>)</span>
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
                        مناطق خط السير المعيّنة (distributor_region)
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

    {{-- Modal: Confirm Device Lock Reset --}}
    <div x-cloak x-show="resetDeviceModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="resetDeviceModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
        <div class="relative z-10 w-full max-w-sm bg-white dark:bg-[#24303F] rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6 space-y-4">
            <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white">تأكيد تصفير قفل الجهاز</h3>
            <p class="text-xs text-[#64748B] dark:text-[#94A3B8] leading-relaxed">
                هل تريد تصفير قفل الجهاز للموزع
                <strong class="text-[#1C2434] dark:text-white" x-text="resetTargetDistributor ? resetTargetDistributor.name : ''"></strong>؟
                سيؤدي هذا إلى إلغاء جميع جلسات الدخول السابقة ليتمكن من تسجيل الدخول بهاتفه الجديد فوراً.
            </p>
            <div class="flex items-center gap-2.5 pt-1">
                <button
                    type="button"
                    @click="confirmResetDevice()"
                    :disabled="resetSubmitting"
                    class="admin-tap flex-1 h-10 rounded-xl bg-[#D97706] hover:bg-amber-700 text-white text-xs font-extrabold"
                >تأكيد التصفير</button>
                <button
                    type="button"
                    @click="resetDeviceModalOpen = false"
                    class="h-10 px-4 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                >إلغاء</button>
            </div>
        </div>
    </div>

    {{-- Modal: Offline Outbox Drawer --}}
    <div x-cloak x-show="outboxModalOpen" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true">
        <div @click="outboxModalOpen = false" class="fixed inset-0 bg-slate-950/60 admin-modal-backdrop"></div>
        <div class="relative z-10 w-full sm:max-w-lg max-h-[82vh] flex flex-col bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6">
            <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                <div>
                    <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white">صندوق مزامنة الإدارة (الأوفلاين)</h3>
                    <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8]">عمليات الإدارة المحفوظة محلياً في IndexedDB بانتظار الاتصال</p>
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
                                    <td class="py-2.5 px-3 font-extrabold text-[#1C2434] dark:text-white tabular-nums text-left whitespace-nowrap" x-text="formatMoney(item.line_total) + ' ر.ي'"></td>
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
                        <div class="text-xs sm:text-sm font-extrabold text-[#1C2434] dark:text-white mt-0.5" x-text="formatMoney(selectedNotificationInvoice ? selectedNotificationInvoice.total_amount : 0) + ' ر.ي'"></div>
                    </div>
                    <div class="rounded-lg bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2">
                        <div class="text-[10px] font-bold text-[#64748B] dark:text-[#94A3B8]">المدفوع</div>
                        <div class="text-xs sm:text-sm font-extrabold text-[#059669] dark:text-[#10B981] mt-0.5" x-text="formatMoney(selectedNotificationInvoice ? selectedNotificationInvoice.paid_amount : 0) + ' ر.ي'"></div>
                    </div>
                    <div class="rounded-lg bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2">
                        <div class="text-[10px] font-bold text-[#64748B] dark:text-[#94A3B8]">المتبقي (عليه)</div>
                        <div
                            class="text-xs sm:text-sm font-extrabold mt-0.5"
                            :class="selectedNotificationInvoice && Number(selectedNotificationInvoice.remaining_amount) > 0
                                ? 'text-[#E11D48] dark:text-rose-400'
                                : 'text-[#059669] dark:text-[#10B981]'"
                            x-text="formatMoney(selectedNotificationInvoice ? selectedNotificationInvoice.remaining_amount : 0) + ' ر.ي'"
                        ></div>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeNotificationInvoicePreview()"
                    class="admin-tap w-full h-10 rounded-xl bg-[#1C2434] hover:bg-[#333A48] dark:bg-[#313D4A] text-white text-xs font-extrabold"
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
                regions: [],
                distributors: [],
                recentActivity: [],
                activityFilter: 'all',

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

                get activePageTitle() {
                    if (this.activeTab === 'regions') {
                        return 'المناطق وخطوط السير';
                    }
                    if (this.activeTab === 'distributors') {
                        return 'الموزعون الميدانيون';
                    }
                    return 'لوحة التحكم';
                },

                get activePageSubtitle() {
                    if (this.activeTab === 'regions') {
                        return 'إدارة النطاق الجغرافي وتوزيع البقالات';
                    }
                    if (this.activeTab === 'distributors') {
                        return 'إدارة الحسابات، خطوط السير، وأجهزة الدخول';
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
                    if (!item) {
                        return '—';
                    }
                    var cartons = Number(item.cartons_qty) || 0;
                    var small = Number(item.small_units_qty) || 0;
                    var parts = [];
                    if (cartons > 0) {
                        parts.push(cartons + ' ' + (item.large_unit_name || 'كرتون'));
                    }
                    if (small > 0) {
                        parts.push(small + ' ' + (item.small_unit_name || 'حبة'));
                    }
                    return parts.length > 0 ? parts.join(' + ') : '0';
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
                    }
                },

                jumpFromHeaderSearch: function () {
                    var q = String(this.headerQuickSearch || '').trim();
                    if (!q) {
                        return;
                    }
                    if (this.activeTab === 'dashboard') {
                        this.distributorSearch = q;
                        this.activeTab = 'distributors';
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
                    this.longestOpenCycles = Array.isArray(snap.longest_open_cycles) ? snap.longest_open_cycles : [];
                    this.recentInvoices = Array.isArray(snap.recent_invoices) ? snap.recent_invoices : [];
                    this.regions = Array.isArray(snap.regions) ? snap.regions : [];
                    this.distributors = Array.isArray(snap.distributors) ? snap.distributors : [];
                    this.recentActivity = Array.isArray(snap.recent_activity) ? snap.recent_activity : [];
                },

                persistLocalSnapshot: function () {
                    var snap = {
                        admin: this.adminProfile,
                        synced_at: this.syncedAt,
                        kpis: this.kpis,
                        charts: this.charts,
                        longest_open_cycles: this.longestOpenCycles,
                        recent_invoices: this.recentInvoices,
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
                    this.notificationsOpen = false;
                    this.profileMenuOpen = false;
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
                    this.activeTab = 'distributors';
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
