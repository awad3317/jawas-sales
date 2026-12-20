@extends('distributor.layouts.app')

@section('title', 'جرد السيارة وفواتير المبيعات — شركة جواس')

@section('content')
<div
    x-data="inventoryScreen(@js([
        'activeTab' => $activeTab,
    ]))"
    class="flex-1 flex flex-col min-h-screen"
>
    {{-- Top Bar + Segmented Tabs --}}
    <header class="jawas-safe-header sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 pt-3.5 pb-3 shadow-md space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-3 min-w-0">
                <a
                    href="{{ route('distributor.home') }}"
                    class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center shrink-0 transition"
                    aria-label="رجوع"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7" />
                    </svg>
                </a>
                <h1 class="text-base font-extrabold truncate">جرد السيارة وفواتير المبيعات</h1>
            </div>

            <button
                type="button"
                @click="$store.ui.refreshData(false).then(() => { fetchCycleInvoices(); fetchCycleReturns(); })"
                :disabled="$store.ui.syncing"
                class="h-9 px-3 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-extrabold flex items-center gap-1.5 transition disabled:opacity-60 shrink-0"
            >
                <svg :class="$store.ui.syncing ? 'animate-spin' : ''" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>تحديث البيانات</span>
            </button>
        </div>

        {{-- Segmented Tabs: [ جرد السيارة ] | [ فواتير المبيعات ] | [ المرتجعات ] --}}
        <div class="grid grid-cols-3 gap-1 p-1 rounded-xl bg-black/20">
            <button
                type="button"
                @click="activeTab = 'stock'"
                :class="activeTab === 'stock'
                    ? 'bg-white text-brand-header shadow-sm'
                    : 'text-emerald-100 hover:bg-white/10'"
                class="h-9 rounded-lg text-[11px] font-extrabold transition truncate px-1"
            >
                جرد السيارة
            </button>
            <button
                type="button"
                @click="activeTab = 'invoices'; fetchCycleInvoices();"
                :class="activeTab === 'invoices'
                    ? 'bg-white text-brand-header shadow-sm'
                    : 'text-emerald-100 hover:bg-white/10'"
                class="h-9 rounded-lg text-[11px] font-extrabold transition truncate px-1"
            >
                المبيعات (<span class="tabular-nums" x-text="combinedInvoices.length">0</span>)
            </button>
            <button
                type="button"
                @click="activeTab = 'returns'; fetchCycleReturns();"
                :class="activeTab === 'returns'
                    ? 'bg-white text-brand-header shadow-sm'
                    : 'text-emerald-100 hover:bg-white/10'"
                class="h-9 rounded-lg text-[11px] font-extrabold transition truncate px-1"
            >
                المرتجعات (<span class="tabular-nums" x-text="combinedReturns.length">0</span>)
            </button>
        </div>
    </header>

    <main class="flex-1 px-4 py-4 space-y-3.5">
        {{-- Quick Links to POS & Custody --}}
        <div class="grid grid-cols-2 gap-2.5">
            <a
                href="{{ route('distributor.pos') }}"
                class="h-10 rounded-xl bg-primary text-on-primary text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-2xs hover:opacity-95 transition"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z" />
                </svg>
                <span>فاتورة مبيعات جديدة</span>
            </a>
            <a
                href="{{ route('distributor.custody') }}"
                class="h-10 rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline text-light-on-surface dark:text-dark-on-surface text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-2xs hover:border-primary/50 transition"
            >
                <svg class="w-4 h-4 text-primary dark:text-dark-success-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                <span>استلام عهدة جديدة</span>
            </a>
        </div>

        {{-- Tab 1: Car Inventory (Live Van Stocks from Bootstrap) --}}
        <section x-show="activeTab === 'stock'" class="space-y-3">
            {{-- Live Summary Card --}}
            <div class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 shadow-2xs grid grid-cols-3 divide-x divide-x-reverse divide-light-outline-variant dark:divide-dark-outline text-center tabular-nums">
                <div>
                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">الأصناف المتوفرة</div>
                    <div class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface mt-0.5" x-text="$store.ui.totalVanProductsCount">0</div>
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

            <div
                x-show="$store.ui.vanStocks.length === 0"
                class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
            >
                لا توجد بضاعة مسجلة في السيارة حالياً — يمكنك تحميل بضاعة من شاشة استلام عهدة جديدة.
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
                        <div class="flex items-center gap-2">
                            <span x-show="!isCartonOnlyStock(stock) || Number(stock.packets) > 0">إجمالي الوحدات الصغرى: <strong class="text-light-on-surface dark:text-dark-on-surface" x-text="stock.quantity_base_units"></strong></span>
                            <span x-show="isCartonOnlyStock(stock)" class="font-bold text-primary dark:text-dark-success-text" x-text="(stock.major_unit_name || stock.large_unit_name || ($store.ui.productById(stock.product_id) ? ($store.ui.productById(stock.product_id).major_unit_name || $store.ui.productById(stock.product_id).large_unit_name) : '') || 'كرتون') + ' فقط'"></span>
                        </div>
                    </div>
                </div>
            </template>
        </section>

        {{-- Tab 2: Live Current-Cycle Invoices + Offline Queued Invoices --}}
        <section x-cloak x-show="activeTab === 'invoices'" class="space-y-3">
            <div
                x-show="loadingInvoices && combinedInvoices.length === 0"
                class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
            >
                جاري تحميل فواتير المبيعات للدورة الحالية...
            </div>

            <div
                x-show="!loadingInvoices && combinedInvoices.length === 0"
                class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
            >
                لا توجد فواتير مبيعات مسجلة في الدورة الحالية حتى الآن.
            </div>

            <template x-for="inv in combinedInvoices" :key="inv.id">
                <div
                    class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border p-4 shadow-2xs space-y-3"
                    :class="inv.pending_sync
                        ? 'border-warning'
                        : (inv.sync_failed ? 'border-danger' : 'border-light-outline-variant dark:border-dark-outline')"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                                    <span dir="ltr" class="tabular-nums" x-text="inv.invoice_number"></span>
                                    — <span x-text="inv.customer_name"></span>
                                </h2>
                            </div>
                            <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5" x-text="formatDateLabel(inv.device_created_at || inv.created_at)"></p>
                        </div>

                        <span
                            class="px-2.5 py-1 rounded-full text-[11px] font-extrabold shrink-0"
                            :class="inv.pending_sync
                                ? 'bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text'
                                : (inv.sync_failed
                                    ? 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text'
                                    : 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text')"
                            x-text="inv.pending_sync ? 'بانتظار المزامنة' : (inv.sync_failed ? 'تتطلب مراجعة' : '✓ متزامنة')"
                        ></span>
                    </div>

                    <div
                        x-show="inv.sync_error"
                        class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3 py-2 text-xs font-bold text-light-danger-text dark:text-dark-danger-text"
                        x-text="inv.sync_error"
                    ></div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-light-outline-variant dark:border-dark-outline tabular-nums flex-wrap">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-base font-extrabold text-light-on-surface dark:text-dark-on-surface">
                                <span x-text="formatMoney(inv.grand_total_original != null ? inv.grand_total_original : (inv.grand_total_base || inv.grand_total || 0))">0</span>
                                <span x-text="$store.ui.currencySymbol(inv.account_currency_code || inv.currency_code || 'SAR')"></span>
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-md text-[11px] font-extrabold"
                                :class="inv.payment_type === 'cash'
                                    ? 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text'
                                    : (inv.payment_type === 'partial'
                                        ? 'bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text'
                                        : 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text')"
                                x-text="paymentBadgeLabel(inv.payment_type)"
                            ></span>
                            <span
                                x-show="$store.ui.isInvoiceFullyReturned(inv)"
                                class="px-2 py-0.5 rounded-md bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[10px] font-extrabold border border-warning/50"
                            >مُرتجع بالكامل</span>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                x-show="$store.ui.canReturnInvoice(inv)"
                                @click="$store.ui.openSalesReturnModal(inv)"
                                class="jawas-tap h-9 px-3 rounded-xl bg-light-warning-bg dark:bg-dark-warning-bg border border-warning/60 text-light-warning-text dark:text-dark-warning-text text-xs font-extrabold hover:opacity-95 transition flex items-center gap-1"
                            >
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                                </svg>
                                <span>تسجيل مرتجع</span>
                            </button>

                            <span
                                x-show="inv.pending_sync || inv.sync_failed"
                                class="text-[10px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
                            >المرتجع بعد المزامنة</span>

                            <button
                                type="button"
                                @click="openInvoiceForReprint(inv)"
                                class="h-9 px-3 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface text-xs font-extrabold hover:opacity-90 transition flex items-center gap-1.5"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                                </svg>
                                <span x-text="Number(inv.print_count) > 0 ? 'إعادة طباعة' : 'طباعة الإيصال'">إعادة طباعة</span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </section>

        {{-- Tab 3: Open-Cycle Sales Returns + Offline Queued Returns --}}
        <section x-cloak x-show="activeTab === 'returns'" class="space-y-3">
            {{-- Per-Currency Returns Summary Card --}}
            <div class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 shadow-2xs space-y-2.5 tabular-nums">
                <div class="flex items-center justify-between gap-2">
                    <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface">ملخص مرتجعات الدورة الحالية</div>
                    <span class="px-2 py-0.5 rounded-full bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[11px] font-extrabold">
                        <span x-text="combinedReturns.length">0</span> مرتجع
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1.5 border-t border-light-outline-variant dark:border-dark-outline text-xs">
                    <div class="rounded-xl bg-light-success-bg/50 dark:bg-dark-success-bg/40 p-2.5 space-y-1">
                        <div class="text-[10px] font-bold text-light-success-text dark:text-dark-success-text">خصم مديونية</div>
                        <template x-if="$store.ui.formatReturnCurrencyList($store.ui.cycleReturnsSummary.credit_returns_by_currency).length === 0">
                            <div class="font-extrabold text-light-on-surface-variant dark:text-dark-on-surface-variant">0</div>
                        </template>
                        <template x-for="item in $store.ui.formatReturnCurrencyList($store.ui.cycleReturnsSummary.credit_returns_by_currency)" :key="'rcr-' + item.currency_code">
                            <div class="font-extrabold text-light-success-text dark:text-dark-success-text" x-text="item.formatted + ' ' + item.symbol"></div>
                        </template>
                    </div>
                    <div class="rounded-xl bg-light-danger-bg/50 dark:bg-dark-danger-bg/40 p-2.5 space-y-1">
                        <div class="text-[10px] font-bold text-light-danger-text dark:text-dark-danger-text">رد نقدي (كاش)</div>
                        <template x-if="$store.ui.formatReturnCurrencyList($store.ui.cycleReturnsSummary.cash_returns_by_currency).length === 0">
                            <div class="font-extrabold text-light-on-surface-variant dark:text-dark-on-surface-variant">0</div>
                        </template>
                        <template x-for="item in $store.ui.formatReturnCurrencyList($store.ui.cycleReturnsSummary.cash_returns_by_currency)" :key="'rca-' + item.currency_code">
                            <div class="font-extrabold text-light-danger-text dark:text-dark-danger-text" x-text="item.formatted + ' ' + item.symbol"></div>
                        </template>
                    </div>
                </div>
            </div>

            <div
                x-show="loadingReturns && combinedReturns.length === 0"
                class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
            >
                جاري تحميل مرتجعات المبيعات...
            </div>

            <div
                x-show="!loadingReturns && combinedReturns.length === 0"
                class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
            >
                لا توجد مرتجعات مبيعات مسجلة في الدورة الحالية حتى الآن.
            </div>

            <template x-for="ret in combinedReturns" :key="ret.id || ret.client_uuid">
                <button
                    type="button"
                    @click="$store.ui.openReturnReceipt(ret)"
                    class="jawas-tap w-full text-right rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-r-4 p-4 shadow-2xs space-y-2.5 jawas-ledger-return hover:border-amber-500/70 transition"
                    :class="ret.pending_sync
                        ? 'border-warning'
                        : (ret.sync_failed ? 'border-danger' : 'border-light-outline-variant dark:border-dark-outline')"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span dir="ltr" class="text-xs font-extrabold tabular-nums text-light-warning-text dark:text-dark-warning-text" x-text="ret.return_number"></span>
                                <span
                                    x-show="ret.invoice_number"
                                    dir="ltr"
                                    class="px-1.5 py-0.5 rounded bg-light-surface-container-high dark:bg-dark-surface-container-high text-[10px] font-bold tabular-nums text-light-on-surface-variant dark:text-dark-on-surface-variant"
                                    x-text="'فاتورة: ' + ret.invoice_number"
                                ></span>
                            </div>
                            <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface truncate" x-text="ret.customer_name || 'عميل'"></h2>
                            <p class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="formatDateLabel(ret.returned_at || ret.created_at)"></p>
                        </div>

                        <span
                            class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0"
                            :class="ret.pending_sync
                                ? 'bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text'
                                : (ret.sync_failed
                                    ? 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text'
                                    : 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text')"
                            x-text="ret.pending_sync ? 'بانتظار المزامنة' : (ret.sync_failed ? 'تتطلب مراجعة' : '✓ متزامن')"
                        ></span>
                    </div>

                    <div
                        x-show="ret.sync_error"
                        class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3 py-2 text-xs font-bold text-light-danger-text dark:text-dark-danger-text"
                        x-text="ret.sync_error"
                    ></div>

                    <div
                        x-show="$store.ui.formatReturnItemsSummary(ret)"
                        class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant leading-relaxed"
                        x-text="$store.ui.formatReturnItemsSummary(ret)"
                    ></div>

                    <div
                        x-show="ret.notes"
                        class="text-[11px] italic text-light-on-surface-variant/85 dark:text-dark-on-surface-variant/85"
                        x-text="'ملاحظة: ' + ret.notes"
                    ></div>

                    <div class="flex items-center justify-between pt-2 border-t border-light-outline-variant dark:border-dark-outline tabular-nums">
                        <span
                            class="px-2 py-0.5 rounded-md text-[11px] font-extrabold"
                            :class="ret.settlement_type === 'cash'
                                ? 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text'
                                : 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text'"
                            x-text="$store.ui.formatReturnSettlementLabel(ret.settlement_type)"
                        ></span>

                        <div class="text-left space-y-0.5">
                            <span class="block text-base font-extrabold text-light-warning-text dark:text-dark-warning-text">
                                <span x-text="formatMoney(ret.total_amount || 0)">0</span>
                                <span x-text="$store.ui.currencySymbol(ret.currency_code || 'SAR')"></span>
                            </span>
                            <span class="block text-[10px] font-bold text-primary dark:text-dark-success-text">معاينة / طباعة السند</span>
                        </div>
                    </div>
                </button>
            </template>
        </section>
    </main>
</div>
@endsection
