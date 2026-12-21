@extends('distributor.layouts.app')

@section('title', $store['name'] . ' — كشف الحساب')

@section('content')
<div
    x-data="statementScreen(@js([
        'store' => $store,
    ]))"
    class="flex-1 flex flex-col min-h-screen"
>
    {{-- Top Bar --}}
    <header class="jawas-safe-header sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 py-3.5 shadow-md">
        <div class="flex items-center justify-between gap-3">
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

                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <h1 class="text-base font-extrabold leading-tight truncate" x-text="customerName">{{ $store['name'] }}</h1>
                        <span
                            x-cloak
                            x-show="isOfflineOnlyCustomer"
                            class="px-2 py-0.5 rounded-md bg-warning text-on-warning text-[10px] font-extrabold shrink-0"
                        >
                            بانتظار المزامنة
                        </span>
                    </div>
                    <p class="text-[11px] text-emerald-100/95 flex items-center gap-1 truncate mt-0.5">
                        <svg class="w-3.5 h-3.5 shrink-0 text-emerald-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z" />
                            <circle cx="12" cy="11" r="2.2" />
                        </svg>
                        <span class="truncate">
                            <span x-show="customerRegionLabel !== ''" x-text="customerRegionLabel">{{ $store['region'] ?? '' }}</span>
                            <span x-cloak x-show="customerAddress !== ''">
                                <span x-show="customerRegionLabel !== ''"> • </span>
                                <span x-text="customerAddress">{{ $store['address'] ?? '' }}</span>
                            </span>
                        </span>
                    </p>
                    <p
                        x-cloak
                        x-show="customerPhoneLocal !== ''"
                        dir="ltr"
                        class="text-xs text-emerald-100/95 text-right font-bold tabular-nums mt-0.5"
                        x-text="customerPhoneLocal"
                    >{{ $store['phone_local'] ?? $store['phone'] ?? '' }}</p>
                </div>
            </div>

            {{-- Action Icons: Edit Customer + WhatsApp Share + Refresh --}}
            <div class="flex items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    @click="openEditModal()"
                    class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition"
                    title="تعديل بيانات البقالة"
                    aria-label="تعديل بيانات البقالة"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="shareWhatsApp()"
                    class="w-10 h-10 rounded-xl bg-[#25D366]/20 hover:bg-[#25D366]/30 border border-[#25D366]/40 text-white flex items-center justify-center transition"
                    title="إرسال كشف الحساب عبر واتساب"
                    aria-label="واتساب"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M20.52 3.48A11.82 11.82 0 0012.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.6 5.95L0 24l6.33-1.66a11.87 11.87 0 005.73 1.46h.01c6.55 0 11.89-5.34 11.89-11.9 0-3.18-1.24-6.17-3.44-8.42zM12.07 21.8h-.01a9.87 9.87 0 01-5.03-1.38l-.36-.21-3.75.98 1-3.66-.24-.38a9.85 9.85 0 01-1.52-5.25c0-5.45 4.44-9.89 9.91-9.89 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 012.9 7c0 5.46-4.44 9.89-9.9 9.89zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35z" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="$store.ui.refreshData(true).then(() => loadStatement())"
                    :disabled="loadingStatement || $store.ui.syncing"
                    class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition disabled:opacity-60"
                    title="تحديث الكشف"
                    aria-label="تحديث الكشف"
                >
                    <svg :class="(loadingStatement || $store.ui.syncing) ? 'animate-spin' : ''" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Prominent Shareable & Downloadable Statement Document Trigger --}}
        <button
            type="button"
            @click="openStatementShareDocument()"
            class="jawas-tap mt-2.5 w-full h-9 px-3 rounded-xl bg-white/15 hover:bg-white/25 border border-white/20 text-white text-xs font-extrabold flex items-center justify-between gap-2 transition"
        >
            <span class="flex items-center gap-1.5 min-w-0">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span class="truncate">سند كشف الحساب</span>
            </span>
            <span class="text-[10px] font-bold text-emerald-100/95 shrink-0">مشاركة / حفظ / طباعة</span>
        </button>
    </header>

    <main class="flex-1 px-4 pt-4 pb-28 space-y-3.5">
        {{-- Currency Account Switcher Tabs (دفتر السعودي / دفتر اليمني / دفتر الدولار إن وجد) --}}
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
            <template x-for="tab in visibleAccountTabs" :key="'acct-' + tab.currency_code">
                <button
                    type="button"
                    @click="selectAccountTab(tab)"
                    class="jawas-tap px-3.5 py-2 rounded-xl border text-xs font-extrabold whitespace-nowrap transition shrink-0 flex items-center gap-1.5 tabular-nums"
                    :class="currentAccountCurrencyCode === tab.currency_code
                        ? 'bg-primary text-on-primary border-primary shadow-xs'
                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                >
                    <span x-text="tab.label"></span>
                    <span
                        class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold"
                        :class="currentAccountCurrencyCode === tab.currency_code ? 'bg-white/20 text-white' : $store.ui.balance.badgeClass(tab.balance)"
                        x-text="Math.abs(Number(tab.balance) || 0) <= 0.009 ? 'خالص' : $store.ui.balance.absFormatted(tab.balance) + ' ' + tab.symbol"
                    ></span>
                    <span
                        x-cloak
                        x-show="(Number(tab.entries_count) || 0) > 0"
                        class="text-[10px] font-extrabold opacity-85"
                        x-text="'• ' + tab.entries_count"
                    ></span>
                </button>
            </template>
        </div>

        {{-- Live Balance & Period Totals Summary Card --}}
        <section class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline shadow-sm overflow-hidden tabular-nums">
            <div class="p-4 text-center border-b border-light-outline-variant dark:border-dark-outline">
                <div class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    الرصيد الحالي (<span x-text="currentAccountCurrencyCode"></span>)
                </div>
                <div
                    class="text-xl font-extrabold mt-1"
                    :class="$store.ui.balance.textClass(balance)"
                    x-text="$store.ui.balance.text(balance, currentAccountCurrencyCode)"
                >
                    خالص 0 ر.س
                </div>
            </div>

            <div class="grid grid-cols-2 divide-x divide-x-reverse divide-light-outline-variant dark:divide-dark-outline bg-light-surface-container-high/50 dark:bg-dark-surface-container-high/40">
                <div class="p-3 text-center">
                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        إجمالي عليه
                    </div>
                    <div class="text-sm font-extrabold text-light-danger-text dark:text-dark-danger-text mt-0.5">
                        <span x-text="formatMoney(totalDebit)">0</span> <span x-text="currentCurrencySymbol"></span>
                    </div>
                </div>

                <div class="p-3 text-center">
                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        إجمالي له
                    </div>
                    <div class="text-sm font-extrabold text-light-success-text dark:text-dark-success-text mt-0.5">
                        <span x-text="formatMoney(totalCredit)">0</span> <span x-text="currentCurrencySymbol"></span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Subtle Slow-Network Fallback Note --}}
        <div
            x-cloak
            x-show="statementSlowNote !== '' || ($store.ui.isOnline && $store.ui.networkQuality === 'slow')"
            class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300/80 dark:border-amber-700/70 px-3 py-2 text-[11px] font-bold text-amber-900 dark:text-amber-200 flex items-center justify-between gap-2"
        >
            <span x-text="statementSlowNote || 'اتصال ضعيف — تم عرض آخر نسخة محفوظة'"></span>
            <button
                type="button"
                @click="$store.ui.retryNetworkNow().then(() => loadStatement({ bypassSlowCooldown: true }))"
                :disabled="loadingStatement || $store.ui.syncing"
                class="px-2 py-0.5 rounded-lg bg-amber-200 dark:bg-amber-800/70 text-amber-950 dark:text-amber-100 font-extrabold shrink-0 disabled:opacity-60"
            >جرّب التحديث</button>
        </div>

        {{-- Filter Pills: الكل / فواتير المبيعات / سندات قبض / المرتجعات + إرجاع من فاتورة --}}
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar flex-1 min-w-0">
                <button
                    type="button"
                    @click="setFilter('')"
                    :class="filterType === ''
                        ? 'bg-primary text-on-primary border-primary shadow-2xs'
                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                    class="px-3 py-1.5 rounded-full border text-xs font-extrabold whitespace-nowrap transition shrink-0"
                >
                    الكل
                </button>
                <button
                    type="button"
                    @click="setFilter('invoice')"
                    :class="filterType === 'invoice'
                        ? 'bg-danger text-white border-danger shadow-2xs'
                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                    class="px-3 py-1.5 rounded-full border text-xs font-extrabold whitespace-nowrap transition shrink-0"
                >
                    فواتير المبيعات (عليه)
                </button>
                <button
                    type="button"
                    @click="setFilter('payment')"
                    :class="filterType === 'payment'
                        ? 'bg-success text-on-success border-success shadow-2xs'
                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                    class="px-3 py-1.5 rounded-full border text-xs font-extrabold whitespace-nowrap transition shrink-0"
                >
                    سندات قبض (له)
                </button>
                <button
                    type="button"
                    @click="setFilter('return')"
                    :class="filterType === 'return'
                        ? 'bg-warning text-on-warning border-warning shadow-2xs'
                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                    class="px-3 py-1.5 rounded-full border text-xs font-extrabold whitespace-nowrap transition shrink-0"
                >
                    المرتجعات
                </button>
            </div>

            <button
                type="button"
                @click="openReturnableInvoicesSheet()"
                class="jawas-tap px-2.5 py-1.5 rounded-full bg-light-warning-bg dark:bg-dark-warning-bg border border-warning/60 text-light-warning-text dark:text-dark-warning-text text-[11px] font-extrabold whitespace-nowrap shrink-0 flex items-center gap-1"
            >
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                </svg>
                <span>إرجاع</span>
            </button>
        </div>

        {{-- Immutable Chronological Ledger List --}}
        <section class="jawas-ledger-list">
            {{-- Pending Offline Entries for This Customer --}}
            <template x-for="pendingEntry in pendingCustomerEntries" :key="pendingEntry.id">
                <div class="contents">
                    <template x-if="pendingEntry.entry_type !== 'return'">
                        <button
                            type="button"
                            @click="openEntryReceipt(pendingEntry)"
                            class="jawas-ledger-card jawas-tap w-full text-right rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-warning border-r-4 p-3.5 shadow-2xs flex items-center justify-between gap-3 hover:opacity-95 transition"
                            :class="(pendingEntry.entry_type === 'invoice' || Number(pendingEntry.debit) > 0) ? 'jawas-ledger-invoice' : 'jawas-ledger-payment'"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="pendingEntry.type_label"></span>
                                    <span dir="ltr" class="text-xs font-bold text-primary dark:text-dark-success-text tabular-nums" x-text="pendingEntry.reference_number"></span>
                                    <span class="px-2 py-0.5 rounded-md bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[10px] font-extrabold">
                                        بانتظار المزامنة
                                    </span>
                                </div>
                                <div class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="formatDateLabel(pendingEntry.created_at)"></div>
                                <div x-show="pendingEntry.note" class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant truncate" x-text="pendingEntry.note"></div>
                            </div>

                            <div class="text-left shrink-0 tabular-nums space-y-0.5">
                                <div
                                    x-show="Number(pendingEntry.debit) > 0"
                                    class="text-sm font-extrabold text-light-danger-text dark:text-dark-danger-text"
                                >
                                    عليه <span x-text="formatMoney(pendingEntry.debit)"></span> <span x-text="$store.ui.currencySymbol(pendingEntry.account_currency_code || pendingEntry.currency_code || currentAccountCurrencyCode)"></span>
                                </div>
                                <div
                                    x-show="Number(pendingEntry.credit) > 0"
                                    class="text-sm font-extrabold text-light-success-text dark:text-dark-success-text"
                                >
                                    له <span x-text="formatMoney(pendingEntry.credit)"></span> <span x-text="$store.ui.currencySymbol(pendingEntry.account_currency_code || pendingEntry.currency_code || currentAccountCurrencyCode)"></span>
                                </div>
                                <div class="text-[10px] font-bold text-primary dark:text-dark-success-text underline">
                                    طباعة الإيصال
                                </div>
                            </div>
                        </button>
                    </template>

                    <template x-if="pendingEntry.entry_type === 'return'">
                        <button
                            type="button"
                            @click="openReturnEntryReceipt(pendingEntry)"
                            class="jawas-ledger-card jawas-ledger-return jawas-tap w-full text-right rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-warning border-r-4 p-3.5 shadow-2xs flex items-start justify-between gap-3 hover:opacity-95 transition"
                        >
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-md bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[11px] font-extrabold">مرتجع مبيعات</span>
                                    <span dir="ltr" class="text-xs font-bold text-light-warning-text dark:text-dark-warning-text tabular-nums" x-text="pendingEntry.reference_number"></span>
                                    <span class="px-2 py-0.5 rounded-md bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[10px] font-extrabold">
                                        بانتظار المزامنة
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span
                                        x-show="pendingEntry.sales_return && pendingEntry.sales_return.invoice_number"
                                        dir="ltr"
                                        class="px-1.5 py-0.5 rounded bg-light-surface-container-high dark:bg-dark-surface-container-high text-[10px] font-bold tabular-nums text-light-on-surface-variant dark:text-dark-on-surface-variant"
                                        x-text="'فاتورة: ' + (pendingEntry.sales_return ? pendingEntry.sales_return.invoice_number : '')"
                                    ></span>
                                    <span
                                        class="px-1.5 py-0.5 rounded text-[10px] font-extrabold"
                                        :class="pendingEntry.sales_return && pendingEntry.sales_return.settlement_type === 'cash'
                                            ? 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text'
                                            : 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text'"
                                        x-text="$store.ui.formatReturnSettlementLabel(pendingEntry.sales_return ? pendingEntry.sales_return.settlement_type : 'credit')"
                                    ></span>
                                </div>
                                <div class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="formatDateLabel(pendingEntry.created_at)"></div>
                                <div x-show="pendingEntry.sales_return && $store.ui.formatReturnItemsSummary(pendingEntry.sales_return)" class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="$store.ui.formatReturnItemsSummary(pendingEntry.sales_return)"></div>
                                <div x-show="pendingEntry.note" class="text-[11px] text-light-on-surface-variant/85 dark:text-dark-on-surface-variant/85 truncate" x-text="pendingEntry.note"></div>
                            </div>

                            <div class="text-left shrink-0 tabular-nums space-y-0.5">
                                <div class="text-sm font-extrabold text-light-warning-text dark:text-dark-warning-text">
                                    <span x-text="Number(pendingEntry.credit) > 0 ? ('له ' + formatMoney(pendingEntry.credit)) : ('رد كاش ' + formatMoney(pendingEntry.amount_original || (pendingEntry.sales_return ? pendingEntry.sales_return.total_amount : 0)))"></span>
                                    <span x-text="$store.ui.currencySymbol(pendingEntry.account_currency_code || pendingEntry.currency_code || currentAccountCurrencyCode)"></span>
                                </div>
                                <div class="text-[10px] font-bold text-primary dark:text-dark-success-text underline">
                                    معاينة / طباعة
                                </div>
                            </div>
                        </button>
                    </template>
                </div>
            </template>

            {{-- Loading Skeleton --}}
            <div
                x-cloak
                x-show="loadingStatement && serverEntries.length === 0"
                class="space-y-2"
                aria-hidden="true"
            >
                @for ($s = 0; $s < 4; $s++)
                    <div class="rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 flex items-center justify-between gap-3">
                        <div class="space-y-2 flex-1 min-w-0">
                            <div class="h-3.5 w-28 jawas-skeleton"></div>
                            <div class="h-2.5 w-40 jawas-skeleton"></div>
                        </div>
                        <div class="h-6 w-20 rounded-lg jawas-skeleton shrink-0"></div>
                    </div>
                @endfor
            </div>

            {{-- Empty State --}}
            <div
                x-cloak
                x-show="!loadingStatement && serverEntries.length === 0 && pendingCustomerEntries.length === 0"
                class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center space-y-3 shadow-2xs"
            >
                <div class="w-12 h-12 mx-auto rounded-2xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5l-3-2-3 2-3-2-3 2V5a2 2 0 012-2h10a2 2 0 012 2v16z" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <div class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                        لا توجد حركات مالية مسجلة حتى الآن
                    </div>
                    <p class="text-xs font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        ابدأ بإصدار أول فاتورة مبيعات أو تسجيل سند قبض لهذا العميل
                    </p>
                </div>
                <div class="flex items-center justify-center gap-2 pt-1">
                    <button
                        type="button"
                        @click="openNewSaleForCustomer()"
                        class="jawas-tap px-3.5 py-2 rounded-xl bg-light-danger-text text-white text-xs font-extrabold shadow-2xs"
                    >
                        + فاتورة مبيعات
                    </button>
                    <button
                        type="button"
                        @click="openPaymentForCustomer()"
                        class="jawas-tap px-3.5 py-2 rounded-xl bg-primary text-on-primary text-xs font-extrabold shadow-2xs"
                    >
                        + تسجيل دفعة
                    </button>
                </div>
            </div>

            {{-- Live Chronological Server Ledger Entries --}}
            <template x-for="entry in serverEntries" :key="entry.id">
                <div class="contents">
                    {{-- Printable Invoice / Payment Entry --}}
                    <template x-if="isEntryPrintable(entry)">
                        <button
                            type="button"
                            @click="openEntryReceipt(entry)"
                            :disabled="loadingEntryId === entry.id"
                            class="jawas-ledger-card jawas-tap w-full text-right rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline border-r-4 p-3.5 shadow-2xs flex items-center justify-between gap-3 hover:border-primary/50 transition disabled:opacity-60"
                            :class="(entry.entry_type === 'invoice' || Number(entry.debit) > 0) ? 'jawas-ledger-invoice' : 'jawas-ledger-payment'"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="entry.type_label"></span>
                                    <span
                                        x-show="entry.reference_number"
                                        dir="ltr"
                                        class="px-2 py-0.5 rounded-md bg-light-surface-container-high dark:bg-dark-surface-container-high text-[11px] font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface"
                                        x-text="entry.reference_number"
                                    ></span>
                                    <span
                                        x-show="isInvoiceEntryFullyReturned(entry)"
                                        class="px-2 py-0.5 rounded-md bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[10px] font-extrabold border border-warning/50"
                                    >مُرتجع بالكامل</span>
                                </div>

                                <div class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                    <span x-text="formatDateLabel(entry.device_created_at || entry.created_at)"></span>
                                    <span x-show="entry.currency_code && entry.currency_code !== 'YER'" class="tabular-nums">
                                        • (<span x-text="formatMoney(entry.amount_original)"></span> <span x-text="entry.currency_code"></span>)
                                    </span>
                                </div>

                                <div
                                    x-show="entry.note || (entry.payment && entry.payment.receipt_summary) || entry.receipt_summary"
                                    class="text-[11px] text-light-on-surface-variant/85 dark:text-dark-on-surface-variant/85 truncate"
                                    x-text="(entry.payment && entry.payment.receipt_summary) || entry.receipt_summary || entry.note"
                                ></div>
                            </div>

                            <div class="text-left shrink-0 tabular-nums space-y-0.5">
                                <div
                                    class="text-sm font-extrabold"
                                    :class="Number(entry.debit) > 0
                                        ? 'text-light-danger-text dark:text-dark-danger-text'
                                        : 'text-light-success-text dark:text-dark-success-text'"
                                >
                                    <span x-text="Number(entry.debit) > 0 ? ('عليه ' + formatMoney(entry.debit)) : ('له ' + formatMoney(entry.credit))"></span>
                                    <span x-text="currentCurrencySymbol"></span>
                                </div>
                                <div
                                    class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
                                    x-text="'الرصيد: ' + $store.ui.balance.text(entry.running_balance, currentAccountCurrencyCode)"
                                ></div>
                                <div class="text-[10px] font-bold text-primary dark:text-dark-success-text">
                                    <span x-show="loadingEntryId !== entry.id">معاينة / طباعة</span>
                                    <span x-show="loadingEntryId === entry.id">جاري الفتح...</span>
                                </div>
                            </div>
                        </button>
                    </template>

                    {{-- Informational Opening Balance / Return / Adjustment Entry --}}
                    <template x-if="!isEntryPrintable(entry)">
                        <div
                            role="button"
                            tabindex="0"
                            @click="if (entry.entry_type === 'return') { openReturnEntryReceipt(entry); }"
                            class="jawas-ledger-card w-full text-right rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline border-r-4 p-3.5 shadow-2xs flex items-start justify-between gap-3"
                            :class="entry.entry_type === 'return'
                                ? 'jawas-ledger-return jawas-tap hover:border-amber-500/70 transition cursor-pointer'
                                : (entry.entry_type === 'opening_balance' ? 'jawas-ledger-opening' : (Number(entry.debit) > 0 ? 'jawas-ledger-invoice' : 'jawas-ledger-payment'))"
                        >
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span
                                        x-show="entry.entry_type !== 'return'"
                                        class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface"
                                        x-text="entry.type_label"
                                    ></span>
                                    <span
                                        x-show="entry.entry_type === 'return'"
                                        class="px-2 py-0.5 rounded-md bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[11px] font-extrabold"
                                        x-text="entry.type_label"
                                    ></span>
                                    <span
                                        x-show="entry.entry_type === 'return' && entry.reference_number"
                                        dir="ltr"
                                        class="px-2 py-0.5 rounded-md bg-light-surface-container-high dark:bg-dark-surface-container-high text-[10px] font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface"
                                        x-text="entry.reference_number"
                                    ></span>
                                </div>

                                <div x-show="entry.entry_type === 'return'" class="flex items-center gap-1.5 flex-wrap">
                                    <span
                                        x-show="entry.sales_return && entry.sales_return.invoice_number"
                                        dir="ltr"
                                        class="px-1.5 py-0.5 rounded bg-light-surface-container-high dark:bg-dark-surface-container-high text-[10px] font-bold tabular-nums text-light-on-surface-variant dark:text-dark-on-surface-variant"
                                        x-text="'فاتورة: ' + (entry.sales_return ? entry.sales_return.invoice_number : '')"
                                    ></span>
                                    <span
                                        class="px-1.5 py-0.5 rounded text-[10px] font-extrabold"
                                        :class="entry.sales_return && entry.sales_return.settlement_type === 'cash'
                                            ? 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text'
                                            : 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text'"
                                        x-text="$store.ui.formatReturnSettlementLabel(entry.sales_return ? entry.sales_return.settlement_type : 'credit')"
                                    ></span>
                                </div>

                                <div class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                    <span x-text="formatDateLabel(entry.device_created_at || entry.created_at)"></span>
                                </div>

                                <div
                                    x-show="entry.entry_type === 'return' && entry.sales_return && $store.ui.formatReturnItemsSummary(entry.sales_return)"
                                    class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant leading-snug"
                                    x-text="$store.ui.formatReturnItemsSummary(entry.sales_return)"
                                ></div>

                                <div
                                    x-show="entry.note"
                                    class="text-[11px] text-light-on-surface-variant/85 dark:text-dark-on-surface-variant/85 truncate"
                                    x-text="entry.note"
                                ></div>
                            </div>

                            <div class="text-left shrink-0 tabular-nums space-y-0.5">
                                <div
                                    x-show="entry.entry_type !== 'return'"
                                    class="text-sm font-extrabold"
                                    :class="Number(entry.debit) > 0
                                        ? 'text-light-danger-text dark:text-dark-danger-text'
                                        : 'text-light-success-text dark:text-dark-success-text'"
                                >
                                    <span x-text="Number(entry.debit) > 0 ? ('عليه ' + formatMoney(entry.debit)) : ('له ' + formatMoney(entry.credit))"></span>
                                    <span x-text="currentCurrencySymbol"></span>
                                </div>
                                <div
                                    x-show="entry.entry_type === 'return'"
                                    class="text-sm font-extrabold text-light-warning-text dark:text-dark-warning-text"
                                >
                                    <span x-text="Number(entry.credit) > 0 ? ('له ' + formatMoney(entry.credit)) : ('رد كاش ' + formatMoney((entry.sales_return && entry.sales_return.total_amount) || entry.amount_original || 0))"></span>
                                    <span x-text="$store.ui.currencySymbol((entry.sales_return && entry.sales_return.currency_code) || entry.currency_code || currentAccountCurrencyCode)"></span>
                                </div>
                                <div
                                    x-show="entry.running_balance !== null && entry.running_balance !== undefined"
                                    class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
                                    x-text="'الرصيد: ' + $store.ui.balance.text(entry.running_balance, currentAccountCurrencyCode)"
                                ></div>
                                <div
                                    x-show="entry.entry_type === 'return'"
                                    class="text-[10px] font-bold text-primary dark:text-dark-success-text"
                                >
                                    معاينة / طباعة
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </section>
    </main>

    {{-- Fixed Bottom Bar (2 Equal Action Buttons: New Sale | Collect Payment) --}}
    <footer class="jawas-safe-footer fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-light-surface-container dark:bg-dark-surface-container border-t border-light-outline-variant dark:border-dark-outline p-3 shadow-2xl">
        <div class="grid grid-cols-2 gap-2.5">
            <button
                type="button"
                @click="openNewSaleForCustomer()"
                class="jawas-tap h-12 rounded-xl bg-light-danger-text text-white text-sm font-extrabold flex items-center justify-center gap-1.5 shadow-sm hover:opacity-95 transition"
            >
                <span>عليه (فاتورة مبيعات)</span>
            </button>

            <button
                type="button"
                @click="openPaymentForCustomer()"
                class="jawas-tap h-12 rounded-xl bg-primary text-on-primary text-sm font-extrabold flex items-center justify-center gap-1.5 shadow-sm hover:opacity-95 transition"
            >
                <span>له (تسجيل دفعة)</span>
            </button>
        </div>
    </footer>

    {{-- Returnable Invoices Selector Bottom Sheet (Includes Older Closed-Cycle Invoices) --}}
    <div
        x-cloak
        x-show="returnableInvoicesOpen"
        class="fixed inset-0 z-50 flex items-end justify-center"
        aria-modal="true"
        role="dialog"
    >
        <div
            x-show="returnableInvoicesOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="returnableInvoicesOpen = false"
            class="fixed inset-0 bg-black/50 jawas-sheet-backdrop"
        ></div>

        <div
            x-show="returnableInvoicesOpen"
            x-transition:enter="transition ease-out duration-250 transform"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            class="jawas-sheet-panel relative z-10 w-full max-w-[430px] max-h-[85vh] flex flex-col bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container rounded-t-2xl shadow-2xl border-t border-light-outline-variant dark:border-dark-outline px-4 pt-2 pb-5"
        >
            <div class="jawas-drag-handle"></div>

            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-light-outline-variant dark:border-dark-outline shrink-0">
                <div>
                    <h3 class="text-base font-extrabold text-light-on-surface dark:text-dark-on-surface">اختر فاتورة لتسجيل المرتجع</h3>
                    <p class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">يشمل فواتير الدورة الحالية والدورات السابقة المتاحة للإرجاع</p>
                </div>
                <button
                    type="button"
                    @click="returnableInvoicesOpen = false"
                    class="w-8 h-8 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center shrink-0"
                    aria-label="إغلاق"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Sticky Search & Filter Header --}}
            <div class="py-2.5 space-y-2 border-b border-light-outline-variant dark:border-dark-outline shrink-0">
                {{-- Unified Search Input --}}
                <div class="relative">
                    <svg class="w-4 h-4 text-light-on-surface-variant dark:text-dark-on-surface-variant absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5" />
                    </svg>
                    <input
                        type="search"
                        inputmode="search"
                        enterkeyhint="search"
                        x-model="returnableSearchQuery"
                        @input="onReturnableSearchInput()"
                        placeholder="ابحث برقم الفاتورة أو اسم المنتج..."
                        class="w-full h-10 pr-9 pl-8 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-xs font-bold text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/75 focus:outline-none focus:border-emerald-600"
                    >
                    <button
                        type="button"
                        x-show="returnableSearchQuery !== ''"
                        @click="clearReturnableSearch()"
                        class="absolute left-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant text-sm font-extrabold flex items-center justify-center"
                        aria-label="مسح البحث"
                    >×</button>
                </div>

                {{-- Single-Row Scrollable Compact Filter Pills --}}
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                    <button
                        type="button"
                        @click="toggleReturnableOnly()"
                        :class="returnableFilterOnlyReturnable
                            ? 'bg-emerald-700 text-white border-emerald-700'
                            : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                        class="jawas-tap px-3 py-1 rounded-full border text-[11px] font-extrabold whitespace-nowrap shrink-0 transition"
                    >المتاحة فقط</button>

                    <span class="w-px h-4 bg-light-outline-variant dark:bg-dark-outline shrink-0"></span>

                    <button
                        type="button"
                        @click="setReturnableDays('')"
                        :class="returnableFilterDays === ''
                            ? 'bg-primary text-on-primary border-primary'
                            : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                        class="jawas-tap px-2.5 py-1 rounded-full border text-[11px] font-bold whitespace-nowrap shrink-0 transition"
                    >الكل</button>
                    <button
                        type="button"
                        @click="setReturnableDays('7')"
                        :class="returnableFilterDays === '7'
                            ? 'bg-primary text-on-primary border-primary'
                            : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                        class="jawas-tap px-2.5 py-1 rounded-full border text-[11px] font-bold whitespace-nowrap shrink-0 transition"
                    >آخر 7 أيام</button>
                    <button
                        type="button"
                        @click="setReturnableDays('30')"
                        :class="returnableFilterDays === '30'
                            ? 'bg-primary text-on-primary border-primary'
                            : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                        class="jawas-tap px-2.5 py-1 rounded-full border text-[11px] font-bold whitespace-nowrap shrink-0 transition"
                    >آخر 30 يوماً</button>

                    <template x-if="returnableCurrencyOptions.length > 1 || returnableFilterCurrency !== ''">
                        <div class="contents">
                            <span class="w-px h-4 bg-light-outline-variant dark:bg-dark-outline shrink-0"></span>
                            <button
                                type="button"
                                @click="setReturnableCurrency('')"
                                :class="returnableFilterCurrency === ''
                                    ? 'bg-amber-600 text-white border-amber-600'
                                    : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                                class="jawas-tap px-2.5 py-1 rounded-full border text-[11px] font-bold whitespace-nowrap shrink-0 transition"
                            >الكل</button>
                            <template x-for="cCode in returnableCurrencyOptions" :key="'rcur-' + cCode">
                                <button
                                    type="button"
                                    @click="setReturnableCurrency(cCode)"
                                    :class="returnableFilterCurrency === cCode
                                        ? 'bg-amber-600 text-white border-amber-600'
                                        : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                                    class="jawas-tap px-2.5 py-1 rounded-full border text-[11px] font-extrabold whitespace-nowrap shrink-0 transition"
                                    x-text="$store.ui.currencySymbol(cCode)"
                                ></button>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- Result Counter + Reset Filters Link --}}
                <div class="flex items-center justify-between gap-2 text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">
                    <span class="flex items-center gap-1.5">
                        <span x-show="loadingReturnableInvoices" class="w-3 h-3 rounded-full border-2 border-emerald-600 border-t-transparent animate-spin inline-block"></span>
                        <span x-text="returnableResultSummaryText"></span>
                    </span>
                    <button
                        type="button"
                        x-show="hasActiveReturnableFilters"
                        @click="resetReturnableFilters()"
                        class="text-emerald-700 dark:text-emerald-300 font-extrabold hover:underline"
                    >مسح الفلاتر</button>
                </div>
            </div>

            {{-- Scrollable Invoices List --}}
            <div class="flex-1 overflow-y-auto py-3 space-y-2">
                <div x-show="loadingReturnableInvoices && filteredReturnableInvoices.length === 0" class="py-8 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant flex flex-col items-center gap-2">
                    <span class="w-5 h-5 rounded-full border-2 border-emerald-600 border-t-transparent animate-spin"></span>
                    <span>جاري جلب الفواتير...</span>
                </div>

                <div x-show="!loadingReturnableInvoices && filteredReturnableInvoices.length === 0" class="py-8 text-center space-y-2.5">
                    <div class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        لا توجد فواتير مطابقة للبحث أو الفلاتر الحالية.
                    </div>
                    <button
                        type="button"
                        x-show="hasActiveReturnableFilters"
                        @click="resetReturnableFilters()"
                        class="jawas-tap px-3.5 py-1.5 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface"
                    >مسح الفلاتر</button>
                </div>

                <template x-for="inv in filteredReturnableInvoices" :key="'retinv-' + inv.id">
                    <button
                        type="button"
                        @click="!$store.ui.isInvoiceFullyReturned(inv) && selectReturnableInvoiceForReturn(inv)"
                        :disabled="$store.ui.isInvoiceFullyReturned(inv)"
                        class="jawas-tap w-full text-right rounded-xl border border-light-outline-variant dark:border-dark-outline bg-light-surface dark:bg-dark-surface p-3.5 flex items-start justify-between gap-2.5 transition disabled:opacity-55 hover:border-amber-500/60"
                    >
                        <div class="min-w-0 space-y-1 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span dir="ltr" class="text-xs font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface" x-text="inv.invoice_number"></span>
                                <span
                                    x-show="$store.ui.isInvoiceFullyReturned(inv)"
                                    class="px-1.5 py-0.5 rounded bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[10px] font-extrabold"
                                >مُرتجع بالكامل</span>
                            </div>
                            <div class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="formatDateLabel(inv.device_created_at || inv.created_at)"></div>

                            {{-- Concise 1-Line Product Preview (Highlights Matched Search Items) --}}
                            <template x-if="formatInvoiceProductPreview(inv).tokens.length > 0">
                                <div class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant truncate leading-snug">
                                    <template x-for="(tok, tIdx) in formatInvoiceProductPreview(inv).tokens" :key="'tok-' + inv.id + '-' + tIdx">
                                        <span>
                                            <span x-show="tIdx > 0">، </span>
                                            <span
                                                :class="tok.matched ? 'bg-amber-100 dark:bg-amber-900/50 text-amber-900 dark:text-amber-200 px-1 rounded font-extrabold' : 'font-semibold'"
                                                x-text="tok.name"
                                            ></span>
                                        </span>
                                    </template>
                                    <span
                                        x-show="formatInvoiceProductPreview(inv).extraCount > 0"
                                        class="font-bold text-light-on-surface-variant/80 dark:text-dark-on-surface-variant/80 tabular-nums"
                                        x-text="' (+' + formatInvoiceProductPreview(inv).extraCount + ')'"
                                    ></span>
                                </div>
                            </template>
                        </div>

                        <div class="text-left shrink-0 tabular-nums space-y-0.5 pt-0.5">
                            <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface">
                                <span x-text="formatMoney(inv.grand_total_original != null ? inv.grand_total_original : (inv.grand_total_base || 0))"></span>
                                <span x-text="$store.ui.currencySymbol(inv.account_currency_code || inv.currency_code || currentAccountCurrencyCode)"></span>
                            </div>
                            <div x-show="!$store.ui.isInvoiceFullyReturned(inv)" class="text-[10px] font-extrabold text-amber-700 dark:text-amber-300">اختيار للإرجاع ←</div>
                        </div>
                    </button>
                </template>

                {{-- Load More Pagination Button --}}
                <button
                    type="button"
                    x-cloak
                    x-show="returnableMeta.has_more && $store.ui.isOnline"
                    @click="loadMoreReturnableInvoices()"
                    :disabled="loadingMoreReturnableInvoices"
                    class="jawas-tap w-full h-11 rounded-xl border border-light-outline dark:border-dark-outline bg-light-surface-container-high dark:bg-dark-surface-container-high text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface flex items-center justify-center gap-2 disabled:opacity-60 mt-2"
                >
                    <span x-show="loadingMoreReturnableInvoices" class="w-4 h-4 rounded-full border-2 border-emerald-600 border-t-transparent animate-spin"></span>
                    <span x-text="loadingMoreReturnableInvoices ? 'جاري تحميل المزيد...' : 'تحميل المزيد من الفواتير'">تحميل المزيد من الفواتير</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Edit Customer Profile Bottom-Sheet Modal --}}
    <div
        x-cloak
        x-show="editModalOpen"
        class="fixed inset-0 z-50 flex items-end justify-center"
        aria-modal="true"
        role="dialog"
    >
        <div
            x-show="editModalOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="editModalOpen = false"
            class="fixed inset-0 bg-black/50 jawas-sheet-backdrop"
        ></div>

        <div
            x-show="editModalOpen"
            x-transition:enter="transition ease-out duration-250 transform"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            class="jawas-sheet-panel relative z-10 w-full max-w-[430px] max-h-[90vh] overflow-y-auto bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container rounded-t-2xl shadow-2xl border-t border-light-outline-variant dark:border-dark-outline px-5 pt-2 pb-6"
        >
            <div class="jawas-drag-handle"></div>

            <div class="flex items-start justify-between gap-3 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-light-success-bg dark:bg-dark-success-bg text-primary dark:text-dark-success-text flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-light-on-surface dark:text-dark-on-surface">تعديل بيانات البقالة</h3>
                        <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                            يتم توثيق جميع التعديلات في سجل المراجعة تلقائياً
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="editModalOpen = false"
                    class="w-8 h-8 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center hover:opacity-80 transition"
                    aria-label="إغلاق"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div
                x-cloak
                x-show="editForm.errorMessage !== ''"
                class="mb-3 rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-2.5 text-xs font-bold text-light-danger-text dark:text-dark-danger-text"
                x-text="editForm.errorMessage"
            ></div>

            <form @submit.prevent="submitEditCustomer()" class="space-y-3.5">
                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        اسم البقالة / العميل
                    </label>
                    <input
                        type="text"
                        maxlength="120"
                        x-model="editForm.name"
                        :disabled="editForm.submitting"
                        placeholder="أدخل اسم البقالة"
                        class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/70 dark:placeholder:text-dark-on-surface-variant/70 focus:outline-none focus:border-primary disabled:opacity-60"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        رقم الهاتف / واتساب (9 أرقام — اختياري)
                    </label>
                    <div
                        dir="ltr"
                        class="flex items-center w-full h-11 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline overflow-hidden focus-within:border-primary"
                    >
                        <span class="h-full px-3 bg-light-surface-container-high dark:bg-dark-surface-container-high border-r border-light-outline-variant dark:border-dark-outline flex items-center justify-center text-xs font-extrabold tabular-nums text-light-on-surface-variant dark:text-dark-on-surface-variant select-none shrink-0">
                            +967
                        </span>
                        <input
                            type="tel"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="9"
                            dir="ltr"
                            x-model="editForm.phone_local"
                            @input="onEditPhoneInput($event)"
                            :disabled="editForm.submitting"
                            placeholder="77XXXXXXX"
                            class="flex-1 min-w-0 h-full px-3.5 bg-transparent text-sm text-left font-bold tabular-nums tracking-wide text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/60 dark:placeholder:text-dark-on-surface-variant/60 focus:outline-none disabled:opacity-60"
                        >
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        المنطقة / خط السير
                    </label>
                    <select
                        x-model="editForm.region_id"
                        :disabled="editForm.submitting"
                        class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-medium text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                    >
                        <option value="">اختر المنطقة</option>
                        <template x-for="reg in $store.ui.regions" :key="reg.id">
                            <option :value="String(reg.id)" x-text="reg.name"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        وصف المكان / المعلم القريب (اختياري)
                    </label>
                    <input
                        type="text"
                        maxlength="255"
                        x-model="editForm.address"
                        :disabled="editForm.submitting"
                        placeholder="مثال: شارع الستين، بجانب مسجد..."
                        class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/70 dark:placeholder:text-dark-on-surface-variant/70 focus:outline-none focus:border-primary disabled:opacity-60"
                    >
                </div>

                <div class="jawas-modal-actions">
                    <button
                        type="submit"
                        :disabled="editForm.submitting"
                        class="jawas-modal-btn-primary bg-primary text-on-primary text-sm shadow-sm hover:opacity-95 active:scale-[0.99] transition disabled:opacity-60"
                    >
                        <span x-show="!editForm.submitting">حفظ التعديلات</span>
                        <span x-cloak x-show="editForm.submitting">جاري الحفظ...</span>
                    </button>
                    <button
                        type="button"
                        @click="editModalOpen = false"
                        :disabled="editForm.submitting"
                        class="jawas-modal-btn-secondary bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high text-sm hover:opacity-90 transition disabled:opacity-60"
                    >
                        إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
