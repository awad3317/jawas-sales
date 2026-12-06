@extends('distributor.layouts.app')

@section('title', 'شركة جواس — نظام الموزعين')

@section('content')
<div
    x-data="homeScreen(@js([
        'filters' => $filters,
        'summary' => $summary,
        'statementBaseUrl' => url('/app/statement'),
    ]))"
    class="flex-1 flex flex-col min-h-screen"
>
    {{-- Top App Bar --}}
    <header class="sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 py-3.5 shadow-md">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                {{-- Hamburger Button with Red Unsynced Dot --}}
                <button
                    type="button"
                    @click="$store.ui.drawerOpen = true"
                    class="relative w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition"
                    aria-label="فتح القائمة الجانبية"
                >
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span
                        x-show="$store.ui.unsyncedCount > 0"
                        class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-danger ring-2 ring-brand-header"
                    ></span>
                </button>

                <div>
                    <h1 class="text-base font-extrabold leading-tight">ريال يمني</h1>
                    <p class="text-[11px] text-emerald-100/85">دفتر البقالات والتحصيل الميداني</p>
                </div>
            </div>

            {{-- Action Icons: search, calendar_today, filter_alt --}}
            <div class="flex items-center gap-1.5">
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
                    @click="todayOnly = !todayOnly"
                    :class="todayOnly ? 'bg-warning text-on-warning' : 'bg-white/10 hover:bg-white/20 text-white'"
                    class="w-9 h-9 rounded-xl flex items-center justify-center transition"
                    title="فواتير اليوم"
                    aria-label="التقويم"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 2v4M8 2v4M3 10h18" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="cycleFilter()"
                    class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition"
                    title="تصفية سريعة"
                    aria-label="تصفية"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5h18l-7 8v5l-4 2v-7L3 5z" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Expandable Search Input --}}
        <div x-cloak x-show="searchOpen" x-transition class="mt-3">
            <input
                type="search"
                x-model="searchQuery"
                placeholder="ابحث باسم البقالة، المنطقة، أو الهاتف..."
                class="w-full h-10 px-3.5 rounded-xl bg-white/15 border border-white/20 text-sm text-white placeholder:text-emerald-100/70 focus:outline-none focus:bg-white/20"
            >
        </div>
    </header>

    {{-- Offline Sync Banner --}}
    <div class="px-4 pt-3">
        <button
            type="button"
            @click="toggleSyncBanner()"
            class="w-full rounded-xl px-3.5 py-2.5 border text-right flex items-center gap-2.5 transition shadow-2xs"
            :class="$store.ui.isSynced
                ? 'bg-light-success-bg dark:bg-dark-success-bg border-success text-light-success-text dark:text-dark-success-text'
                : 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning text-light-warning-text dark:text-dark-warning-text'"
        >
            {{-- cloud_off Icon --}}
            <svg x-show="!$store.ui.isSynced" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.5 6.5A5.5 5.5 0 0118 11h1a3 3 0 012.8 4M6.2 6.2A5.5 5.5 0 005 11a4 4 0 001 7.87h11" />
            </svg>
            {{-- cloud_done Icon --}}
            <svg x-cloak x-show="$store.ui.isSynced" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 18a4.5 4.5 0 01-.88-8.91A6 6 0 0117.8 8.2 4 4 0 0118 16.2H7z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 13l2 2 3.5-3.5" />
            </svg>

            <span x-show="!$store.ui.isSynced" class="text-xs font-bold leading-snug">
                أوفلاين — لديك <span x-text="$store.ui.unsyncedCount">3</span> عمليات بانتظار المزامنة • اضغط للمزامنة
            </span>
            <span x-cloak x-show="$store.ui.isSynced" class="text-xs font-bold leading-snug">
                متصل — تمت مزامنة جميع العمليات بنجاح ✓
            </span>
        </button>
    </div>

    {{-- Horizontal Filter Pills --}}
    <div class="px-4 py-3">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            @foreach ($filters as $filter)
                <button
                    type="button"
                    @click="activeFilter = @js($filter)"
                    :class="activeFilter === @js($filter)
                        ? 'bg-primary text-on-primary border-primary shadow-2xs'
                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                    class="px-3.5 py-1.5 rounded-full border text-xs font-bold whitespace-nowrap transition shrink-0"
                >
                    {{ $filter }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Grocery Store List (with pb-36 so bottom item scrolls cleanly above stacked FABs & bottom summary bar) --}}
    <main class="flex-1 px-4 pb-36 space-y-2.5">
        {{-- Newly Added Offline Stores --}}
        <template x-for="store in filteredCustomStores" :key="store.id">
            <a
                :href="storeUrl(store.id)"
                class="block rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 shadow-2xs hover:border-primary/50 transition"
            >
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-primary dark:text-dark-success-text flex items-center justify-center font-extrabold text-sm shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5L4.5 4h15L21 9.5M5 12v8h14v-8" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface truncate" x-text="store.name"></h2>
                            <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5 truncate">
                                <span x-text="store.region"></span> • <span x-text="store.last_invoice"></span>
                            </p>
                        </div>
                    </div>

                    <div class="text-left shrink-0">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-extrabold bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text">
                            خالص 0 ر.ي
                        </span>
                    </div>
                </div>
            </a>
        </template>

        {{-- Server-Rendered Stores with Reactive Alpine Filtering --}}
        @foreach ($stores as $store)
            <a
                href="{{ route('distributor.statement', $store['id']) }}"
                x-show="matchesStore(@js($store['name']), @js($store['region']), {{ $store['balance'] }}, @js($store['last_invoice']), @js($store['phone']))"
                class="block rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 shadow-2xs hover:border-primary/50 active:scale-[0.995] transition"
            >
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-primary dark:text-dark-success-text flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5L4.5 4h15L21 9.5M3 9.5a2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 003 0M5 12v8h14v-8" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface truncate">
                                {{ $store['name'] }}
                            </h2>
                            <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5 truncate">
                                {{ $store['region'] }} • {{ $store['last_invoice'] }}
                            </p>
                        </div>
                    </div>

                    <div class="text-left shrink-0">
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
                @click="$store.ui.addStoreOpen = true"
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

    {{-- Fixed Bottom Summary Bar --}}
    <footer class="fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-brand-header text-on-brand-header px-3 py-2.5 border-t border-white/15 shadow-2xl">
        <div class="grid grid-cols-3 divide-x divide-x-reverse divide-white/15 text-center">
            <div class="px-1">
                <div class="text-[11px] text-emerald-100/85 font-medium">الكاش بيدك</div>
                <div class="text-sm font-extrabold text-dark-success-text mt-0.5">
                    {{ number_format($summary['cash_in_hand']) }}
                </div>
            </div>

            <div class="px-1">
                <div class="text-[11px] text-emerald-100/85 font-medium">كراتين السيارة</div>
                <div class="text-sm font-extrabold text-white mt-0.5">
                    {{ $summary['car_cartons'] }}
                </div>
            </div>

            <div class="px-1">
                <div class="text-[11px] text-emerald-100/85 font-medium">الآجل بالسوق</div>
                <div class="text-sm font-extrabold text-dark-warning-text mt-0.5">
                    {{ number_format($summary['market_credit']) }}
                </div>
            </div>
        </div>
    </footer>
</div>
@endsection
