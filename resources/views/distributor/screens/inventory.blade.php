@extends('distributor.layouts.app')

@section('title', 'جرد السيارة والفواتير — شركة جواس')

@section('content')
<div
    x-data="inventoryScreen(@js([
        'activeTab' => $activeTab,
    ]))"
    class="flex-1 flex flex-col min-h-screen"
>
    {{-- Top Bar + Segmented Tabs --}}
    <header class="sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 pt-3.5 pb-3 shadow-md space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('distributor.home') }}"
                    class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center shrink-0 transition"
                    aria-label="رجوع"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7" />
                    </svg>
                </a>
                <h1 class="text-base font-extrabold">جرد السيارة والفواتير</h1>
            </div>

            <button
                type="button"
                @click="$store.ui.refreshData(false)"
                :disabled="$store.ui.syncing"
                class="h-9 px-3 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-extrabold flex items-center gap-1.5 transition disabled:opacity-60"
            >
                <svg :class="$store.ui.syncing ? 'animate-spin' : ''" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>تحديث البيانات</span>
            </button>
        </div>

        {{-- Segmented Tabs: [ جرد السيارة ] | [ فواتير الفترة ] --}}
        <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-black/20">
            <button
                type="button"
                @click="activeTab = 'stock'"
                :class="activeTab === 'stock'
                    ? 'bg-white text-brand-header shadow-sm'
                    : 'text-emerald-100 hover:bg-white/10'"
                class="h-9 rounded-lg text-xs font-extrabold transition"
            >
                جرد السيارة
            </button>
            <button
                type="button"
                @click="activeTab = 'invoices'"
                :class="activeTab === 'invoices'
                    ? 'bg-white text-brand-header shadow-sm'
                    : 'text-emerald-100 hover:bg-white/10'"
                class="h-9 rounded-lg text-xs font-extrabold transition"
            >
                فواتير الفترة
            </button>
        </div>
    </header>

    <main class="flex-1 px-4 py-4 space-y-3">
        {{-- Tab 1: Car Inventory (Live Van Stocks from Bootstrap) --}}
        <section x-show="activeTab === 'stock'" class="space-y-3">
            {{-- Live Summary Card --}}
            <div
                x-cloak
                x-show="$store.ui.bootstrapLoaded"
                class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 shadow-2xs grid grid-cols-3 divide-x divide-x-reverse divide-light-outline-variant dark:divide-dark-outline text-center tabular-nums"
            >
                <div>
                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">عدد الأصناف</div>
                    <div class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface mt-0.5" x-text="$store.ui.vanStocks.length">0</div>
                </div>
                <div>
                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">إجمالي الكراتين</div>
                    <div class="text-sm font-extrabold text-primary dark:text-dark-success-text mt-0.5" x-text="$store.ui.totalVanCartons">0</div>
                </div>
                <div>
                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">الوحدات المفتوحة</div>
                    <div class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface mt-0.5" x-text="$store.ui.totalVanPackets">0</div>
                </div>
            </div>

            {{-- Live Van Stock Items --}}
            <template x-if="$store.ui.bootstrapLoaded">
                <div class="space-y-3">
                    <div
                        x-show="$store.ui.vanStocks.length === 0"
                        class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
                    >
                        لا توجد بضاعة مسجلة في السيارة حالياً.
                    </div>

                    <template x-for="stock in $store.ui.vanStocks" :key="stock.id">
                        <div class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-4 shadow-2xs space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="stock.product_name || ('صنف #' + stock.product_id)"></h2>
                                <span
                                    class="px-2.5 py-1 rounded-lg text-xs font-extrabold tabular-nums"
                                    :class="Number(stock.quantity_base_units) > 0
                                        ? 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text'
                                        : 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text'"
                                    x-text="stock.formatted"
                                ></span>
                            </div>

                            <div class="flex items-center justify-between text-xs font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums pt-1 border-t border-light-outline-variant dark:border-dark-outline">
                                <span x-text="unitBreakdownLabel(stock)"></span>
                                <span>إجمالي الوحدات الصغرى: <strong class="text-light-on-surface dark:text-dark-on-surface" x-text="stock.quantity_base_units"></strong></span>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            {{-- SSR Fallback before API Bootstrap Hydrates --}}
            <div x-show="!$store.ui.bootstrapLoaded" class="space-y-3">
                @foreach ($stockItems as $item)
                    @php
                        $barClass = match ($item['tone']) {
                            'success' => 'bg-success',
                            'warning' => 'bg-warning',
                            'danger' => 'bg-danger',
                            default => 'bg-primary',
                        };
                        $badgeClass = match ($item['tone']) {
                            'success' => 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text',
                            'warning' => 'bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text',
                            'danger' => 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text',
                            default => 'bg-light-surface-container-high dark:bg-dark-surface-container-high text-primary dark:text-dark-success-text',
                        };
                    @endphp
                    <div class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-4 shadow-2xs space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                                {{ $item['name'] }}
                            </h2>
                            <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold {{ $badgeClass }}">
                                {{ $item['human_qty'] }}
                            </span>
                        </div>

                        <div class="w-full h-2.5 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high overflow-hidden">
                            <div
                                class="h-full rounded-full {{ $barClass }} transition-all"
                                style="width: {{ $item['percentage'] }}%"
                            ></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Tab 2: Recent Invoices (Phase 3 Preparation Notice) --}}
        <section x-cloak x-show="activeTab === 'invoices'" class="space-y-3">
            <div class="rounded-xl bg-light-warning-bg dark:bg-dark-warning-bg border border-warning px-3.5 py-2.5 text-xs font-extrabold text-light-warning-text dark:text-dark-warning-text">
                قيد التجهيز — سيتم ربط الفواتير والسندات في المرحلة القادمة
            </div>

            @foreach ($invoices as $invoice)
                <div class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-4 shadow-2xs space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                                {{ $invoice['title'] }}
                            </h2>
                            <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                                {{ $invoice['time'] }}
                            </p>
                        </div>

                        @if ($invoice['sync_status'] === 'synced')
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text">
                                {{ $invoice['sync_label'] }}
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text">
                                {{ $invoice['sync_label'] }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-light-outline-variant dark:border-dark-outline">
                        <div class="flex items-center gap-2">
                            <span class="text-base font-extrabold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                                {{ number_format($invoice['amount']) }} ر.ي
                            </span>
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high">
                                {{ $invoice['payment_type'] }}
                            </span>
                        </div>

                        <button
                            type="button"
                            @click="reprintInvoice()"
                            class="h-9 px-3.5 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface text-xs font-extrabold hover:opacity-90 transition flex items-center gap-1.5"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                            </svg>
                            <span>إعادة طباعة</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </section>
    </main>
</div>
@endsection
