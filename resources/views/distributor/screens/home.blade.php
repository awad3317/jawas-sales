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
    <header class="sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 py-3.5 shadow-md">
        <div class="flex items-center justify-between gap-2.5">
            <div class="flex items-center gap-3 min-w-0">
                {{-- Hamburger Button --}}
                <button
                    type="button"
                    @click="$store.ui.drawerOpen = true"
                    class="relative w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition shrink-0"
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
                    <div class="flex items-center gap-2">
                        <h1 class="text-base font-extrabold leading-tight truncate" x-text="$store.ui.distributorName">
                            ريال يمني
                        </h1>
                        <span class="sr-only">ريال يمني</span>
                    </div>
                    <p class="text-[11px] text-emerald-100/85 truncate">
                        <span x-show="$store.ui.distributorRegionName" x-text="'خط ' + $store.ui.distributorRegionName + ' • '"></span>
                        <span>العملة الأساسية: ريال يمني</span>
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

        {{-- Compact Outbox Sync Badge (Shown whenever pending or failed outbox items > 0) --}}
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
                type="text"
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
                class="text-[11px] font-extrabold underline shrink-0"
            >
                جرد السيارة (<span x-text="$store.ui.bootstrapLoaded ? $store.ui.totalVanProductsCount : 4">4</span> أصناف)
            </a>
        </div>

        {{-- Live Exchange Rates Strip (YER, SAR, USD) --}}
        <div
            x-cloak
            x-show="$store.ui.currencies.length > 0"
            class="flex items-center gap-1.5 overflow-x-auto no-scrollbar"
        >
            <template x-for="curr in $store.ui.currencies" :key="curr.code">
                <div class="px-2.5 py-1 rounded-lg bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant whitespace-nowrap shrink-0 tabular-nums">
                    <span class="font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="curr.code"></span>:
                    <span x-show="curr.is_base">العملة الأساسية (1)</span>
                    <span x-show="!curr.is_base">
                        <span x-text="formatMoney(curr.exchange_rate)"></span> ر.ي
                    </span>
                </div>
            </template>
        </div>
    </div>

    {{-- Horizontal Filter Pills (All, Has Debt, + Live Regions) --}}
    <div class="px-4 py-3">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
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

            {{-- Dynamic Live Regions from API --}}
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
    </div>

    {{-- Grocery Store List (generous bottom clearance so stacked FABs never overlap debt badges) --}}
    <main class="flex-1 px-4 pb-36 space-y-2.5">
        {{-- Live API + Offline Pending Customers --}}
        <template x-if="apiReady">
            <div class="space-y-2.5 pb-28">
                <div
                    x-show="filteredApiCustomers.length === 0 && !loadingCustomers"
                    class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
                >
                    لا توجد بقالات مطابقة لخيارات البحث أو التصفية الحالية.
                </div>

                <template x-for="customer in filteredApiCustomers" :key="customer.id">
                    <a
                        :href="storeUrl(customer)"
                        class="block rounded-xl bg-light-surface-container dark:bg-dark-surface-container border p-3.5 shadow-2xs hover:border-primary/50 active:scale-[0.995] transition"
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

                                    <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant truncate">
                                        <span x-text="$store.ui.regionNameById(customer.region_id)"></span>
                                        <span x-show="customer.address"> • <span x-text="customer.address"></span></span>
                                    </p>

                                    <p
                                        x-show="$store.ui.localPhone(customer) !== ''"
                                        class="text-[11px] font-bold text-light-on-surface-variant/90 dark:text-dark-on-surface-variant/90 tabular-nums"
                                    >
                                        <span dir="ltr" x-text="$store.ui.localPhone(customer)"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="text-left shrink-0 tabular-nums">
                                <span
                                    x-show="Number(customer.current_balance) > 0"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-extrabold bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text"
                                >
                                    عليه <span class="mx-1" x-text="formatMoney(customer.current_balance)"></span> ر.ي
                                </span>
                                <span
                                    x-show="Number(customer.current_balance) <= 0"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-extrabold bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text"
                                >
                                    خالص 0 ر.ي
                                </span>
                            </div>
                        </div>
                    </a>
                </template>
            </div>
        </template>

        {{-- SSR Fallback (Preserves instant render before API hydration) --}}
        <div x-show="!apiReady" class="space-y-2.5 pb-28">
            @foreach ($stores as $store)
                <a
                    href="{{ route('distributor.statement', $store['id']) }}"
                    class="block rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 shadow-2xs hover:border-primary/50 active:scale-[0.995] transition"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-primary dark:text-dark-success-text flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5L4.5 4h15L21 9.5M3 9.5a2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 003 0M5 12v8h14v-8" />
                                </svg>
                            </div>
                            <div class="min-w-0 space-y-0.5">
                                <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface truncate">
                                    {{ $store['name'] }}
                                </h2>
                                <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant truncate">
                                    {{ $store['region'] }}@if (!empty($store['address'])) • {{ $store['address'] }}@endif
                                </p>
                                @if (!empty($store['phone_local']))
                                    <p class="text-[11px] font-bold text-light-on-surface-variant/90 dark:text-dark-on-surface-variant/90 tabular-nums">
                                        <span dir="ltr">{{ $store['phone_local'] }}</span>
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="text-left shrink-0 tabular-nums">
                            @if ($store['balance'] > 0)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-extrabold bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text">
                                    عليه {{ number_format($store['balance']) }} ر.ي
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-extrabold bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text">
                                    خالص 0 ر.ي
                                </span>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </main>

    {{-- Two Stacked FABs (Bottom-left above Fixed Bottom Summary Bar) --}}
    <div class="fixed bottom-24 inset-x-0 max-w-[430px] mx-auto px-4 z-30 pointer-events-none flex justify-end">
        <div class="flex flex-col items-center gap-3 pointer-events-auto">
            {{-- Top FAB: bg-warning with bolt icon -> links to POS --}}
            <a
                href="{{ route('distributor.pos') }}"
                class="w-12 h-12 rounded-2xl bg-warning text-on-warning shadow-lg flex items-center justify-center hover:brightness-105 active:scale-95 transition"
                title="بيع سريع"
                aria-label="بيع سريع"
            >
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z" />
                </svg>
            </a>

            {{-- Bottom FAB: bg-primary with add icon -> opens Add Store Bottom Sheet --}}
            <button
                type="button"
                @click="$store.ui.openAddStore()"
                class="w-14 h-14 rounded-2xl bg-primary text-on-primary shadow-xl flex items-center justify-center hover:brightness-110 active:scale-95 transition"
                title="إضافة بقالة جديدة"
                aria-label="إضافة بقالة جديدة"
            >
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Fixed Bottom Summary Bar (Live Bootstrap Values) --}}
    <footer class="fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-brand-header text-on-brand-header px-3 py-2.5 border-t border-white/15 shadow-2xl">
        <div class="grid grid-cols-3 divide-x divide-x-reverse divide-white/15 text-center tabular-nums">
            <div class="px-1">
                <div class="text-[11px] text-emerald-100/85 font-medium">الكاش المتوقع</div>
                <div
                    class="text-sm font-extrabold text-dark-success-text mt-0.5"
                    x-text="$store.ui.bootstrapLoaded ? formatMoney($store.ui.expectedCash) : '{{ number_format($summary['cash_in_hand']) }}'"
                >
                    {{ number_format($summary['cash_in_hand']) }}
                </div>
            </div>

            <div class="px-1">
                <div class="text-[11px] text-emerald-100/85 font-medium">كراتين السيارة</div>
                <div
                    class="text-sm font-extrabold text-white mt-0.5"
                    x-text="$store.ui.bootstrapLoaded ? ($store.ui.totalVanCartons + ' كرتون') : '{{ $summary['car_cartons'] }}'"
                >
                    {{ $summary['car_cartons'] }}
                </div>
            </div>

            <div class="px-1">
                <div class="text-[11px] text-emerald-100/85 font-medium">الآجل بالسوق</div>
                <div
                    class="text-sm font-extrabold text-dark-warning-text mt-0.5"
                    x-text="$store.ui.bootstrapLoaded ? formatMoney($store.ui.totalMarketCredit) : '{{ number_format($summary['market_credit']) }}'"
                >
                    {{ number_format($summary['market_credit']) }}
                </div>
            </div>
        </div>
    </footer>
</div>
@endsection
