<section x-show="activeTab === 'dashboard'" class="space-y-5">
    {{-- First-time only non-blocking loading indicator (hidden immediately once IndexedDB has a cached snapshot) --}}
    <div
        x-cloak
        x-show="authenticated && !hasSnapshot && loadingBootstrap"
        class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-3 flex items-center gap-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9]"
    >
        <span class="w-4 h-4 rounded-full border-2 border-[#059669]/25 border-t-[#059669] animate-spin shrink-0"></span>
        <span>جاري تحميل بيانات لوحة التحكم للمرة الأولى وحفظها محلياً لفتح فوري في المرات القادمة...</span>
    </div>

    {{-- Slim Header Bar: Sync Breadcrumb + Global Multi-Currency Switcher --}}
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-[#64748B] dark:text-[#94A3B8]">
        <div class="flex flex-wrap items-center gap-2">
            <span class="font-bold text-[#1C2434] dark:text-[#F1F5F9]">ملخص الأداء الميداني</span>
            <span>•</span>
            <span class="tabular-nums">
                آخر مزامنة:
                <strong class="text-[#1C2434] dark:text-[#F1F5F9]" x-text="formattedSyncTime">لم يُحدّث بعد</strong>
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span
                x-show="outboxItems.length > 0"
                class="px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/30 text-[#D97706] dark:text-amber-300 text-[11px] font-bold tabular-nums"
            >
                عمليات معلقة أوفلاين: <span x-text="outboxItems.length">0</span>
            </span>

            {{-- Global Multi-Currency Segmented Switcher --}}
            <div
                class="inline-flex items-center gap-1 p-1 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_2px_rgba(0,0,0,0.03)]"
                role="group"
                aria-label="فلتر العملة للوحة المؤشرات"
            >
                <button
                    type="button"
                    @click="setDashboardCurrencyFilter('ALL')"
                    class="admin-tap px-2.5 py-1 rounded-lg text-[11px] font-extrabold transition"
                    :class="dashboardCurrencyFilter === 'ALL'
                        ? currencyActivePillClasses('ALL')
                        : 'text-[#64748B] dark:text-[#94A3B8] hover:text-[#1C2434] dark:hover:text-white hover:bg-[#F8FAFC] dark:hover:bg-[#1A222C]'"
                >
                    الكل
                </button>
                <template x-for="currCode in dashboardActiveCurrencies" :key="'global-curr-' + currCode">
                    <button
                        type="button"
                        @click="setDashboardCurrencyFilter(currCode)"
                        class="admin-tap px-2.5 py-1 rounded-lg text-[11px] font-extrabold transition"
                        :class="dashboardCurrencyFilter === currCode
                            ? currencyActivePillClasses(currCode)
                            : 'text-[#64748B] dark:text-[#94A3B8] hover:text-[#1C2434] dark:hover:text-white hover:bg-[#F8FAFC] dark:hover:bg-[#1A222C]'"
                        x-text="currencySymbol(currCode)"
                    ></button>
                </template>
            </div>
        </div>
    </div>

    {{-- Skeleton Loaders (4 cards while first snapshot loads) --}}
    <div x-show="loadingBootstrap && !hasSnapshot" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <template x-for="i in 4" :key="i">
            <div class="h-36 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] admin-skeleton"></div>
        </template>
    </div>

    {{-- Row 1: Compact 4-Column Equal-Height Executive KPI Grid --}}
    <div x-show="hasSnapshot || !loadingBootstrap" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">
        {{-- Card 1: Today Sales --}}
        <div class="h-full min-h-[146px] rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 sm:p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] hover:shadow-md transition-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l6-6 4 4 8-8" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 7h4v4" />
                    </svg>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] text-[11px] font-bold">
                    اليوم
                </span>
            </div>

            <div class="mt-3.5 flex-1 flex flex-col justify-end">
                <template x-if="dashboardKpiEntries(kpis.today_sales_by_currency).length === 1">
                    <div class="flex items-baseline gap-2 tabular-nums">
                        <span
                            class="text-xl sm:text-2xl font-extrabold text-[#1C2434] dark:text-white leading-none"
                            x-text="formatMoney(dashboardKpiEntries(kpis.today_sales_by_currency)[0].amount)"
                        ></span>
                        <span
                            class="px-2 py-0.5 rounded-md text-[11px] font-extrabold leading-tight shrink-0"
                            :class="currencyBadgeClasses(dashboardKpiEntries(kpis.today_sales_by_currency)[0].currency_code)"
                            x-text="dashboardKpiEntries(kpis.today_sales_by_currency)[0].symbol"
                        ></span>
                    </div>
                </template>
                <template x-if="dashboardKpiEntries(kpis.today_sales_by_currency).length > 1">
                    <div class="space-y-1.5 tabular-nums">
                        <template x-for="entry in dashboardKpiEntries(kpis.today_sales_by_currency)" :key="'ts-' + entry.currency_code">
                            <div class="flex items-center justify-between gap-2 rounded-lg bg-[#F8FAFC] dark:bg-[#1A222C]/80 px-2.5 py-1 border border-[#E2E8F0]/70 dark:border-[#2E3A47]">
                                <span class="text-sm sm:text-base font-extrabold text-[#1C2434] dark:text-white leading-tight truncate" x-text="formatMoney(entry.amount)"></span>
                                <span
                                    class="px-2 py-0.5 rounded-md text-[10.5px] font-extrabold shrink-0"
                                    :class="currencyBadgeClasses(entry.currency_code)"
                                    x-text="entry.symbol"
                                ></span>
                            </div>
                        </template>
                    </div>
                </template>
                <div class="flex items-baseline gap-1.5 tabular-nums" x-show="dashboardKpiEntries(kpis.today_sales_by_currency).length === 0">
                    <span class="text-xl sm:text-2xl font-extrabold text-[#1C2434] dark:text-white leading-none">0</span>
                </div>
                <div class="mt-2 text-xs font-semibold text-[#64748B] dark:text-[#94A3B8]">إجمالي مبيعات اليوم</div>
            </div>
        </div>

        {{-- Card 2: Today Collections --}}
        <div class="h-full min-h-[146px] rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 sm:p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] hover:shadow-md transition-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-[#3C50E0]/15 text-[#3C50E0] dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <rect x="2" y="6" width="20" height="12" rx="2" />
                        <circle cx="12" cy="12" r="2.5" />
                        <path stroke-linecap="round" d="M6 12h.01M18 12h.01" />
                    </svg>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 dark:bg-[#3C50E0]/15 text-[#3C50E0] dark:text-indigo-300 text-[11px] font-bold">
                    تحصيل
                </span>
            </div>

            <div class="mt-3.5 flex-1 flex flex-col justify-end">
                <template x-if="dashboardKpiEntries(kpis.today_collections_by_currency).length === 1">
                    <div class="flex items-baseline gap-2 tabular-nums">
                        <span
                            class="text-xl sm:text-2xl font-extrabold text-[#1C2434] dark:text-white leading-none"
                            x-text="formatMoney(dashboardKpiEntries(kpis.today_collections_by_currency)[0].amount)"
                        ></span>
                        <span
                            class="px-2 py-0.5 rounded-md text-[11px] font-extrabold leading-tight shrink-0"
                            :class="currencyBadgeClasses(dashboardKpiEntries(kpis.today_collections_by_currency)[0].currency_code)"
                            x-text="dashboardKpiEntries(kpis.today_collections_by_currency)[0].symbol"
                        ></span>
                    </div>
                </template>
                <template x-if="dashboardKpiEntries(kpis.today_collections_by_currency).length > 1">
                    <div class="space-y-1.5 tabular-nums">
                        <template x-for="entry in dashboardKpiEntries(kpis.today_collections_by_currency)" :key="'tc-' + entry.currency_code">
                            <div class="flex items-center justify-between gap-2 rounded-lg bg-[#F8FAFC] dark:bg-[#1A222C]/80 px-2.5 py-1 border border-[#E2E8F0]/70 dark:border-[#2E3A47]">
                                <span class="text-sm sm:text-base font-extrabold text-[#1C2434] dark:text-white leading-tight truncate" x-text="formatMoney(entry.amount)"></span>
                                <span
                                    class="px-2 py-0.5 rounded-md text-[10.5px] font-extrabold shrink-0"
                                    :class="currencyBadgeClasses(entry.currency_code)"
                                    x-text="entry.symbol"
                                ></span>
                            </div>
                        </template>
                    </div>
                </template>
                <div class="flex items-baseline gap-1.5 tabular-nums" x-show="dashboardKpiEntries(kpis.today_collections_by_currency).length === 0">
                    <span class="text-xl sm:text-2xl font-extrabold text-[#1C2434] dark:text-white leading-none">0</span>
                </div>
                <div class="mt-2 text-xs font-semibold text-[#64748B] dark:text-[#94A3B8]">تحصيلات اليوم النقدية</div>
            </div>
        </div>

        {{-- Card 3: Customer Debts (عليه) --}}
        <div class="h-full min-h-[146px] rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 sm:p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] hover:shadow-md transition-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l2 2 4-4m-9 8h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 text-[11px] font-bold">
                    عليه
                </span>
            </div>

            <div class="mt-3.5 flex-1 flex flex-col justify-end">
                <template x-if="dashboardKpiEntries(kpis.market_debt_by_currency).length === 1">
                    <div class="flex items-baseline gap-2 tabular-nums">
                        <span
                            class="text-xl sm:text-2xl font-extrabold text-[#E11D48] dark:text-rose-400 leading-none"
                            x-text="formatMoney(dashboardKpiEntries(kpis.market_debt_by_currency)[0].amount)"
                        ></span>
                        <span
                            class="px-2 py-0.5 rounded-md text-[11px] font-extrabold leading-tight shrink-0"
                            :class="currencyBadgeClasses(dashboardKpiEntries(kpis.market_debt_by_currency)[0].currency_code)"
                            x-text="dashboardKpiEntries(kpis.market_debt_by_currency)[0].symbol"
                        ></span>
                    </div>
                </template>
                <template x-if="dashboardKpiEntries(kpis.market_debt_by_currency).length > 1">
                    <div class="space-y-1.5 tabular-nums">
                        <template x-for="entry in dashboardKpiEntries(kpis.market_debt_by_currency)" :key="'md-' + entry.currency_code">
                            <div class="flex items-center justify-between gap-2 rounded-lg bg-[#F8FAFC] dark:bg-[#1A222C]/80 px-2.5 py-1 border border-[#E2E8F0]/70 dark:border-[#2E3A47]">
                                <span class="text-sm sm:text-base font-extrabold text-[#E11D48] dark:text-rose-400 leading-tight truncate" x-text="formatMoney(entry.amount)"></span>
                                <span
                                    class="px-2 py-0.5 rounded-md text-[10.5px] font-extrabold shrink-0"
                                    :class="currencyBadgeClasses(entry.currency_code)"
                                    x-text="entry.symbol"
                                ></span>
                            </div>
                        </template>
                    </div>
                </template>
                <div class="flex items-baseline gap-1.5 tabular-nums" x-show="dashboardKpiEntries(kpis.market_debt_by_currency).length === 0">
                    <span class="text-xl sm:text-2xl font-extrabold text-[#E11D48] dark:text-rose-400 leading-none">0</span>
                </div>
                <div class="mt-2 text-xs font-semibold text-[#64748B] dark:text-[#94A3B8]">إجمالي مديونيات البقالات</div>
            </div>
        </div>

        {{-- Card 4: Open Settlement Cycles + Consolidated Micro-Meta --}}
        <div class="h-full min-h-[146px] rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 sm:p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] hover:shadow-md transition-shadow flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[11px] font-bold">
                    مفتوحة الآن
                </span>
            </div>

            <div class="mt-3.5 flex-1 flex flex-col justify-end">
                <div class="flex items-baseline justify-between gap-2">
                    <span class="text-xl sm:text-2xl font-extrabold text-[#1C2434] dark:text-white leading-none tabular-nums" x-text="kpis.open_cycles_count || 0">0</span>
                    <span class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8]">دورات التصفية المفتوحة</span>
                </div>
                <div class="mt-2 pt-2 border-t border-[#E2E8F0]/80 dark:border-[#2E3A47] text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] tabular-nums truncate">
                    <span x-text="kpis.active_distributors_count || 0">0</span> موزع نشط •
                    <span x-text="kpis.active_regions_count || 0">0</span> مناطق •
                    <span x-text="kpis.total_customers_count || 0">0</span> بقالة
                </div>
            </div>
        </div>
    </div>

    {{-- Row 1.5: Active Operations Cash & Van Stock Strip (Per-Currency Exact Totals with Color Badges) --}}
    <div x-show="hasSnapshot || !loadingBootstrap" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-3.5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-extrabold text-[#1C2434] dark:text-white">الكاش المتوقع بالدورات المفتوحة</div>
                    <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8]">رصيد الصناديق الفعلي باليد لكل عملة</div>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-1.5 tabular-nums shrink-0">
                <template x-for="entry in dashboardKpiEntries(kpis.expected_cash_by_currency, true)" :key="'exp-' + entry.currency_code">
                    <span
                        class="px-2.5 py-1 rounded-lg text-xs font-extrabold"
                        :class="entry.amount < 0 ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 border border-rose-200/70 dark:border-rose-500/30' : currencyBadgeClasses(entry.currency_code)"
                        x-text="entry.text"
                    ></span>
                </template>
                <span x-show="dashboardKpiEntries(kpis.expected_cash_by_currency, true).length === 0" class="text-sm font-extrabold text-[#64748B] dark:text-[#94A3B8]">0</span>
            </div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-3.5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200 flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-extrabold text-[#1C2434] dark:text-white">قيمة مخزون السيارات الحالي</div>
                    <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8]">إجمالي البضاعة المتبقية بعملات تسعيرها</div>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-1.5 tabular-nums shrink-0">
                <template x-for="entry in dashboardKpiEntries(kpis.remaining_stock_value_by_currency)" :key="'stk-' + entry.currency_code">
                    <span
                        class="px-2.5 py-1 rounded-lg text-xs font-extrabold"
                        :class="currencyBadgeClasses(entry.currency_code)"
                        x-text="entry.text"
                    ></span>
                </template>
                <span x-show="dashboardKpiEntries(kpis.remaining_stock_value_by_currency).length === 0" class="text-sm font-extrabold text-[#64748B] dark:text-[#94A3B8]">0</span>
            </div>
        </div>
    </div>

    {{-- Row 1.75: Sales Returns & Net Sales Strip (Hybrid Multi-Currency Aware) --}}
    <div x-show="hasSnapshot || !loadingBootstrap" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-3.5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="text-xs font-extrabold text-[#1C2434] dark:text-white">مرتجعات المبيعات</span>
                        <span
                            class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10.5px] font-extrabold tabular-nums"
                            x-text="dashboardReturnsSummary.returns_count + ' عملية'"
                        ></span>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 mt-1 text-[10.5px] font-bold text-[#64748B] dark:text-[#94A3B8] tabular-nums">
                        <span x-show="dashboardKpiEntries(dashboardReturnsSummary.credit_returns_by_currency).length > 0">
                            خصم مديونية: <strong class="text-[#3C50E0] dark:text-indigo-300" x-text="dashboardKpiEntries(dashboardReturnsSummary.credit_returns_by_currency).map(function(e){ return e.text; }).join(' + ')"></strong>
                        </span>
                        <span x-show="dashboardKpiEntries(dashboardReturnsSummary.cash_returns_by_currency).length > 0">
                            رد كاش: <strong class="text-[#E11D48] dark:text-rose-400" x-text="dashboardKpiEntries(dashboardReturnsSummary.cash_returns_by_currency).map(function(e){ return e.text; }).join(' + ')"></strong>
                        </span>
                        <span x-show="dashboardKpiEntries(dashboardReturnsSummary.credit_returns_by_currency).length === 0 && dashboardKpiEntries(dashboardReturnsSummary.cash_returns_by_currency).length === 0">
                            لا توجد مرتجعات مسجلة بهذه العملة
                        </span>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-1.5 tabular-nums shrink-0">
                <template x-for="entry in dashboardKpiEntries(dashboardReturnsSummary.total_returns_by_currency)" :key="'ret-' + entry.currency_code">
                    <span
                        class="px-2.5 py-1 rounded-lg text-xs font-extrabold"
                        :class="currencyBadgeClasses(entry.currency_code)"
                        x-text="entry.text"
                    ></span>
                </template>
                <span x-show="dashboardKpiEntries(dashboardReturnsSummary.total_returns_by_currency).length === 0" class="text-sm font-extrabold text-[#64748B] dark:text-[#94A3B8]">0</span>
            </div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-3.5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-extrabold text-[#1C2434] dark:text-white">صافي المبيعات (بعد المرتجعات)</div>
                    <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8]">إجمالي المبيعات مطروحاً منه المرتجعات لكل عملة</div>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-1.5 tabular-nums shrink-0">
                <template x-for="entry in dashboardKpiEntries(dashboardReturnsSummary.net_sales_by_currency, true)" :key="'ns-' + entry.currency_code">
                    <span
                        class="px-2.5 py-1 rounded-lg text-xs font-extrabold"
                        :class="entry.amount < 0 ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 border border-rose-200/70 dark:border-rose-500/30' : currencyBadgeClasses(entry.currency_code)"
                        x-text="entry.text"
                    ></span>
                </template>
                <span x-show="dashboardKpiEntries(dashboardReturnsSummary.net_sales_by_currency, true).length === 0" class="text-sm font-extrabold text-[#64748B] dark:text-[#94A3B8]">0</span>
            </div>
        </div>
    </div>

    {{-- Row 2: 2 Offline-Ready TailAdmin Charts (Pure SVG + Per-Currency Mini Switchers) --}}
    <div x-show="hasSnapshot || !loadingBootstrap" class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        {{-- Right Chart (8 cols): 7-Day Sales vs. Collections Grouped Bar Chart --}}
        <div class="xl:col-span-8 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-col justify-between space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white">حركة المبيعات مقابل التحصيلات (آخر 7 أيام)</h3>
                    <p class="text-[11px] font-medium text-[#64748B] dark:text-[#94A3B8] mt-0.5">مقارنة فواتير المبيعات اليومية مع إجمالي النقد المحصل بعملة مستقلة</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 text-[11px] font-bold">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 text-[#1C2434] dark:text-slate-200">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#10B981] inline-block"></span>
                            المبيعات
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-[#1C2434] dark:text-slate-200">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#3C50E0] inline-block"></span>
                            التحصيلات
                        </span>
                    </div>

                    {{-- Mini Currency Switcher for 7-Day Bar Chart --}}
                    <div
                        class="inline-flex items-center gap-0.5 p-0.5 rounded-lg bg-[#F1F5F9] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47]"
                        role="group"
                        aria-label="عملة مخطط المبيعات والتحصيلات"
                    >
                        <template x-for="bCode in barChartCurrencies" :key="'bar-curr-' + bCode">
                            <button
                                type="button"
                                @click="setDashboardBarCurrency(bCode)"
                                class="admin-tap px-2 py-0.5 rounded-md text-[11px] font-extrabold transition"
                                :class="activeBarCurrency === bCode
                                    ? currencyActivePillClasses(bCode)
                                    : 'text-[#64748B] dark:text-[#94A3B8] hover:text-[#1C2434] dark:hover:text-white'"
                                x-text="currencySymbol(bCode)"
                            ></button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Interactive Hover/Tap Detail Strip --}}
            <div class="min-h-[34px] flex items-center justify-between rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] border border-[#E2E8F0]/80 dark:border-[#2E3A47] px-3 py-1.5 text-[11px]">
                <template x-if="hoveredDayItem !== null">
                    <div class="w-full flex flex-wrap items-center justify-between gap-2 tabular-nums">
                        <span class="font-extrabold text-[#1C2434] dark:text-white" x-text="hoveredDayItem.day_label"></span>
                        <div class="flex flex-wrap items-center gap-4">
                            <span class="text-[#059669] dark:text-[#10B981] font-bold">
                                المبيعات: <span x-text="formatMoney(daySalesForBarCurrency(hoveredDayItem)) + ' ' + currencySymbol(activeBarCurrency)"></span>
                            </span>
                            <span class="text-[#3C50E0] dark:text-indigo-400 font-bold">
                                التحصيلات: <span x-text="formatMoney(dayCollectionsForBarCurrency(hoveredDayItem)) + ' ' + currencySymbol(activeBarCurrency)"></span>
                            </span>
                        </div>
                    </div>
                </template>
                <template x-if="hoveredDayItem === null">
                    <div class="w-full flex items-center justify-between gap-2 text-[#64748B] dark:text-[#94A3B8]">
                        <span>مرر أو المس أي عمود يومي لعرض تفاصيل المبيعات والتحصيل</span>
                        <span
                            class="px-2 py-0.5 rounded-md text-[10.5px] font-extrabold shrink-0"
                            :class="currencyBadgeClasses(activeBarCurrency)"
                            x-text="'المحور: ' + currencySymbol(activeBarCurrency)"
                        ></span>
                    </div>
                </template>
            </div>

            {{-- Pure SVG Dual Bar Chart + Empty-State Overlay --}}
            <div class="relative w-full overflow-x-auto">
                <svg
                    viewBox="0 0 640 232"
                    class="w-full min-w-[460px] h-56 sm:h-64 select-none"
                    dir="ltr"
                    role="img"
                    aria-label="مخطط حركة المبيعات مقابل التحصيلات لآخر 7 أيام"
                >
                    {{-- Horizontal Gridlines & Y-Axis Ticks (0%, 25%, 50%, 75%, 100%) --}}
                    @foreach ([0, 0.25, 0.5, 0.75, 1] as $tick)
                        @php($yPos = 196 - ($tick * 174))
                        <g>
                            <line
                                x1="74"
                                x2="626"
                                y1="{{ $yPos }}"
                                y2="{{ $yPos }}"
                                class="ta-chart-grid"
                                stroke-width="1"
                                stroke-dasharray="{{ $tick === 0 ? 'none' : '4 4' }}"
                            />
                            <text
                                x="68"
                                y="{{ $yPos + 4 }}"
                                text-anchor="end"
                                font-size="10"
                                font-weight="600"
                                class="ta-chart-axis-text tabular-nums"
                                x-text="formatBarAxisTick(salesChartMaxY * {{ $tick }})"
                            ></text>
                        </g>
                    @endforeach

                    {{-- 7 Daily Grouped Bar Slots (Static SVG <g> nodes avoiding HTML5 <template> inside <svg>) --}}
                    @for ($idx = 0; $idx < 7; $idx++)
                        @php($slotCenter = round(76 + (($idx + 0.5) * (548 / 7)), 2))
                        <g x-show="salesChartDays.length > {{ $idx }}">
                            <rect
                                x-show="hoveredDayIndex === {{ $idx }}"
                                x="{{ round($slotCenter - 33, 2) }}"
                                y="14"
                                width="66"
                                height="182"
                                rx="6"
                                class="ta-chart-slot-highlight"
                            />

                            {{-- Sales Bar (#10B981) --}}
                            <rect
                                x="{{ round($slotCenter - 19, 2) }}"
                                :y="salesChartDays[{{ $idx }}] ? salesBarY(daySalesForBarCurrency(salesChartDays[{{ $idx }}])) : 196"
                                width="17"
                                :height="salesChartDays[{{ $idx }}] ? salesBarHeight(daySalesForBarCurrency(salesChartDays[{{ $idx }}])) : 0"
                                rx="4"
                                fill="#10B981"
                                class="ta-svg-bar"
                                :opacity="hoveredDayIndex === null || hoveredDayIndex === {{ $idx }} ? '1' : '0.45'"
                            />

                            {{-- Collections Bar (#3C50E0) --}}
                            <rect
                                x="{{ round($slotCenter + 2, 2) }}"
                                :y="salesChartDays[{{ $idx }}] ? salesBarY(dayCollectionsForBarCurrency(salesChartDays[{{ $idx }}])) : 196"
                                width="17"
                                :height="salesChartDays[{{ $idx }}] ? salesBarHeight(dayCollectionsForBarCurrency(salesChartDays[{{ $idx }}])) : 0"
                                rx="4"
                                fill="#3C50E0"
                                class="ta-svg-bar"
                                :opacity="hoveredDayIndex === null || hoveredDayIndex === {{ $idx }} ? '1' : '0.45'"
                            />

                            {{-- X-Axis Day Label + Short Date --}}
                            <text
                                x="{{ $slotCenter }}"
                                y="212"
                                text-anchor="middle"
                                font-size="10.5"
                                font-weight="700"
                                class="ta-chart-axis-text"
                                x-text="salesChartDays[{{ $idx }}] ? (salesChartDays[{{ $idx }}].weekday_short || salesChartDays[{{ $idx }}].day_label) : ''"
                            ></text>
                            <text
                                x="{{ $slotCenter }}"
                                y="226"
                                text-anchor="middle"
                                font-size="9.5"
                                font-weight="600"
                                class="ta-chart-axis-text tabular-nums"
                                x-text="salesChartDays[{{ $idx }}] ? (salesChartDays[{{ $idx }}].short_date || '') : ''"
                            ></text>

                            {{-- Interactive Hitbox for Hover & Mobile Tap --}}
                            <rect
                                x="{{ round($slotCenter - 37, 2) }}"
                                y="14"
                                width="74"
                                height="214"
                                fill="transparent"
                                class="cursor-pointer"
                                @mouseenter="hoveredDayIndex = {{ $idx }}"
                                @mouseleave="hoveredDayIndex = null"
                                @click="hoveredDayIndex = (hoveredDayIndex === {{ $idx }} ? null : {{ $idx }})"
                            />
                        </g>
                    @endfor
                </svg>

                {{-- Clean Empty-State Notice inside Chart Area when Selected Currency has Zero 7-Day Movement --}}
                <div
                    x-cloak
                    x-show="!salesChartHasData"
                    class="absolute inset-0 flex items-center justify-center pointer-events-none pb-6"
                >
                    <div class="px-3.5 py-2 rounded-xl bg-white/95 dark:bg-[#24303F]/95 border border-[#E2E8F0] dark:border-[#2E3A47] shadow-sm text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                        لا توجد حركة مبيعات أو تحصيلات بعملة <span class="font-extrabold text-[#1C2434] dark:text-white" x-text="currencySymbol(activeBarCurrency)"></span> خلال آخر 7 أيام
                    </div>
                </div>
            </div>
        </div>

        {{-- Left Chart (4 cols): Top Indebted Stores Donut Chart --}}
        <div class="xl:col-span-4 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-col justify-between space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-2 pb-2.5 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                <div>
                    <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white">أكثر البقالات مديونية</h3>
                    <p class="text-[11px] font-medium text-[#64748B] dark:text-[#94A3B8] mt-0.5">أعلى البقالات رصيداً قائماً (عليه)</p>
                </div>

                {{-- Mini Currency Switcher for Top Debtors Donut --}}
                <div
                    class="inline-flex items-center gap-0.5 p-0.5 rounded-lg bg-[#F1F5F9] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47]"
                    role="group"
                    aria-label="عملة مخطط مديونيات البقالات"
                >
                    <template x-for="dCode in donutChartCurrencies" :key="'donut-curr-' + dCode">
                        <button
                            type="button"
                            @click="setDashboardDonutCurrency(dCode)"
                            class="admin-tap px-2 py-0.5 rounded-md text-[11px] font-extrabold transition"
                            :class="activeDonutCurrency === dCode
                                ? currencyActivePillClasses(dCode)
                                : 'text-[#64748B] dark:text-[#94A3B8] hover:text-[#1C2434] dark:hover:text-white'"
                            x-text="currencySymbol(dCode)"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Pure SVG Donut Ring + Centered Per-Currency Total / Hovered Store --}}
            <div class="flex flex-col items-center justify-center py-1">
                <div class="relative w-40 h-40 flex items-center justify-center">
                    <svg viewBox="0 0 120 120" class="w-40 h-40 select-none" role="img" aria-label="أكثر البقالات مديونية">
                        <circle
                            cx="60"
                            cy="60"
                            r="42"
                            fill="none"
                            stroke-width="14"
                            class="ta-donut-track"
                        />
                        <g transform="rotate(-90 60 60)">
                            @for ($segIdx = 0; $segIdx < 6; $segIdx++)
                                <circle
                                    x-show="donutSegments.length > {{ $segIdx }}"
                                    cx="60"
                                    cy="60"
                                    r="42"
                                    fill="none"
                                    :stroke="donutSegments[{{ $segIdx }}] ? donutSegments[{{ $segIdx }}].color : 'transparent'"
                                    :stroke-width="hoveredDebtIndex === {{ $segIdx }} ? 17 : 14"
                                    stroke-linecap="butt"
                                    :stroke-dasharray="donutSegments[{{ $segIdx }}] ? donutSegments[{{ $segIdx }}].dashArray : '0 264'"
                                    :stroke-dashoffset="donutSegments[{{ $segIdx }}] ? donutSegments[{{ $segIdx }}].dashOffset : '0'"
                                    :opacity="hoveredDebtIndex === null || hoveredDebtIndex === {{ $segIdx }} ? '1' : '0.4'"
                                    class="ta-donut-segment cursor-pointer"
                                    @mouseenter="hoveredDebtIndex = {{ $segIdx }}"
                                    @mouseleave="hoveredDebtIndex = null"
                                    @click="hoveredDebtIndex = (hoveredDebtIndex === {{ $segIdx }} ? null : {{ $segIdx }})"
                                />
                            @endfor
                        </g>
                    </svg>

                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-4 pointer-events-none">
                        <template x-if="hoveredDebtSegment !== null">
                            <div class="space-y-0.5 max-w-[104px]">
                                <div class="text-[10px] font-bold text-[#64748B] dark:text-[#94A3B8] truncate" x-text="hoveredDebtSegment.customer_name"></div>
                                <div class="text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums leading-tight" x-text="formatMoney(hoveredDebtSegment.balance) + ' ' + currencySymbol(activeDonutCurrency)"></div>
                                <div class="text-[10px] font-bold tabular-nums" :style="'color:' + hoveredDebtSegment.color" x-text="hoveredDebtSegment.share_percent + '%'"></div>
                            </div>
                        </template>
                        <template x-if="hoveredDebtSegment === null">
                            <div class="space-y-0.5 max-w-[104px]">
                                <div class="text-[10px] font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="currencyDebtTitle(activeDonutCurrency)">ديون السعودي</div>
                                <div class="text-xs sm:text-sm font-extrabold text-[#1C2434] dark:text-white tabular-nums leading-tight" x-text="formatMoney(activeDonutTotalDebt) + ' ' + currencySymbol(activeDonutCurrency)">0</div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Ranked Top Indebted Stores Legend (Strictly Within-Currency) --}}
            <div x-show="donutSegments.length === 0" class="py-3 text-center text-xs font-semibold text-[#64748B] dark:text-[#94A3B8]">
                لا توجد مديونيات قائمة بهذه العملة
            </div>

            <div x-show="donutSegments.length > 0" class="space-y-1.5 max-h-48 overflow-y-auto pr-0.5">
                <template x-for="(seg, idx) in donutSegments" :key="seg.key">
                    <div
                        class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg text-xs transition cursor-pointer"
                        :class="hoveredDebtIndex === idx
                            ? 'bg-[#EFF4FB] dark:bg-[#313D4A]'
                            : (seg.is_other ? 'border-t border-[#E2E8F0]/70 dark:border-[#2E3A47] pt-2 mt-1 hover:bg-[#F7F9FC] dark:hover:bg-[#1A222C]' : 'hover:bg-[#F7F9FC] dark:hover:bg-[#1A222C]')"
                        @mouseenter="hoveredDebtIndex = idx"
                        @mouseleave="hoveredDebtIndex = null"
                        :title="seg.is_other ? '' : 'عرض كشف حساب البقالة'"
                        @click="seg.is_other || !seg.customer_id ? (hoveredDebtIndex = (hoveredDebtIndex === idx ? null : idx)) : openCustomerStatementById(seg.customer_id)"
                    >
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background-color:' + seg.color"></span>
                            <span
                                class="truncate"
                                :class="seg.is_other ? 'font-semibold text-[#64748B] dark:text-[#94A3B8]' : 'font-bold text-[#1C2434] dark:text-white'"
                                x-text="seg.customer_name"
                            ></span>
                            <span
                                x-show="!seg.is_other && seg.region_name"
                                class="px-1.5 py-0.5 rounded bg-[#F1F5F9] dark:bg-[#313D4A] text-[10px] font-semibold text-[#64748B] dark:text-[#94A3B8] shrink-0"
                                x-text="seg.region_name"
                            ></span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0 tabular-nums">
                            <span class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="seg.share_percent + '%'"></span>
                            <span
                                class="font-extrabold text-left"
                                :class="seg.is_other ? 'text-[#64748B] dark:text-slate-300' : 'text-[#1C2434] dark:text-slate-100'"
                                x-text="formatMoney(seg.balance) + ' ' + currencySymbol(seg.currency_code)"
                            ></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Row 3: High-Priority Longest Unsettled Cycles Table --}}
    <div x-show="hasSnapshot || !loadingBootstrap" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E2E8F0] dark:border-[#2E3A47] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white">أطول دورات التصفية المفتوحة (موزعون بانتظار التصفية)</h3>
                <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8] mt-0.5">مرتبة تنازلياً حسب أقدم دورة مفتوحة لتسريع المتابعة والمراجعة المحاسبية</p>
            </div>
            <span
                class="px-2.5 py-1 rounded-full text-[11px] font-extrabold tabular-nums"
                :class="longestOpenCycles.length > 0
                    ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 border border-amber-200 dark:border-amber-500/30'
                    : 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'"
            >
                <span x-text="longestOpenCycles.length">0</span> دورات مفتوحة
            </span>
        </div>

        {{-- Empty State when all cycles are settled --}}
        <div x-show="longestOpenCycles.length === 0" class="py-10 px-4 flex flex-col items-center justify-center text-center space-y-2">
            <div class="w-11 h-11 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] flex items-center justify-center">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 6L9 17l-5-5" />
                </svg>
            </div>
            <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">لا توجد دورات مفتوحة حالياً — جميع الموزعين مصفّين بالكامل ✓</div>
        </div>

        {{-- Desktop Table --}}
        <div x-show="longestOpenCycles.length > 0" class="hidden md:block overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8] border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                    <tr>
                        <th class="py-3 px-4 font-bold">الموزع</th>
                        <th class="py-3 px-4 font-bold">خط السير / المناطق</th>
                        <th class="py-3 px-4 font-bold">تاريخ الفتح</th>
                        <th class="py-3 px-4 font-bold">المدة المنقضية</th>
                        <th class="py-3 px-4 font-bold">العُهد وفواتير المبيعات</th>
                        <th class="py-3 px-4 font-bold">المبيعات</th>
                        <th class="py-3 px-4 font-bold">التحصيلات</th>
                        <th class="py-3 px-4 font-bold text-left">ملف الموزع</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
                    <template x-for="(cycle, idx) in longestOpenCycles" :key="cycle.cycle_id">
                        <tr class="hover:bg-[#F7F9FC]/80 dark:hover:bg-[#1A222C]/60 transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="font-extrabold text-[#1C2434] dark:text-white" x-text="cycle.distributor_name"></div>
                                <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums" dir="ltr" x-text="cycle.distributor_phone || ''"></div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1 max-w-[200px]">
                                    <template x-for="rName in (cycle.regions || [])" :key="rName">
                                        <span class="px-2 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200 text-[10.5px] font-bold" x-text="rName"></span>
                                    </template>
                                    <span x-show="!cycle.regions || cycle.regions.length === 0" class="text-[11px] text-[#64748B] dark:text-[#94A3B8]">—</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-[#64748B] dark:text-[#94A3B8] tabular-nums whitespace-nowrap" x-text="formatDateTime(cycle.opened_at)"></td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-extrabold tabular-nums"
                                    :class="cycle.severity === 'danger'
                                        ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 border border-rose-200 dark:border-rose-500/30'
                                        : (cycle.severity === 'warning'
                                            ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 border border-amber-200 dark:border-amber-500/30'
                                            : 'bg-slate-100 dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200')"
                                >
                                    <span
                                        class="w-1.5 h-1.5 rounded-full"
                                        :class="cycle.severity === 'danger' ? 'bg-[#E11D48]' : (cycle.severity === 'warning' ? 'bg-[#D97706]' : 'bg-[#10B981]')"
                                    ></span>
                                    <span x-text="formatCycleDuration(cycle)"></span>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 tabular-nums whitespace-nowrap text-[#1C2434] dark:text-slate-200 font-semibold">
                                <span x-text="cycle.custodies_count">0</span> عهدة •
                                <span x-text="cycle.invoices_count">0</span> فاتورة مبيعات
                            </td>
                            <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white tabular-nums whitespace-nowrap">
                                <div x-html="formatCurrencyBreakdownHtml(cycle.sales_by_currency)"></div>
                            </td>
                            <td class="py-3.5 px-4 font-extrabold text-[#059669] dark:text-[#10B981] tabular-nums whitespace-nowrap">
                                <div x-html="formatCurrencyBreakdownHtml(cycle.collections_by_currency)"></div>
                            </td>
                            <td class="py-3.5 px-4 text-left whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        @click="openCycleAuditModalById(cycle.cycle_id)"
                                        class="admin-tap px-2.5 py-1.5 rounded-lg bg-[#059669] hover:bg-[#047857] text-white text-[11px] font-extrabold transition"
                                    >
                                        مراجعة الدورة
                                    </button>
                                    <button
                                        type="button"
                                        @click="openDistributorFromCycle(cycle)"
                                        class="admin-tap px-2.5 py-1.5 rounded-lg bg-[#EFF4FB] hover:bg-[#E2E8F0] dark:bg-[#313D4A] dark:hover:bg-[#3D4B5A] text-[#1C2434] dark:text-white text-[11px] font-extrabold transition"
                                    >
                                        ملف الموزع
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Mobile Responsive Cards --}}
        <div x-show="longestOpenCycles.length > 0" class="md:hidden divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
            <template x-for="cycle in longestOpenCycles" :key="'m-' + cycle.cycle_id">
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-sm font-extrabold text-[#1C2434] dark:text-white truncate" x-text="cycle.distributor_name"></div>
                            <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums" dir="ltr" x-text="cycle.distributor_phone || ''"></div>
                        </div>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold tabular-nums shrink-0"
                            :class="cycle.severity === 'danger'
                                ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'
                                : (cycle.severity === 'warning'
                                    ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300'
                                    : 'bg-slate-100 dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200')"
                            x-text="formatCycleDuration(cycle)"
                        ></span>
                    </div>

                    <div class="flex flex-wrap gap-1" x-show="cycle.regions && cycle.regions.length > 0">
                        <template x-for="rName in (cycle.regions || [])" :key="rName">
                            <span class="px-2 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200 text-[10.5px] font-bold" x-text="rName"></span>
                        </template>
                    </div>

                    <div class="grid grid-cols-2 gap-2 rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] p-2.5 text-[11px] tabular-nums">
                        <div>
                            <div class="text-[#64748B] dark:text-[#94A3B8]">المبيعات</div>
                            <div class="font-extrabold text-[#1C2434] dark:text-white space-y-0.5" x-html="formatCurrencyBreakdownHtml(cycle.sales_by_currency)"></div>
                        </div>
                        <div>
                            <div class="text-[#64748B] dark:text-[#94A3B8]">التحصيلات</div>
                            <div class="font-extrabold text-[#059669] dark:text-[#10B981] space-y-0.5" x-html="formatCurrencyBreakdownHtml(cycle.collections_by_currency)"></div>
                        </div>
                        <div>
                            <div class="text-[#64748B] dark:text-[#94A3B8]">النشاط</div>
                            <div class="font-bold text-[#1C2434] dark:text-slate-200">
                                <span x-text="cycle.custodies_count">0</span> عهدة • <span x-text="cycle.invoices_count">0</span> فاتورة مبيعات
                            </div>
                        </div>
                        <div>
                            <div class="text-[#64748B] dark:text-[#94A3B8]">تاريخ الفتح</div>
                            <div class="font-semibold text-[#1C2434] dark:text-slate-200 truncate" x-text="formatDateTime(cycle.opened_at)"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="openCycleAuditModalById(cycle.cycle_id)"
                            class="admin-tap py-2 rounded-lg bg-[#059669] text-white text-xs font-extrabold text-center"
                        >
                            مراجعة الدورة
                        </button>
                        <button
                            type="button"
                            @click="openDistributorFromCycle(cycle)"
                            class="admin-tap py-2 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold text-center"
                        >
                            عرض ملف الموزع
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Row 4: Alerts / Audit Log (8 cols) + Quick Actions (4 cols) --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
        {{-- Audit Log & Alerts Feed --}}
        <div class="xl:col-span-8 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                <div class="flex items-center gap-2.5">
                    <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white">آخر التنبيهات وسجل التدقيق</h3>
                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold tabular-nums"
                        :class="(kpis.unreviewed_alerts_count || 0) > 0
                            ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'
                            : 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'"
                    >
                        حرجة: <span x-text="kpis.unreviewed_alerts_count || 0">0</span>
                    </span>
                </div>

                <div class="flex items-center gap-1.5 flex-wrap">
                    <button
                        type="button"
                        @click="activityFilter = 'all'"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition"
                        :class="activityFilter === 'all'
                            ? 'bg-[#1C2434] text-white dark:bg-[#333A48]'
                            : 'bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8]'"
                    >الكل</button>
                    <button
                        type="button"
                        @click="activityFilter = 'alerts'"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition"
                        :class="activityFilter === 'alerts'
                            ? 'bg-[#E11D48] text-white'
                            : 'bg-[#EFF4FB] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8]'"
                    >التنبيهات فقط</button>
                    <button
                        type="button"
                        @click="openAuditLogsTab()"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] hover:bg-[#059669] hover:text-white transition"
                    >عرض كل السجل</button>
                </div>
            </div>

            {{-- Crafted Empty State --}}
            <div x-show="filteredActivity.length === 0" class="py-10 px-4 flex flex-col items-center justify-center text-center space-y-2.5">
                <div class="w-12 h-12 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] flex items-center justify-center">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4" />
                    </svg>
                </div>
                <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">السجل نظيف — لا توجد تنبيهات حالياً</div>
                <p class="text-xs text-[#64748B] dark:text-[#94A3B8] max-w-sm">
                    جميع عمليات الموزعين والمناطق والفواتير مستقرة ولا توجد إشعارات حرجة تستدعي المراجعة.
                </p>
            </div>

            {{-- Timeline Rows --}}
            <div x-show="filteredActivity.length > 0" class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] max-h-80 overflow-y-auto pr-0.5">
                <template x-for="log in filteredActivity" :key="log.id">
                    <div class="py-3 first:pt-0 last:pb-0 flex items-start gap-3">
                        <span
                            class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0"
                            :class="log.is_red_flag ? 'bg-[#E11D48]' : 'bg-[#10B981]'"
                        ></span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-extrabold text-[#1C2434] dark:text-white" x-text="log.action_label"></span>
                                    <span
                                        x-show="log.is_red_flag"
                                        class="px-2 py-0.5 rounded bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 text-[10px] font-bold"
                                    >تنبيه حرج</span>
                                </div>
                                <span class="text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums" x-text="formatDateTime(log.created_at)"></span>
                            </div>
                            <p class="text-xs text-[#64748B] dark:text-[#94A3B8] mt-1" x-text="log.summary"></p>
                            <div class="text-[11px] text-[#64748B] dark:text-slate-500 mt-0.5">
                                بواسطة: <strong class="text-[#1C2434] dark:text-slate-300" x-text="log.actor_name || 'النظام'"></strong>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Quick Actions --}}
        <div class="xl:col-span-4 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white">إجراءات سريعة</h3>
                <span class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8]">وصول مباشر</span>
            </div>

            <div class="space-y-2.5">
                <button
                    type="button"
                    @click="selectTab('distributors'); openCreateDistributorModal()"
                    class="admin-tap w-full p-3 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] hover:border-[#059669] dark:hover:border-[#10B981] bg-[#F8FAFC] dark:bg-[#1A222C] flex items-center gap-3 text-right transition"
                >
                    <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                            <circle cx="8.5" cy="7" r="4" />
                            <line x1="20" y1="8" x2="20" y2="14" />
                            <line x1="23" y1="11" x2="17" y2="11" />
                        </svg>
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs font-extrabold text-[#1C2434] dark:text-white">إضافة موزع ميداني</div>
                        <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] truncate">إنشاء حساب وربطه بخط سير</div>
                    </div>
                    <svg class="w-4 h-4 text-[#64748B] dark:text-[#94A3B8] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="selectTab('regions'); openCreateRegionModal()"
                    class="admin-tap w-full p-3 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] hover:border-[#3C50E0] dark:hover:border-indigo-400 bg-[#F8FAFC] dark:bg-[#1A222C] flex items-center gap-3 text-right transition"
                >
                    <span class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-[#3C50E0]/15 text-[#3C50E0] dark:text-indigo-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z" />
                            <path stroke-linecap="round" d="M12 7v6m-3-3h6" />
                        </svg>
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs font-extrabold text-[#1C2434] dark:text-white">إضافة منطقة جديدة</div>
                        <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] truncate">توسيع نطاق التوزيع الجغرافي</div>
                    </div>
                    <svg class="w-4 h-4 text-[#64748B] dark:text-[#94A3B8] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="selectTab('distributors')"
                    class="admin-tap w-full p-3 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] hover:border-[#D97706] bg-[#F8FAFC] dark:bg-[#1A222C] flex items-center gap-3 text-right transition"
                >
                    <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                            <rect x="5" y="2" width="14" height="20" rx="2" />
                            <line x1="12" y1="18" x2="12.01" y2="18" />
                        </svg>
                    </span>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs font-extrabold text-[#1C2434] dark:text-white">أجهزة الموزعين وخطوط السير</div>
                        <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] truncate">تعديل المناطق وتصفير قفل الأجهزة</div>
                    </div>
                    <svg class="w-4 h-4 text-[#64748B] dark:text-[#94A3B8] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
</section>
