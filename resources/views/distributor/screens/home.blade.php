@extends('distributor.layouts.app')

@section('title', 'شركة جواس — نظام الموزعين')

@section('content')
<div
    x-data="homeScreen(@js([
        'statementBaseUrl' => url('/app/statement'),
    ]))"
    class="flex-1 flex flex-col min-h-screen"
>
    {{-- Top App Bar --}}
    <header class="jawas-safe-header sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 py-3.5 shadow-md">
        <div class="flex items-center justify-between gap-2.5">
            <div class="flex items-center gap-3 min-w-0">
                {{-- Hamburger Button --}}
                <button
                    type="button"
                    @click="$store.ui.drawerOpen = true"
                    class="jawas-tap relative w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition shrink-0"
                    aria-label="فتح القائمة الجانبية"
                >
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span
                        x-cloak
                        x-show="$store.ui.outboxTotalCount > 0"
                        class="absolute -top-1 -left-1 min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-extrabold tabular-nums flex items-center justify-center shadow"
                        :class="$store.ui.outboxFailedCount > 0 ? 'bg-danger text-white' : 'bg-warning text-on-warning'"
                        x-text="$store.ui.outboxTotalCount"
                    ></span>
                </button>

                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <img src="{{ asset('assets/icons/jawas-logo.svg') }}" alt="جواس" class="w-5 h-5 rounded-md shadow-2xs shrink-0">
                        <h1 class="text-base font-extrabold leading-tight truncate" x-text="$store.ui.distributorName">
                            الموزع الميداني
                        </h1>
                        <span
                            class="jawas-status-pill"
                            :class="!$store.ui.isOnline ? 'is-offline' : ($store.ui.networkQuality === 'slow' ? 'is-slow' : (($store.ui.pendingSyncCount > 0 || $store.ui.syncingOutbox) ? 'is-syncing' : 'is-online'))"
                        >
                            <span
                                class="jawas-status-dot"
                                :class="!$store.ui.isOnline ? 'bg-red-400' : ($store.ui.networkQuality === 'slow' ? 'bg-amber-300' : (($store.ui.pendingSyncCount > 0 || $store.ui.syncingOutbox) ? 'bg-amber-300 animate-pulse' : 'bg-emerald-300'))"
                            ></span>
                            <span x-show="!$store.ui.isOnline">أوفلاين</span>
                            <span x-cloak x-show="$store.ui.isOnline && $store.ui.networkQuality === 'slow'">اتصال ضعيف • عرض محفوظ</span>
                            <span x-cloak x-show="$store.ui.isOnline && $store.ui.networkQuality !== 'slow' && ($store.ui.pendingSyncCount > 0 || $store.ui.syncingOutbox)">
                                جاري المزامنة (<span class="tabular-nums" x-text="$store.ui.pendingSyncCount">0</span>)...
                            </span>
                            <span x-show="$store.ui.isOnline && $store.ui.networkQuality !== 'slow' && $store.ui.pendingSyncCount === 0 && !$store.ui.syncingOutbox">متصل</span>
                        </span>
                        <span class="sr-only">ريال يمني</span>
                    </div>
                    <p class="text-[11px] text-emerald-100/85 truncate mt-0.5">
                        <span x-show="$store.ui.distributorRegionName" x-text="'خط ' + $store.ui.distributorRegionName + ' • '"></span>
                        <span>فوترة متعددة العملات (SAR / YER / USD)</span>
                    </p>
                </div>
            </div>

            {{-- Action Icons: Search + Refresh Data --}}
            <div class="flex items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    @click="searchOpen = !searchOpen"
                    :class="searchOpen ? 'bg-white/25' : 'bg-white/10 hover:bg-white/20'"
                    class="w-9 h-9 rounded-xl flex items-center justify-center transition"
                    aria-label="بحث"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="$store.ui.refreshData(false).then(() => fetchCustomers());"
                    :disabled="$store.ui.syncing"
                    class="h-9 px-2.5 rounded-xl bg-white/15 hover:bg-white/25 flex items-center gap-1.5 text-xs font-extrabold transition disabled:opacity-60"
                    title="تحديث البيانات"
                >
                    <svg :class="$store.ui.syncing ? 'animate-spin' : ''" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>تحديث البيانات</span>
                </button>
            </div>
        </div>

        {{-- Compact Slow-Network Banner with 1-Tap Retry --}}
        <div
            x-cloak
            x-show="$store.ui.isOnline && $store.ui.networkQuality === 'slow'"
            class="mt-2.5 px-3 py-1.5 rounded-xl bg-amber-500/20 border border-amber-300/40 text-amber-50 text-[11px] font-extrabold flex items-center justify-between gap-2"
        >
            <span class="truncate">اتصال ضعيف • عرض محفوظ</span>
            <button
                type="button"
                @click="$store.ui.retryNetworkNow().then(() => fetchCustomers({ bypassSlowCooldown: true }))"
                :disabled="$store.ui.syncing"
                class="px-2.5 py-1 rounded-lg bg-amber-300 text-slate-900 text-[11px] font-extrabold shrink-0 disabled:opacity-60"
            >جرّب التحديث</button>
        </div>

        {{-- Compact Outbox Sync Badge --}}
        <div
            x-cloak
            x-show="$store.ui.outboxTotalCount > 0"
            class="mt-2.5"
        >
            <button
                type="button"
                @click="$store.ui.handleOutboxBadgeTap()"
                class="w-full px-3 py-1.5 rounded-xl text-xs font-extrabold flex items-center justify-between gap-2 shadow-2xs transition"
                :class="$store.ui.outboxFailedCount > 0
                    ? 'bg-danger text-white'
                    : 'bg-warning text-on-warning'"
            >
                <span class="flex items-center gap-1.5">
                    <svg :class="$store.ui.syncingOutbox ? 'animate-spin' : ''" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>بانتظار المزامنة: <span class="tabular-nums" x-text="$store.ui.outboxTotalCount">0</span></span>
                </span>
                <span class="text-[11px] underline shrink-0" x-text="$store.ui.outboxFailedCount > 0 ? 'مراجعة الأخطاء' : 'اضغط للمزامنة'"></span>
            </button>
        </div>

        {{-- Expandable Search Input --}}
        <div x-cloak x-show="searchOpen" x-transition class="mt-3 relative">
            <input
                type="search"
                inputmode="search"
                enterkeyhint="search"
                x-model="searchQuery"
                @input="onSearchInput()"
                placeholder="ابحث باسم البقالة أو الهاتف أو وصف المكان..."
                class="w-full h-10 pr-3.5 pl-9 rounded-xl bg-white/15 border border-white/20 text-sm text-white placeholder:text-emerald-100/70 focus:outline-none focus:bg-white/20"
            >
            <button
                type="button"
                x-show="searchQuery !== ''"
                @click="searchQuery = ''; fetchCustomers();"
                class="absolute left-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-white/20 text-white text-sm font-bold flex items-center justify-center hover:bg-white/30"
                aria-label="مسح البحث"
            >
                ×
            </button>
        </div>
    </header>

    {{-- Live Settlement Cycle & Exchange Rates Status Card --}}
    <div class="px-4 pt-3 space-y-2">
        <div
            class="w-full rounded-xl px-3.5 py-2.5 border flex items-center justify-between gap-2 shadow-2xs"
            :class="$store.ui.hasOpenCycle
                ? 'bg-light-success-bg dark:bg-dark-success-bg border-success/60 text-light-success-text dark:text-dark-success-text'
                : 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning text-light-warning-text dark:text-dark-warning-text'"
        >
            <div class="flex items-center gap-2 min-w-0">
                <span
                    class="w-2.5 h-2.5 rounded-full shrink-0"
                    :class="$store.ui.hasOpenCycle ? 'bg-success' : 'bg-warning'"
                ></span>
                <span class="text-xs font-extrabold truncate" x-text="$store.ui.hasOpenCycle ? 'دورة التصفية الحالية: مفتوحة ونشطة' : 'تنبيه: لا توجد دورة تصفية مفتوحة حالياً'">
                    دورة التصفية الحالية: مفتوحة ونشطة
                </span>
            </div>

            <a
                href="{{ route('distributor.inventory') }}"
                class="text-[11px] font-extrabold underline shrink-0 tabular-nums"
            >
                جرد السيارة (<span x-text="$store.ui.totalVanProductsCount">0</span> أصناف)
            </a>
        </div>

        {{-- Live Exchange Rates Strip + Open Cycle Cash Boxes --}}
        <div
            x-cloak
            x-show="$store.ui.cycleCashBoxes.length > 0 || $store.ui.cycleReturnsCount > 0"
            class="flex items-center gap-1.5 overflow-x-auto no-scrollbar"
        >
            <template x-for="box in $store.ui.cycleCashBoxes" :key="'hbox-' + box.currency_code">
                <div
                    class="px-2.5 py-1 rounded-lg border text-[11px] font-extrabold whitespace-nowrap shrink-0 tabular-nums"
                    :class="Number(box.expected_amount) < 0
                        ? 'bg-light-danger-bg dark:bg-dark-danger-bg border-danger/60 text-light-danger-text dark:text-dark-danger-text'
                        : 'bg-light-success-bg/70 dark:bg-dark-success-bg/70 border-success/40 text-light-success-text dark:text-dark-success-text'"
                >
                    <span>صندوق:</span>
                    <span x-text="(Number(box.expected_amount) < 0 ? '-' : '') + $store.ui.formatMoney(Math.abs(Number(box.expected_amount) || 0)) + ' ' + $store.ui.currencySymbol(box.currency_code)"></span>
                </div>
            </template>

            <a
                x-show="$store.ui.cycleReturnsCount > 0"
                href="{{ route('distributor.inventory', ['tab' => 'returns']) }}"
                class="px-2.5 py-1 rounded-lg bg-light-warning-bg dark:bg-dark-warning-bg border border-warning/60 text-[11px] font-extrabold text-light-warning-text dark:text-dark-warning-text whitespace-nowrap shrink-0 tabular-nums"
            >
                مرتجعات: <span x-text="$store.ui.cycleReturnsCount">0</span>
            </a>
        </div>

        <div
            x-cloak
            x-show="$store.ui.currencies.length > 0"
            class="flex items-center gap-1.5 overflow-x-auto no-scrollbar"
        >
            <template x-for="curr in $store.ui.currencies" :key="curr.code">
                <div class="px-2.5 py-1 rounded-lg bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant whitespace-nowrap shrink-0 tabular-nums">
                    <span class="font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="curr.code"></span>:
                    <span x-show="curr.is_base">العملة الأساسية (1.00)</span>
                    <span x-show="!curr.is_base">
                        <span x-text="formatExchangeRate(curr.exchange_rate)"></span> ر.ي
                    </span>
                </div>
            </template>
        </div>
    </div>

    {{-- Horizontal Filter Pills + Compact "+ بقالة جديدة" Action Button --}}
    <div class="px-4 py-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar flex-1 min-w-0">
            <button
                type="button"
                @click="selectAllFilter()"
                :class="(!selectedRegionId && !hasDebtOnly)
                    ? 'bg-primary text-on-primary border-primary shadow-2xs'
                    : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                class="px-3.5 py-1.5 rounded-full border text-xs font-bold whitespace-nowrap transition shrink-0"
            >
                الكل
            </button>

            <button
                type="button"
                @click="toggleDebtFilter()"
                :class="hasDebtOnly
                    ? 'bg-danger text-white border-danger shadow-2xs'
                    : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                class="px-3.5 py-1.5 rounded-full border text-xs font-bold whitespace-nowrap transition shrink-0"
            >
                عليهم آجل
            </button>

            <template x-for="reg in $store.ui.regions" :key="reg.id">
                <button
                    type="button"
                    @click="selectRegionFilter(reg.id)"
                    :class="String(selectedRegionId) === String(reg.id)
                        ? 'bg-primary text-on-primary border-primary shadow-2xs'
                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                    class="px-3.5 py-1.5 rounded-full border text-xs font-bold whitespace-nowrap transition shrink-0"
                    x-text="reg.name"
                ></button>
            </template>
        </div>

        <button
            type="button"
            @click="$store.ui.openAddStore()"
            class="jawas-add-store-pill shrink-0"
            title="إضافة بقالة جديدة"
            aria-label="إضافة بقالة جديدة"
        >
            + بقالة جديدة
        </button>
    </div>

    {{-- Grocery Store List --}}
    <main class="jawas-main-safe flex-1 px-4 space-y-2.5 jawas-home-list">
        {{-- Compact 1-Tap PWA Install Prompt Banner (visible only when Chrome fires beforeinstallprompt) --}}
        <div
            x-cloak
            x-show="$store.ui.canInstallApp"
            class="jawas-install-card flex items-center justify-between gap-2.5 shadow-2xs"
        >
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('assets/icons/icon-192.png') }}" alt="جواس" class="w-9 h-9 rounded-xl shadow-2xs shrink-0">
                <div class="min-w-0">
                    <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface truncate">
                        ثبّت تطبيق جواس كبرنامج مستقل
                    </div>
                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant truncate">
                        أيقونة على الشاشة الرئيسية وعمل أسرع
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    @click="$store.ui.promptInstall()"
                    class="jawas-tap px-3 py-1.5 rounded-xl bg-primary text-on-primary text-xs font-extrabold shadow-2xs"
                >
                    تثبيت
                </button>
                <button
                    type="button"
                    @click="$store.ui.dismissInstallBanner()"
                    class="w-7 h-7 rounded-lg bg-black/5 dark:bg-white/10 text-light-on-surface-variant dark:text-dark-on-surface-variant text-xs font-extrabold flex items-center justify-center"
                    aria-label="إغلاق"
                >
                    ×
                </button>
            </div>
        </div>

        {{-- Live API + Offline Pending Customers --}}
        <template x-if="apiReady">
            <div class="space-y-2.5 pb-32">
                <div
                    x-show="filteredApiCustomers.length === 0 && !loadingCustomers"
                    class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center space-y-3 shadow-2xs"
                >
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5L4.5 4h15L21 9.5M3 9.5a2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 003 0M5 12v8h14v-8" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <div class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                            لا توجد بقالات مطابقة حالياً
                        </div>
                        <p class="text-xs font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                            جرّب مسح خيارات البحث أو أضف بقالة جديدة إلى خط السير
                        </p>
                    </div>
                    <div class="flex items-center justify-center gap-2 pt-1">
                        <button
                            type="button"
                            x-show="searchQuery !== '' || selectedRegionId || hasDebtOnly"
                            @click="searchQuery = ''; selectAllFilter()"
                            class="jawas-tap px-3.5 py-2 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface"
                        >
                            عرض جميع البقالات
                        </button>
                        <button
                            type="button"
                            @click="$store.ui.openAddStore()"
                            class="jawas-tap px-3.5 py-2 rounded-xl bg-primary text-on-primary text-xs font-extrabold shadow-2xs"
                        >
                            + إضافة بقالة جديدة
                        </button>
                    </div>
                </div>

                <template x-for="customer in filteredApiCustomers" :key="customer.id">
                    <a
                        :href="storeUrl(customer)"
                        class="jawas-tap block rounded-xl bg-light-surface-container dark:bg-dark-surface-container border p-3.5 shadow-2xs hover:border-primary/50 transition"
                        :class="customer.pending_sync
                            ? 'border-warning/80'
                            : (customer.sync_failed ? 'border-danger/80' : 'border-light-outline-variant dark:border-dark-outline')"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-primary dark:text-dark-success-text flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5L4.5 4h15L21 9.5M3 9.5a2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 003 0M5 12v8h14v-8" />
                                    </svg>
                                </div>
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface truncate" x-text="customer.name"></h2>
                                        <span
                                            x-show="customer.pending_sync"
                                            class="px-2 py-0.5 rounded-md bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[10px] font-extrabold shrink-0"
                                        >
                                            بانتظار المزامنة
                                        </span>
                                        <span
                                            x-show="customer.sync_failed"
                                            class="px-2 py-0.5 rounded-md bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text text-[10px] font-extrabold shrink-0"
                                        >
                                            فشلت المزامنة
                                        </span>
                                    </div>

                                    <div class="text-xs font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center gap-1 min-w-0">
                                        <svg class="w-3.5 h-3.5 shrink-0 text-primary dark:text-dark-success-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z" />
                                            <circle cx="12" cy="11" r="2.2" />
                                        </svg>
                                        <span class="truncate">
                                            <span x-text="$store.ui.regionNameById(customer.region_id)"></span>
                                            <span x-show="customer.address && String(customer.address).trim() !== ''"> • <span x-text="customer.address"></span></span>
                                        </span>
                                    </div>

                                    <p
                                        x-show="$store.ui.localPhone(customer) !== ''"
                                        class="text-[11px] font-bold text-light-on-surface-variant/90 dark:text-dark-on-surface-variant/90 tabular-nums"
                                    >
                                        <span dir="ltr" x-text="$store.ui.localPhone(customer)"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-col items-end gap-1 shrink-0 tabular-nums">
                                <template x-for="badge in $store.ui.customerCurrencyBadges(customer)" :key="customer.id + '-' + badge.currency_code">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-[11px] font-extrabold whitespace-nowrap"
                                        :class="badge.badgeClass"
                                        x-text="badge.text"
                                    ></span>
                                </template>
                            </div>
                        </div>
                    </a>
                </template>
            </div>
        </template>

        {{-- Initial Loading Skeleton before API / Bootstrap Hydrates --}}
        <div
            x-show="!apiReady"
            class="space-y-2.5 pb-28"
            aria-hidden="true"
        >
            @for ($s = 0; $s < 4; $s++)
                <div class="rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 shadow-2xs flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <div class="w-10 h-10 rounded-xl jawas-skeleton shrink-0"></div>
                        <div class="space-y-2 flex-1 min-w-0">
                            <div class="h-3.5 w-32 jawas-skeleton"></div>
                            <div class="h-2.5 w-44 jawas-skeleton"></div>
                        </div>
                    </div>
                    <div class="h-6 w-20 rounded-lg jawas-skeleton shrink-0"></div>
                </div>
            @endfor
        </div>
    </main>

    {{-- Bottom-Left Floating Action Buttons (MAX 2: Quick POS Sale | Quick Payment Receipt) --}}
    <div class="jawas-fab-stack">
        {{-- Button 1 (Primary): Quick POS Sale (فاتورة مبيعات) --}}
        <a
            href="{{ route('distributor.pos') }}"
            onclick="if(window.jawasHaptic){window.jawasHaptic(10);}"
            class="jawas-fab-btn jawas-tap jawas-fab-pos"
            title="فاتورة مبيعات"
            aria-label="فاتورة مبيعات"
        >
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z" />
            </svg>
        </a>

        {{-- Button 2 (Secondary): Quick Payment Receipt (سند قبض) --}}
        <button
            type="button"
            @click="if(window.jawasHaptic){window.jawasHaptic(10);} $store.ui.openPaymentModal()"
            class="jawas-fab-btn jawas-tap jawas-fab-payment"
            title="سند قبض"
            aria-label="سند قبض"
        >
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
        </button>
    </div>

    {{-- Fixed Bottom KPI Summary Bar (100% Live Exact Per-Currency Reactive Values) --}}
    <footer class="jawas-safe-footer fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-brand-header text-on-brand-header px-3 py-2.5 border-t border-white/15 shadow-2xl">
        <div class="grid grid-cols-3 divide-x divide-x-reverse divide-white/15 text-center tabular-nums items-center">
            <div class="px-1 flex flex-col justify-center min-w-0">
                <div class="text-[11px] text-emerald-100/85 font-medium">الكاش المتوقع</div>
                <div
                    x-show="$store.ui.expectedCashEntries.length === 0"
                    class="text-sm font-extrabold text-dark-success-text mt-0.5"
                >0</div>
                <div
                    x-show="$store.ui.expectedCashEntries.length > 0"
                    class="flex flex-col items-center justify-center gap-0.5 mt-0.5"
                >
                    <template x-for="entry in $store.ui.expectedCashEntries" :key="'exp-' + entry.currency_code">
                        <div
                            class="font-extrabold leading-tight whitespace-nowrap"
                            :class="[
                                $store.ui.expectedCashEntries.length > 1 ? 'text-xs' : 'text-sm',
                                Number(entry.amount) < 0 ? 'text-rose-300' : 'text-dark-success-text'
                            ]"
                            x-text="entry.formatted + ' ' + entry.symbol"
                        ></div>
                    </template>
                </div>
            </div>

            <div class="px-1 flex flex-col justify-center min-w-0">
                <div class="text-[11px] text-emerald-100/85 font-medium">كراتين السيارة</div>
                <div
                    class="text-sm font-extrabold text-white mt-0.5"
                    x-text="$store.ui.totalVanCartons + ' كرتون'"
                >0 كرتون</div>
            </div>

            <div class="px-1 flex flex-col justify-center min-w-0">
                <div class="text-[11px] text-emerald-100/85 font-medium">الآجل بالسوق</div>
                <div
                    x-show="$store.ui.marketCreditEntries.length === 0"
                    class="text-sm font-extrabold text-dark-warning-text mt-0.5"
                >0</div>
                <div
                    x-show="$store.ui.marketCreditEntries.length > 0"
                    class="flex flex-col items-center justify-center gap-0.5 mt-0.5"
                >
                    <template x-for="entry in $store.ui.marketCreditEntries" :key="'mkt-' + entry.currency_code">
                        <div
                            class="font-extrabold text-dark-warning-text leading-tight whitespace-nowrap"
                            :class="$store.ui.marketCreditEntries.length > 1 ? 'text-xs' : 'text-sm'"
                            x-text="entry.formatted + ' ' + entry.symbol"
                        ></div>
                    </template>
                </div>
            </div>
        </div>
    </footer>
</div>
@endsection
