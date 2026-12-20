<section x-cloak x-show="activeTab === 'cycle-details'" class="space-y-5">
    {{-- Top Navigation Breadcrumb + Print Action --}}
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <button
            type="button"
            @click="backFromCycleDetails()"
            class="admin-tap inline-flex items-center gap-2 px-3.5 h-10 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-extrabold text-[#1C2434] dark:text-white hover:bg-[#F7F9FC] dark:hover:bg-[#313D4A] transition shadow-2xs"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6" />
            </svg>
            <span x-text="cycleReturnTab === 'distributor-profile' ? 'العودة إلى ملف الموزع' : 'العودة إلى الدورات'"></span>
        </button>

        <div class="flex items-center gap-2 flex-wrap">
            <button
                type="button"
                @click="refreshOpenCycleDetailSilently()"
                :disabled="!isOnline || loadingCycleDetail"
                class="admin-tap h-10 px-3.5 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] text-[#1C2434] dark:text-white text-xs font-extrabold inline-flex items-center gap-1.5 disabled:opacity-50"
            >
                <svg class="w-4 h-4" :class="loadingCycleDetail ? 'animate-spin' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>تحديث</span>
            </button>

            <button
                type="button"
                x-show="selectedCycleDetail"
                @click="triggerAdminPrint('cycle_settlement', selectedCycleDetail)"
                class="admin-tap h-10 px-4 rounded-xl bg-[#1C2434] hover:bg-[#333A48] dark:bg-[#333A48] text-white text-xs font-extrabold inline-flex items-center gap-2 shadow-xs"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                </svg>
                <span>طباعة كشف التصفية (A4)</span>
            </button>
        </div>
    </div>

    {{-- Executive Cycle Hero Card --}}
    <div x-show="selectedCycleDetail && selectedCycleDetail.cycle" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="space-y-1.5 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums" dir="ltr" x-text="selectedCycleDetail && selectedCycleDetail.cycle ? ('دورة #' + selectedCycleDetail.cycle.id) : ''"></span>
                    <h2 class="text-lg font-extrabold text-[#1C2434] dark:text-white truncate" x-text="selectedCycleDetail && selectedCycleDetail.cycle ? ('تصفية ومراجعة: ' + selectedCycleDetail.cycle.distributor_name) : ''"></h2>
                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold"
                        :class="selectedCycleDetail && selectedCycleDetail.cycle && selectedCycleDetail.cycle.status === 'open'
                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                            : 'bg-slate-100 dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300'"
                        x-text="selectedCycleDetail && selectedCycleDetail.cycle && selectedCycleDetail.cycle.status === 'open' ? 'دورة مفتوحة' : 'دورة مغلقة'"
                    ></span>
                    <span
                        x-show="selectedCycleDetail && selectedCycleDetail.carried_over_from_cycle"
                        class="px-2.5 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300 text-[11px] font-extrabold tabular-nums"
                        x-text="selectedCycleDetail && selectedCycleDetail.carried_over_from_cycle ? ('مرحّل من #' + selectedCycleDetail.carried_over_from_cycle.cycle_id) : ''"
                    ></span>
                </div>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#64748B] dark:text-[#94A3B8] tabular-nums">
                    <span>الفتح: <strong class="text-[#1C2434] dark:text-slate-200" x-text="selectedCycleDetail && selectedCycleDetail.cycle ? formatDateTime(selectedCycleDetail.cycle.opened_at) : ''"></strong></span>
                    <span x-show="selectedCycleDetail && selectedCycleDetail.cycle && selectedCycleDetail.cycle.opened_by_name">
                        • فُتحت بواسطة: <strong class="text-[#1C2434] dark:text-slate-200" x-text="selectedCycleDetail.cycle.opened_by_name"></strong>
                    </span>
                    <span x-show="selectedCycleDetail && selectedCycleDetail.cycle && selectedCycleDetail.cycle.closed_at">
                        • الإغلاق: <strong class="text-[#1C2434] dark:text-slate-200" x-text="formatDateTime(selectedCycleDetail.cycle.closed_at)"></strong>
                    </span>
                    <span x-show="selectedCycleDetail && selectedCycleDetail.cycle && selectedCycleDetail.cycle.status === 'closed' && selectedCycleDetail.cycle.closed_by_name">
                        • <span class="font-extrabold text-[#059669] dark:text-[#10B981]" x-text="'أُغلقت بواسطة: ' + selectedCycleDetail.cycle.closed_by_name"></span>
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap shrink-0">
                <span
                    class="px-3 py-1 rounded-full text-xs font-extrabold"
                    :class="remainingStockBadgeClass(selectedCycleDetail)"
                    x-text="formatRemainingStockAction(selectedCycleDetail)"
                ></span>
            </div>
        </div>

        <div x-show="loadingCycleDetail" class="rounded-xl bg-[#F7F9FC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-2.5 text-xs font-bold text-[#64748B] dark:text-[#94A3B8] flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#10B981] animate-ping"></span>
            <span>جاري جلب تفاصيل الدورة وفواتير المبيعات والسندات والعُهد...</span>
        </div>

        <div x-show="cycleDetailOfflineMode && !loadingCycleDetail" class="rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 px-4 py-2.5 text-xs font-bold text-[#D97706] dark:text-amber-300">
            وضع عدم الاتصال: يتم عرض البيانات المحفوظة محلياً. قد لا تظهر صور الفواتير الورقية حتى يتوفر الإنترنت.
        </div>
    </div>

    {{-- Financial & Inventory KPI Strip --}}
    <div x-show="selectedCycleDetail !== null" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3.5 tabular-nums">
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">إجمالي العُهد + المرحّل</div>
            <div class="text-sm sm:text-base font-extrabold text-[#1C2434] dark:text-white mt-1.5 space-y-0.5" x-html="formatCurrencyBreakdownHtml((selectedCycleDetail && selectedCycleDetail.inventory_reconciliation && selectedCycleDetail.inventory_reconciliation.stock_charged_by_currency) ? selectedCycleDetail.inventory_reconciliation.stock_charged_by_currency : (selectedCycleDetail && selectedCycleDetail.financial_summary ? selectedCycleDetail.financial_summary.custodies_by_currency : null))"></div>
            <div x-show="selectedCycleDetail && selectedCycleDetail.inventory_reconciliation && currencyBreakdownEntries(selectedCycleDetail.inventory_reconciliation.carried_over_by_currency).length > 0" class="text-[10.5px] font-bold text-[#3C50E0] dark:text-indigo-300 mt-1">
                عهد: <span x-text="formatCurrencyBreakdown(selectedCycleDetail.inventory_reconciliation.custodies_by_currency)"></span> + مرحّل: <span x-text="formatCurrencyBreakdown(selectedCycleDetail.inventory_reconciliation.carried_over_by_currency)"></span>
            </div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">إجمالي المبيعات</div>
            <div class="text-sm sm:text-base font-extrabold text-[#1C2434] dark:text-white mt-1.5 space-y-0.5" x-html="formatCurrencyBreakdownHtml(selectedCycleDetail && selectedCycleDetail.financial_summary ? selectedCycleDetail.financial_summary.sales_by_currency : null)"></div>
            <div class="text-[10.5px] font-bold text-[#64748B] dark:text-[#94A3B8] mt-1">
                آجل: <span class="text-[#E11D48] dark:text-rose-400" x-text="formatCurrencyBreakdown(selectedCycleDetail && selectedCycleDetail.financial_summary ? selectedCycleDetail.financial_summary.credit_sales_by_currency : null)"></span>
            </div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">التحصيل النقدي</div>
            <div class="text-sm sm:text-base font-extrabold text-[#3C50E0] dark:text-indigo-400 mt-1.5 space-y-0.5" x-html="formatCurrencyBreakdownHtml(selectedCycleDetail && selectedCycleDetail.financial_summary ? selectedCycleDetail.financial_summary.collections_by_currency : null)"></div>
            <div class="text-[10.5px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-1">
                <span x-text="cycleDetailPayments.length">0</span> سند قبض
            </div>
            <div
                x-show="hasAnyCurrencyEntries(cycleDetailReturnsSummary.cash_returns_by_currency)"
                class="text-[10.5px] font-extrabold text-[#E11D48] dark:text-rose-400 mt-0.5"
                x-text="'- رد كاش: ' + formatCurrencyBreakdown(cycleDetailReturnsSummary.cash_returns_by_currency)"
            ></div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">قيمة المخزون المتبقي</div>
            <div class="text-sm sm:text-base font-extrabold text-[#D97706] dark:text-amber-300 mt-1.5 space-y-0.5" x-html="formatCurrencyBreakdownHtml((selectedCycleDetail && selectedCycleDetail.inventory_reconciliation && selectedCycleDetail.inventory_reconciliation.remaining_stock_value_by_currency) || (selectedCycleDetail && selectedCycleDetail.remaining_stock_value_by_currency) || vanStockTotalsByCurrency(cycleDetailStocks))"></div>
            <div class="text-[10.5px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-1">
                <span x-text="cycleDetailStocks.length">0</span> أصناف متبقية
            </div>
        </div>

        <div class="col-span-2 sm:col-span-1 rounded-xl bg-emerald-50/80 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-extrabold text-[#059669] dark:text-[#10B981]">الكاش المتوقع توريده</div>
            <div class="text-base sm:text-lg font-extrabold text-[#059669] dark:text-[#10B981] mt-1.5 space-y-0.5" x-html="formatCurrencyBreakdownHtml((selectedCycleDetail && selectedCycleDetail.financial_summary && selectedCycleDetail.financial_summary.expected_cash_by_currency) || (selectedCycleDetail && selectedCycleDetail.cycle ? selectedCycleDetail.cycle.expected_cash_by_currency : null), '0', true)"></div>
            <div x-show="selectedCycleDetail && selectedCycleDetail.cycle && selectedCycleDetail.cycle.status === 'closed'" class="text-[10.5px] font-bold text-[#1C2434] dark:text-slate-200 mt-1">
                المُسلّم: <span x-text="formatCurrencyBreakdown((selectedCycleDetail && selectedCycleDetail.financial_summary && selectedCycleDetail.financial_summary.actual_cash_by_currency) || (selectedCycleDetail && selectedCycleDetail.cycle ? selectedCycleDetail.cycle.actual_cash_by_currency : null))"></span>
            </div>
        </div>
    </div>

    {{-- Full-Page Sub-Tabs --}}
    <div x-show="selectedCycleDetail !== null" class="space-y-4">
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <button
                type="button"
                @click="cycleDetailsTab = 'overview'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="cycleDetailsTab === 'overview' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >المخزون المتبقي والتصفية (<span x-text="cycleDetailStocks.length">0</span>)</button>

            <button
                type="button"
                @click="cycleDetailsTab = 'invoices'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="cycleDetailsTab === 'invoices' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >فواتير المبيعات (<span x-text="cycleDetailInvoices.length">0</span>)</button>

            <button
                type="button"
                @click="cycleDetailsTab = 'payments'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="cycleDetailsTab === 'payments' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >سندات القبض (<span x-text="cycleDetailPayments.length">0</span>)</button>

            <button
                type="button"
                @click="cycleDetailsTab = 'custodies'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="cycleDetailsTab === 'custodies' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >العُهد المستلمة (<span x-text="selectedCycleDetail && selectedCycleDetail.custodies ? selectedCycleDetail.custodies.length : 0">0</span>)</button>

            <button
                type="button"
                @click="cycleDetailsTab = 'returns'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums inline-flex items-center gap-1.5"
                :class="cycleDetailsTab === 'returns' ? 'bg-[#D97706] text-white' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >
                <span>المرتجعات</span>
                <span
                    class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold"
                    :class="cycleDetailsTab === 'returns' ? 'bg-white/20 text-white' : (cycleDetailReturnsSummary.returns_count > 0 ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300' : 'bg-slate-100 dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8]')"
                    x-text="cycleDetailReturnsSummary.returns_count"
                >0</span>
            </button>
        </div>

        {{-- Sub-Tab 1: Remaining Stock + Currency Breakdown + Settlement Form / Closed Summary --}}
        <div x-show="cycleDetailsTab === 'overview'" class="space-y-4">
            {{-- Carried-Over Incoming Stock Banner --}}
            <template x-if="selectedCycleDetail && selectedCycleDetail.carried_over_from_cycle">
                <div class="rounded-xl bg-indigo-50/80 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <div class="text-xs font-extrabold text-[#3C50E0] dark:text-indigo-300 tabular-nums">
                            بضاعة مرحّلة من الدورة #<span x-text="selectedCycleDetail.carried_over_from_cycle.cycle_id"></span>
                        </div>
                        <span class="text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums" x-text="formatCurrencyBreakdown(selectedCycleDetail.carried_over_from_cycle.value_by_currency || (selectedCycleDetail.inventory_reconciliation ? selectedCycleDetail.inventory_reconciliation.carried_over_by_currency : null))"></span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="ci in (selectedCycleDetail.carried_over_from_cycle.items || [])" :key="'cd-ci-' + ci.product_id">
                            <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-[#24303F] border border-indigo-200/70 dark:border-indigo-500/30 text-[11px] font-bold text-[#1C2434] dark:text-slate-200 tabular-nums">
                                <span x-text="ci.product_name"></span>:
                                <span x-text="formatVanStockQty(ci)"></span>
                            </span>
                        </template>
                    </div>
                </div>
            </template>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                {{-- Left Column (lg:col-span-7): Remaining Van Stock + Currency Breakdown --}}
                <div class="lg:col-span-7 space-y-4">
                    {{-- Remaining Van Stock Table --}}
                    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                        <div class="px-4 py-3 bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-[#1C2434] dark:text-white">المخزون المتبقي في السيارة</span>
                            <span class="text-xs font-extrabold text-[#059669] dark:text-[#10B981] tabular-nums" x-text="formatCurrencyBreakdown((selectedCycleDetail && selectedCycleDetail.inventory_reconciliation && selectedCycleDetail.inventory_reconciliation.remaining_stock_value_by_currency) || (selectedCycleDetail && selectedCycleDetail.remaining_stock_value_by_currency) || vanStockTotalsByCurrency(cycleDetailStocks))"></span>
                        </div>

                        <div x-show="cycleDetailStocks.length === 0" class="p-8 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                            لا يوجد مخزون متبقٍ في السيارة حالياً.
                        </div>

                        <div x-show="cycleDetailStocks.length > 0" class="overflow-x-auto">
                            <table class="w-full text-right text-xs">
                                <thead class="bg-[#F8FAFC] dark:bg-[#2A3748] text-[#64748B] dark:text-slate-300 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                                    <tr>
                                        <th class="py-3 px-4 font-bold">الصنف</th>
                                        <th class="py-3 px-4 font-bold text-center">الوحدة الكبرى</th>
                                        <th class="py-3 px-4 font-bold text-center">الوحدات الصغرى</th>
                                        <th class="py-3 px-4 font-bold text-left">القيمة التقديرية</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                                    <template x-for="st in cycleDetailStocks" :key="'cd-st-' + st.product_id">
                                        <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                                            <td class="py-3 px-4">
                                                <div class="font-extrabold text-[#1C2434] dark:text-white" x-text="st.product_name"></div>
                                                <span x-show="isCartonOnlyItem(st)" class="inline-flex mt-0.5 px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300 text-[10px] font-bold" x-text="(st.major_unit_name || st.large_unit_name || 'كرتون') + ' فقط'"></span>
                                            </td>
                                            <td class="py-3 px-4 text-center font-extrabold text-[#1C2434] dark:text-white" x-text="st.cartons_qty + ' ' + (st.major_unit_name || st.large_unit_name || 'كرتون')"></td>
                                            <td class="py-3 px-4 text-center font-bold text-[#64748B] dark:text-slate-300" x-text="formatSmallUnitsCell(st)"></td>
                                            <td class="py-3 px-4 text-left font-extrabold text-[#059669] dark:text-[#10B981]" x-text="formatMoney(st.estimated_value != null ? st.estimated_value : (st.estimated_value_yer || 0)) + ' ' + currencySymbol(st.currency_code || 'SAR')"></td>
                                        </tr>
                                    </template>
                                </tbody>
                                <tfoot class="bg-[#F8FAFC] dark:bg-[#2A3748] border-t border-[#E2E8F0] dark:border-[#2E3A47] tabular-nums">
                                    <tr>
                                        <td colspan="3" class="py-2.5 px-4 font-extrabold text-[#1C2434] dark:text-white">إجمالي القيمة التقديرية حسب العملة</td>
                                        <td class="py-2.5 px-4 text-left font-extrabold text-[#059669] dark:text-[#10B981]" x-text="formatCurrencyBreakdown(vanStockTotalsByCurrency(cycleDetailStocks))"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- Currency Breakdown --}}
                    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                        <div class="px-4 py-3 bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-extrabold text-[#1C2434] dark:text-white">
                            تفصيل النقد المحصل حسب العملات
                        </div>
                        <div x-show="!selectedCycleDetail || !selectedCycleDetail.financial_summary || !selectedCycleDetail.financial_summary.currency_breakdown || selectedCycleDetail.financial_summary.currency_breakdown.length === 0" class="p-6 text-xs font-bold text-[#64748B] dark:text-[#94A3B8] text-center">
                            لا توجد تحصيلات نقدية مسجلة في هذه الدورة حتى الآن.
                        </div>
                        <div x-show="selectedCycleDetail && selectedCycleDetail.financial_summary && selectedCycleDetail.financial_summary.currency_breakdown && selectedCycleDetail.financial_summary.currency_breakdown.length > 0" class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
                            <template x-for="cb in (selectedCycleDetail && selectedCycleDetail.financial_summary ? selectedCycleDetail.financial_summary.currency_breakdown : [])" :key="'cd-cb-' + cb.currency_code">
                                <div class="px-4 py-3 flex items-center justify-between text-xs tabular-nums">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] font-extrabold" dir="ltr" x-text="cb.currency_code"></span>
                                        <span class="font-bold text-[#1C2434] dark:text-white" x-text="cb.name_ar"></span>
                                        <span class="text-[11px] text-[#64748B] dark:text-[#94A3B8]">(<span x-text="cb.transactions_count"></span> عملية)</span>
                                    </div>
                                    <div class="text-left">
                                        <span class="font-extrabold text-[#1C2434] dark:text-white" x-text="formatMoney(cb.total_original) + ' ' + (cb.symbol || currencySymbol(cb.currency_code))"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Returns Reconciliation Summary Card --}}
                    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                        <div class="px-4 py-3 bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-[#1C2434] dark:text-white">ملخص المرتجعات وتسوية النقد</span>
                            <button
                                type="button"
                                x-show="cycleDetailReturns.length > 0"
                                @click="cycleDetailsTab = 'returns'"
                                class="text-[11px] font-extrabold text-[#D97706] dark:text-amber-300 hover:underline tabular-nums"
                                x-text="'عرض الكل (' + cycleDetailReturnsSummary.returns_count + ')'"
                            ></button>
                        </div>
                        <div x-show="cycleDetailReturnsSummary.returns_count === 0" class="p-5 text-xs font-bold text-[#64748B] dark:text-[#94A3B8] text-center">
                            لا توجد مرتجعات مبيعات مسجلة في هذه الدورة.
                        </div>
                        <div x-show="cycleDetailReturnsSummary.returns_count > 0" class="p-4 grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs tabular-nums">
                            <div class="rounded-lg bg-indigo-50/70 dark:bg-indigo-500/10 border border-indigo-200/70 dark:border-indigo-500/25 p-3">
                                <div class="text-[10.5px] font-bold text-[#3C50E0] dark:text-indigo-300">خصم مديونية (آجل)</div>
                                <div class="font-extrabold text-[#1C2434] dark:text-white mt-1 space-y-0.5" x-html="formatCurrencyBreakdownHtml(cycleDetailReturnsSummary.credit_returns_by_currency)"></div>
                                <div class="text-[10px] text-[#64748B] dark:text-[#94A3B8] mt-1">لا يؤثر على الكاش المتوقع</div>
                            </div>
                            <div class="rounded-lg bg-rose-50/70 dark:bg-rose-500/10 border border-rose-200/70 dark:border-rose-500/25 p-3">
                                <div class="text-[10.5px] font-bold text-[#E11D48] dark:text-rose-300">رد كاش (مُخصوم من الصندوق)</div>
                                <div class="font-extrabold text-[#E11D48] dark:text-rose-400 mt-1 space-y-0.5" x-html="formatCurrencyBreakdownHtml(cycleDetailReturnsSummary.cash_returns_by_currency)"></div>
                                <div class="text-[10px] text-[#64748B] dark:text-[#94A3B8] mt-1">مخصوم تلقائياً من الكاش المتوقع</div>
                            </div>
                            <div class="rounded-lg bg-emerald-50/70 dark:bg-emerald-500/10 border border-emerald-200/70 dark:border-emerald-500/25 p-3">
                                <div class="text-[10.5px] font-bold text-[#059669] dark:text-[#10B981]">صافي الكاش المتوقع توريده</div>
                                <div class="font-extrabold text-[#059669] dark:text-[#10B981] mt-1 space-y-0.5" x-html="formatCurrencyBreakdownHtml((selectedCycleDetail && selectedCycleDetail.financial_summary && selectedCycleDetail.financial_summary.expected_cash_by_currency) || (selectedCycleDetail && selectedCycleDetail.cycle ? selectedCycleDetail.cycle.expected_cash_by_currency : null), '0', true)"></div>
                                <div class="text-[10px] text-[#64748B] dark:text-[#94A3B8] mt-1">إجمالي المرتجعات: <span class="font-bold" x-text="formatCurrencyBreakdown(cycleDetailReturnsSummary.total_returns_by_currency)"></span></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Column (lg:col-span-5): Settlement Form OR Closed Attribution Card --}}
                <div class="lg:col-span-5 space-y-4">
                    {{-- Online-Only Final Settlement Form (Open Cycles Only) --}}
                    <template x-if="selectedCycleDetail && selectedCycleDetail.cycle && selectedCycleDetail.cycle.status === 'open'">
                        <div class="rounded-xl bg-white dark:bg-[#24303F] border-2 border-[#059669]/35 dark:border-[#10B981]/35 p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-4">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div>
                                    <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white">اعتماد إغلاق وتصفية الدورة</h3>
                                    <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8]">تصفير العهدة وإغلاق صناديق النقد بالدورة نهائياً</p>
                                </div>
                                <button
                                    type="button"
                                    @click="if (closeCycleForm.cash_boxes && closeCycleForm.cash_boxes.length > 0) { fillAllCloseCycleCashBoxes(); } else { closeCycleForm.actual_cash_yer = String((selectedCycleDetail && selectedCycleDetail.financial_summary) ? selectedCycleDetail.financial_summary.expected_cash_yer : 0); }"
                                    class="px-3 py-1.5 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[11px] font-extrabold text-[#059669] dark:text-[#10B981] hover:underline"
                                >تطابق للكل / تعبئة المتوقع</button>
                            </div>

                            <div x-show="!isOnline" class="rounded-xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 px-3.5 py-2.5 text-xs font-extrabold text-[#E11D48] dark:text-rose-300">
                                إغلاق الدورة وتصفيتها يتطلب اتصالاً مباشراً بالإنترنت لضمان وصول جميع فواتير المبيعات.
                            </div>

                            <div x-show="closeCycleError !== ''" class="rounded-xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 px-3.5 py-2 text-xs font-extrabold text-[#E11D48] dark:text-rose-300" x-text="closeCycleError"></div>

                            <form @submit.prevent="submitCloseCycle()" class="space-y-3.5">
                                {{-- Per-Currency Cash Boxes Inputs (when cycle has active currency boxes) --}}
                                <template x-if="closeCycleForm.cash_boxes && closeCycleForm.cash_boxes.length > 0">
                                    <div class="space-y-2.5">
                                        <template x-for="box in closeCycleForm.cash_boxes" :key="'cb-inp-' + box.currency_code">
                                            <div class="rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] p-3 space-y-2">
                                                <div class="flex items-center justify-between gap-2 text-xs tabular-nums">
                                                    <div class="flex items-center gap-2">
                                                        <span class="px-2 py-0.5 rounded bg-[#1C2434] dark:bg-[#313D4A] text-white text-[10.5px] font-extrabold" dir="ltr" x-text="box.currency_code"></span>
                                                        <span class="font-extrabold text-[#1C2434] dark:text-white" x-text="Number(box.expected_amount) < -0.009 ? ('المصروف للموزع (تسوية رصيد سالب سابق) (' + currencySymbol(box.currency_code) + ')') : ('المُسلّم فعلياً (' + currencySymbol(box.currency_code) + ')')"></span>
                                                    </div>
                                                    <span class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">
                                                        <span x-text="Number(box.expected_amount) < -0.009 ? 'المتوقع (رصيد سالب سابق): ' : 'المتوقع: '"></span>
                                                        <strong :class="Number(box.expected_amount) < -0.009 ? 'text-[#E11D48] dark:text-rose-400' : 'text-[#059669] dark:text-[#10B981]'" x-text="formatMoney(box.expected_amount) + ' ' + currencySymbol(box.currency_code)"></strong>
                                                    </span>
                                                </div>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    step="0.01"
                                                    inputmode="decimal"
                                                    x-model="box.delivered_amount"
                                                    required
                                                    :disabled="!isOnline || closingCycle"
                                                    :placeholder="Number(box.expected_amount) < -0.009 ? ('أدخل المبلغ المصروف لتسوية الرصيد السالب بعملة ' + box.currency_code) : ('أدخل النقد المُسلّم بعملة ' + box.currency_code)"
                                                    class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-white dark:bg-[#24303F] px-3 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-white focus:outline-none focus:border-[#059669] disabled:opacity-55"
                                                >
                                                <div
                                                    x-show="boxVariance(box) !== null"
                                                    class="flex items-center justify-between text-[11px] font-extrabold tabular-nums"
                                                    :class="boxVariance(box) === 0 ? 'text-[#059669] dark:text-[#10B981]' : (boxVariance(box) < 0 ? 'text-[#E11D48] dark:text-rose-400' : 'text-[#D97706] dark:text-amber-300')"
                                                >
                                                    <span x-text="boxVariance(box) === 0 ? 'صندوق مطابق تماماً' : (boxVariance(box) < 0 ? 'عجز بالصندوق' : 'زيادة بالصندوق')"></span>
                                                    <span x-text="formatMoney(Math.abs(boxVariance(box))) + ' ' + currencySymbol(box.currency_code)"></span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- Fallback Single Cash Input when cycle has no cash boxes yet --}}
                                <template x-if="!closeCycleForm.cash_boxes || closeCycleForm.cash_boxes.length === 0">
                                    <div class="space-y-3">
                                        <div class="space-y-1">
                                            <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">النقد الفعلي المُسلّم (ر.ي)</label>
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                inputmode="decimal"
                                                x-model="closeCycleForm.actual_cash_yer"
                                                required
                                                :disabled="!isOnline || closingCycle"
                                                placeholder="أدخل المبلغ الفعلي المستلم من الموزع"
                                                class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 text-sm font-extrabold tabular-nums text-[#1C2434] dark:text-white focus:outline-none focus:border-[#059669] disabled:opacity-55"
                                            >
                                        </div>

                                        <div class="space-y-1">
                                            <div class="text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">نتيجة المطابقة الفورية</div>
                                            <div
                                                class="h-11 rounded-xl border px-3.5 flex items-center justify-between text-xs font-extrabold tabular-nums"
                                                :class="liveCycleVariance === null
                                                    ? 'bg-[#F7F9FC] dark:bg-[#1A222C] border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-[#94A3B8]'
                                                    : (liveCycleVariance === 0
                                                        ? 'bg-emerald-50 dark:bg-emerald-500/15 border-emerald-200 dark:border-emerald-500/30 text-[#059669] dark:text-[#10B981]'
                                                        : (liveCycleVariance < 0
                                                            ? 'bg-rose-50 dark:bg-rose-500/15 border-rose-200 dark:border-rose-500/30 text-[#E11D48] dark:text-rose-300'
                                                            : 'bg-amber-50 dark:bg-amber-500/15 border-amber-200 dark:border-amber-500/30 text-[#D97706] dark:text-amber-300'))"
                                            >
                                                <span x-text="liveCycleVariance === null ? 'أدخل النقد الفعلي...' : (liveCycleVariance === 0 ? 'مطابق تماماً' : (liveCycleVariance < 0 ? 'عجز نقدي' : 'زيادة نقدية'))"></span>
                                                <span x-show="liveCycleVariance !== null" x-text="formatMoney(Math.abs(liveCycleVariance)) + ' ر.ي'"></span>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <div class="space-y-1">
                                    <label class="block text-xs font-extrabold text-[#1C2434] dark:text-[#F1F5F9]">ملاحظات التصفية (اختياري)</label>
                                    <textarea
                                        rows="2"
                                        x-model="closeCycleForm.notes"
                                        :disabled="!isOnline || closingCycle"
                                        placeholder="أضف ملاحظة حول التسوية أو الفارق النقدي أو المرتجعات..."
                                        class="w-full rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3.5 py-2 text-xs font-bold text-[#1C2434] dark:text-white focus:outline-none focus:border-[#059669] disabled:opacity-55"
                                    ></textarea>
                                </div>

                                {{-- Remaining Van Stock Resolution Choice (Required when stock > 0) --}}
                                <template x-if="cycleDetailStocks.length > 0">
                                    <div class="rounded-xl bg-[#F7F9FC] dark:bg-[#1A222C] border border-amber-300 dark:border-amber-500/40 p-3.5 space-y-3">
                                        <div class="flex items-center justify-between gap-2 flex-wrap">
                                            <div class="text-xs font-extrabold text-[#1C2434] dark:text-white">
                                                مصير المخزون المتبقي في السيارة (إلزامي قبل الإغلاق)
                                            </div>
                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[11px] font-extrabold tabular-nums">
                                                <span x-text="cycleDetailStocks.length"></span> أصناف
                                            </span>
                                        </div>

                                        <div class="space-y-2">
                                            <label
                                                class="block cursor-pointer rounded-xl border p-3 transition space-y-1"
                                                :class="closeCycleForm.remaining_stock_action === 'carry_over'
                                                    ? 'border-[#059669] bg-emerald-50/70 dark:bg-emerald-500/10'
                                                    : 'border-[#E2E8F0] dark:border-[#2E3A47] bg-white dark:bg-[#24303F]'"
                                            >
                                                <div class="flex items-center gap-2">
                                                    <input
                                                        type="radio"
                                                        name="remaining_stock_action_page"
                                                        value="carry_over"
                                                        x-model="closeCycleForm.remaining_stock_action"
                                                        class="w-4 h-4 text-[#059669]"
                                                    >
                                                    <span class="text-xs font-extrabold text-[#1C2434] dark:text-white">ترحيل المتبقي للدورة القادمة</span>
                                                </div>
                                                <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8] pr-6">
                                                    تبقى البضاعة في السيارة وتُنقل تلقائياً كرصيد افتتاحي عند فتح الدورة الجديدة.
                                                </p>
                                            </label>

                                            <label
                                                class="block cursor-pointer rounded-xl border p-3 transition space-y-1"
                                                :class="closeCycleForm.remaining_stock_action === 'return_to_warehouse'
                                                    ? 'border-[#D97706] bg-amber-50/70 dark:bg-amber-500/10'
                                                    : 'border-[#E2E8F0] dark:border-[#2E3A47] bg-white dark:bg-[#24303F]'"
                                            >
                                                <div class="flex items-center gap-2">
                                                    <input
                                                        type="radio"
                                                        name="remaining_stock_action_page"
                                                        value="return_to_warehouse"
                                                        x-model="closeCycleForm.remaining_stock_action"
                                                        @change="closeCycleForm.open_next_cycle_immediately = false"
                                                        class="w-4 h-4 text-[#D97706]"
                                                    >
                                                    <span class="text-xs font-extrabold text-[#1C2434] dark:text-white">إرجاع المتبقي للمستودع</span>
                                                </div>
                                                <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8] pr-6">
                                                    يُسلّم الموزع البضاعة المتبقية لأمين المستودع وتُصفّر السيارة مع توثيق سند مرتجع.
                                                </p>
                                            </label>
                                        </div>

                                        <label
                                            x-show="closeCycleForm.remaining_stock_action === 'carry_over'"
                                            class="flex items-center gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47] cursor-pointer select-none"
                                        >
                                            <input type="checkbox" x-model="closeCycleForm.open_next_cycle_immediately" class="w-4 h-4 rounded text-[#059669]">
                                            <span class="text-xs font-extrabold text-[#059669] dark:text-[#10B981]">فتح دورة جديدة مباشرة بالبضاعة المرحّلة</span>
                                        </label>
                                    </div>
                                </template>

                                <button
                                    type="submit"
                                    :disabled="closingCycle || !isOnline"
                                    class="admin-tap w-full h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold shadow-sm disabled:opacity-50"
                                    x-text="closingCycle ? 'جاري اعتماد التصفية وإغلاق الدورة...' : 'اعتماد التصفية وإغلاق الدورة'"
                                ></button>
                            </form>
                        </div>
                    </template>

                    {{-- Closed Cycle Summary & Attribution Card --}}
                    <template x-if="selectedCycleDetail && selectedCycleDetail.cycle && selectedCycleDetail.cycle.status === 'closed'">
                        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-4 text-xs">
                            <div class="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                                <span class="text-sm font-extrabold text-[#1C2434] dark:text-white">بيانات الإغلاق والمراجعة</span>
                                <span
                                    x-show="selectedCycleDetail.cycle.closed_by_name"
                                    class="px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] text-[11px] font-extrabold"
                                    x-text="'أُغلقت بواسطة: ' + selectedCycleDetail.cycle.closed_by_name"
                                ></span>
                            </div>

                            <div x-show="nonZeroCashBoxes(selectedCycleDetail.cash_boxes, true).length > 0" class="space-y-2 tabular-nums">
                                <div class="text-[11px] font-extrabold text-[#64748B] dark:text-[#94A3B8]">صناديق النقد المعتمدة</div>
                                <template x-for="ccb in nonZeroCashBoxes(selectedCycleDetail.cash_boxes, true)" :key="'clcb-' + ccb.currency_code">
                                    <div class="rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] p-3 flex items-center justify-between gap-2">
                                        <span class="px-2 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] font-extrabold" dir="ltr" x-text="ccb.currency_code"></span>
                                        <span class="font-bold text-[#1C2434] dark:text-slate-200">متوقع: <strong x-text="formatMoney(ccb.expected_amount) + ' ' + currencySymbol(ccb.currency_code)"></strong></span>
                                        <span class="font-extrabold text-[#059669] dark:text-[#10B981]">مُسلّم: <strong x-text="formatMoney(ccb.delivered_amount) + ' ' + currencySymbol(ccb.currency_code)"></strong></span>
                                    </div>
                                </template>
                            </div>

                            <div class="grid grid-cols-3 gap-2.5 tabular-nums">
                                <div class="rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] p-3">
                                    <div class="text-[#64748B] dark:text-[#94A3B8] text-[10.5px]">المتوقع</div>
                                    <div class="font-extrabold text-[#1C2434] dark:text-white mt-0.5 space-y-0.5" x-html="formatCurrencyBreakdownHtml((selectedCycleDetail.financial_summary && selectedCycleDetail.financial_summary.expected_cash_by_currency) || selectedCycleDetail.cycle.expected_cash_by_currency, '0', true)"></div>
                                </div>
                                <div class="rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] p-3">
                                    <div class="text-[#64748B] dark:text-[#94A3B8] text-[10.5px]">الفعلـي المُسلّم</div>
                                    <div class="font-extrabold text-[#059669] dark:text-[#10B981] mt-0.5 space-y-0.5" x-html="formatCurrencyBreakdownHtml((selectedCycleDetail.financial_summary && selectedCycleDetail.financial_summary.actual_cash_by_currency) || selectedCycleDetail.cycle.actual_cash_by_currency)"></div>
                                </div>
                                <div class="rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] p-3">
                                    <div class="text-[#64748B] dark:text-[#94A3B8] text-[10.5px]">الفارق</div>
                                    <div class="font-extrabold mt-0.5 space-y-0.5" x-html="formatVarianceBreakdownHtml((selectedCycleDetail.financial_summary && selectedCycleDetail.financial_summary.cash_variance_by_currency) || selectedCycleDetail.cycle.cash_variance_by_currency || selectedCycleDetail.cash_boxes)"></div>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-bold text-[#64748B] dark:text-[#94A3B8]">مصير المخزون المتبقي:</span>
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold"
                                        :class="remainingStockBadgeClass(selectedCycleDetail)"
                                        x-text="formatRemainingStockAction(selectedCycleDetail)"
                                    ></span>
                                </div>
                                <span x-show="currencyBreakdownEntries((selectedCycleDetail.inventory_reconciliation && selectedCycleDetail.inventory_reconciliation.remaining_stock_value_by_currency) || selectedCycleDetail.remaining_stock_value_by_currency).length > 0" class="font-extrabold text-[#1C2434] dark:text-white tabular-nums">
                                    القيمة: <span x-text="formatCurrencyBreakdown((selectedCycleDetail.inventory_reconciliation && selectedCycleDetail.inventory_reconciliation.remaining_stock_value_by_currency) || selectedCycleDetail.remaining_stock_value_by_currency)"></span>
                                </span>
                            </div>

                            <div x-show="selectedCycleDetail.cycle.notes" class="rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] p-3 text-[11px] text-[#64748B] dark:text-[#94A3B8]">
                                ملاحظات: <span class="text-[#1C2434] dark:text-slate-200 font-semibold" x-text="selectedCycleDetail.cycle.notes"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Sub-Tab 2: Cycle Invoices --}}
        <div x-show="cycleDetailsTab === 'invoices'" class="space-y-3">
            <div x-show="cycleDetailInvoices.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                لا توجد فواتير مبيعات مسجلة في هذه الدورة.
            </div>

            {{-- Desktop Table --}}
            <div x-show="cycleDetailInvoices.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <table class="w-full text-right text-xs">
                    <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                        <tr>
                            <th class="py-3.5 px-4 font-bold">رقم الفاتورة</th>
                            <th class="py-3.5 px-4 font-bold">البقالة / العميل</th>
                            <th class="py-3.5 px-4 font-bold">ملخص الأصناف</th>
                            <th class="py-3.5 px-4 font-bold text-center">الدفع</th>
                            <th class="py-3.5 px-4 font-bold">الإجمالي</th>
                            <th class="py-3.5 px-4 font-bold">التاريخ</th>
                            <th class="py-3.5 px-4 font-bold text-left">عرض</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                        <template x-for="inv in cycleDetailInvoices" :key="'cd-inv-' + inv.id">
                            <tr @click="openArchiveInvoiceModal(inv)" class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] cursor-pointer transition-colors">
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white whitespace-nowrap" dir="ltr" x-text="inv.invoice_number"></td>
                                <td class="py-3.5 px-4">
                                    <div class="font-extrabold text-[#1C2434] dark:text-white" x-text="inv.customer_name || '—'"></div>
                                    <div x-show="inv.region_name" class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]" x-text="inv.region_name"></div>
                                </td>
                                <td class="py-3.5 px-4 text-[#64748B] dark:text-slate-300 max-w-xs truncate" x-text="inv.items_summary || ((inv.items ? inv.items.length : 0) + ' أصناف')"></td>
                                <td class="py-3.5 px-4 text-center">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold"
                                        :class="inv.payment_type === 'cash'
                                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                                            : (inv.payment_type === 'partial'
                                                ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300'
                                                : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300')"
                                        x-text="inv.payment_type === 'cash' ? 'نقدي' : (inv.payment_type === 'partial' ? 'جزئي' : 'آجل')"
                                    ></span>
                                </td>
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white whitespace-nowrap" x-text="formatMoney(inv.grand_total_original != null ? inv.grand_total_original : inv.total_amount) + ' ' + currencySymbol(inv.account_currency_code || inv.currency_code || 'SAR')"></td>
                                <td class="py-3.5 px-4 text-[#64748B] dark:text-[#94A3B8] whitespace-nowrap" x-text="formatDateTime(inv.issued_at)"></td>
                                <td class="py-3.5 px-4 text-left">
                                    <span class="px-3 py-1 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-[11px] font-bold">التفاصيل</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div x-show="cycleDetailInvoices.length > 0" class="md:hidden grid grid-cols-1 gap-3">
                <template x-for="inv in cycleDetailInvoices" :key="'cd-invm-' + inv.id">
                    <div @click="openArchiveInvoiceModal(inv)" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-2 text-xs cursor-pointer tabular-nums">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="inv.invoice_number"></span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                                :class="inv.payment_type === 'cash' ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669]' : (inv.payment_type === 'partial' ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706]' : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48]')"
                                x-text="inv.payment_type === 'cash' ? 'نقدي' : (inv.payment_type === 'partial' ? 'جزئي' : 'آجل')"
                            ></span>
                        </div>
                        <div class="font-bold text-[#1C2434] dark:text-slate-200" x-text="inv.customer_name || '—'"></div>
                        <div class="flex items-center justify-between text-[11px] text-[#64748B] dark:text-[#94A3B8]">
                            <span x-text="formatDateTime(inv.issued_at)"></span>
                            <span class="font-extrabold text-sm text-[#1C2434] dark:text-white" x-text="formatMoney(inv.grand_total_original != null ? inv.grand_total_original : inv.total_amount) + ' ' + currencySymbol(inv.account_currency_code || inv.currency_code || 'SAR')"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Sub-Tab 3: Cycle Payments --}}
        <div x-show="cycleDetailsTab === 'payments'" class="space-y-3">
            <div x-show="cycleDetailPayments.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                لا توجد سندات قبض مسجلة في هذه الدورة.
            </div>

            {{-- Desktop Table --}}
            <div x-show="cycleDetailPayments.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <table class="w-full text-right text-xs">
                    <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                        <tr>
                            <th class="py-3.5 px-4 font-bold">رقم السند</th>
                            <th class="py-3.5 px-4 font-bold">البقالة / العميل</th>
                            <th class="py-3.5 px-4 font-bold">المبلغ المستلم</th>
                            <th class="py-3.5 px-4 font-bold">سعر الصرف</th>
                            <th class="py-3.5 px-4 font-bold">المقيّد بالحساب</th>
                            <th class="py-3.5 px-4 font-bold">التاريخ</th>
                            <th class="py-3.5 px-4 font-bold text-left">عرض</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                        <template x-for="pay in cycleDetailPayments" :key="'cd-pay-' + pay.id">
                            <tr @click="openArchivePaymentModal(pay)" class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] cursor-pointer transition-colors">
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white whitespace-nowrap" dir="ltr" x-text="pay.receipt_number"></td>
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white" x-text="pay.customer_name || '—'"></td>
                                <td class="py-3.5 px-4 font-bold text-[#1C2434] dark:text-slate-200 whitespace-nowrap">
                                    <span x-text="formatMoney(pay.paid_amount != null ? pay.paid_amount : pay.amount)"></span> <span dir="ltr" x-text="pay.paid_currency_code || pay.currency_code || 'YER'"></span>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="(pay.paid_currency_code || pay.currency_code) === (pay.account_currency_code || pay.currency_code) ? '1.00' : formatExchangeRate(pay.exchange_rate)"></td>
                                <td class="py-3.5 px-4 font-extrabold text-[#059669] dark:text-[#10B981] whitespace-nowrap" x-text="formatMoney(pay.account_amount != null ? pay.account_amount : pay.amount_yer) + ' ' + currencySymbol(pay.account_currency_code || pay.currency_code || 'YER')"></td>
                                <td class="py-3.5 px-4 text-[#64748B] dark:text-[#94A3B8] whitespace-nowrap" x-text="formatDateTime(pay.paid_at)"></td>
                                <td class="py-3.5 px-4 text-left">
                                    <span class="px-3 py-1 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-[11px] font-bold">التفاصيل</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div x-show="cycleDetailPayments.length > 0" class="md:hidden grid grid-cols-1 gap-3">
                <template x-for="pay in cycleDetailPayments" :key="'cd-paym-' + pay.id">
                    <div @click="openArchivePaymentModal(pay)" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-2 text-xs cursor-pointer tabular-nums">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="pay.receipt_number"></span>
                            <span class="font-extrabold text-[#059669] dark:text-[#10B981]" x-text="formatMoney(pay.account_amount != null ? pay.account_amount : pay.amount_yer) + ' ' + currencySymbol(pay.account_currency_code || pay.currency_code || 'YER')"></span>
                        </div>
                        <div class="font-bold text-[#1C2434] dark:text-slate-200" x-text="pay.customer_name || '—'"></div>
                        <div class="flex items-center justify-between text-[11px] text-[#64748B] dark:text-[#94A3B8]">
                            <span x-text="formatDateTime(pay.paid_at)"></span>
                            <span x-show="(pay.paid_currency_code || pay.currency_code) !== (pay.account_currency_code || pay.currency_code)" x-text="formatMoney(pay.paid_amount != null ? pay.paid_amount : pay.amount) + ' ' + (pay.paid_currency_code || pay.currency_code) + ' (صرف ' + formatExchangeRate(pay.exchange_rate) + ')'"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Sub-Tab 4: Custodies & Paper Invoice Photos --}}
        <div x-show="cycleDetailsTab === 'custodies'" class="space-y-3">
            <div x-show="!selectedCycleDetail || !selectedCycleDetail.custodies || selectedCycleDetail.custodies.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                لا توجد عُهد مستلمة مسجلة في هذه الدورة.
            </div>

            <template x-for="custody in (selectedCycleDetail && selectedCycleDetail.custodies ? selectedCycleDetail.custodies : [])" :key="'cd-cus-' + custody.id">
                <div class="rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-white dark:bg-[#24303F] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-3">
                    <div class="flex items-start justify-between gap-2 flex-wrap">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums" dir="ltr" x-text="'فاتورة ورقية #' + custody.paper_invoice_number"></span>
                                <span class="px-2 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] text-[10.5px] font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="custody.currency_code || 'SAR'"></span>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10.5px] font-extrabold"
                                    :class="custody.is_matched
                                        ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                                        : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                                    x-text="custody.is_matched ? 'مطابقة' : 'غير مطابقة'"
                                ></span>
                            </div>
                            <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] mt-1 tabular-nums flex flex-wrap items-center gap-x-2">
                                <span>الورقية: <strong x-text="formatMoney(custody.paper_invoice_total) + ' ' + currencySymbol(custody.currency_code || 'SAR')"></strong></span>
                                <span>• المحسوبة: <strong x-text="formatMoney(custody.calculated_total) + ' ' + currencySymbol(custody.currency_code || 'SAR')"></strong></span>
                                <span x-show="!custody.is_matched" class="text-[#E11D48] dark:text-rose-400 font-extrabold" x-text="'• الفارق: ' + formatMoney(Math.abs(Number(custody.variance_amount || 0))) + ' ' + currencySymbol(custody.currency_code || 'SAR')"></span>
                            </div>
                        </div>

                        <button
                            type="button"
                            x-show="custody.paper_photo_url"
                            @click="openCustodyPhotoLightbox(custody)"
                            class="admin-tap px-3 h-8 rounded-lg bg-[#1C2434] hover:bg-[#333A48] dark:bg-[#313D4A] text-white text-[11px] font-extrabold inline-flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                <circle cx="8.5" cy="8.5" r="1.5" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 15l-5-5L5 21" />
                            </svg>
                            <span>عرض صورة الفاتورة الورقية</span>
                        </button>
                    </div>

                    <div class="rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
                        <template x-for="cItem in (custody.items || [])" :key="'cd-citem-' + cItem.id">
                            <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs tabular-nums">
                                <span class="font-bold text-[#1C2434] dark:text-white" x-text="cItem.product_name"></span>
                                <span class="text-[#64748B] dark:text-slate-300 font-semibold" x-text="formatVanStockQty(cItem)"></span>
                                <span class="font-extrabold text-[#1C2434] dark:text-white" x-text="formatMoney(cItem.line_total) + ' ' + currencySymbol(cItem.currency_code || custody.currency_code || 'SAR')"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        {{-- Sub-Tab 5: Cycle Sales Returns --}}
        <div x-show="cycleDetailsTab === 'returns'" class="space-y-3">
            <div x-show="cycleDetailReturns.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                لا توجد مرتجعات مبيعات مسجلة في هذه الدورة.
            </div>

            {{-- Desktop Table --}}
            <div x-show="cycleDetailReturns.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-xs">
                        <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                            <tr>
                                <th class="py-3.5 px-4 font-bold">رقم المرتجع</th>
                                <th class="py-3.5 px-4 font-bold">الفاتورة الأصلية</th>
                                <th class="py-3.5 px-4 font-bold">البقالة / العميل</th>
                                <th class="py-3.5 px-4 font-bold text-center">التسوية</th>
                                <th class="py-3.5 px-4 font-bold">الأصناف المرتجعة</th>
                                <th class="py-3.5 px-4 font-bold">الإجمالي</th>
                                <th class="py-3.5 px-4 font-bold text-left">التاريخ والوقت</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                            <template x-for="ret in cycleDetailReturns" :key="'cd-ret-' + ret.id">
                                <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                                    <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white whitespace-nowrap" dir="ltr" x-text="ret.return_number"></td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] text-[10.5px] font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="ret.invoice_number || ('#' + ret.invoice_id)"></span>
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-[#1C2434] dark:text-white" x-text="ret.customer_name || '—'"></td>
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold"
                                            :class="formatReturnSettlementBadgeClass(ret.settlement_type)"
                                            x-text="formatReturnSettlementLabel(ret.settlement_type)"
                                        ></span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#64748B] dark:text-slate-300 max-w-xs">
                                        <div class="truncate" :title="formatReturnItemsSummary(ret)" x-text="formatReturnItemsSummary(ret)"></div>
                                        <div x-show="ret.notes" class="text-[10.5px] text-[#94A3B8] truncate mt-0.5" x-text="ret.notes"></div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span
                                            class="px-2 py-0.5 rounded-md font-extrabold"
                                            :class="currencyBadgeClasses(ret.currency_code || 'SAR')"
                                            x-text="formatMoney(ret.total_amount) + ' ' + currencySymbol(ret.currency_code || 'SAR')"
                                        ></span>
                                    </td>
                                    <td class="py-3.5 px-4 text-left text-[#64748B] dark:text-[#94A3B8] whitespace-nowrap" x-text="formatDateTime(ret.returned_at)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Cards --}}
            <div x-show="cycleDetailReturns.length > 0" class="md:hidden grid grid-cols-1 gap-3">
                <template x-for="ret in cycleDetailReturns" :key="'cd-retm-' + ret.id">
                    <div class="jawas-ledger-card jawas-ledger-return rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-2 text-xs tabular-nums">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="ret.return_number"></span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                                :class="formatReturnSettlementBadgeClass(ret.settlement_type)"
                                x-text="formatReturnSettlementLabel(ret.settlement_type)"
                            ></span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="font-bold text-[#1C2434] dark:text-slate-200" x-text="ret.customer_name || '—'"></span>
                            <span class="px-1.5 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] font-bold text-[#1C2434] dark:text-white" dir="ltr" x-text="ret.invoice_number || ('#' + ret.invoice_id)"></span>
                        </div>
                        <div class="text-[11px] text-[#64748B] dark:text-slate-300" x-text="formatReturnItemsSummary(ret)"></div>
                        <div x-show="ret.notes" class="text-[10.5px] text-[#94A3B8]" x-text="ret.notes"></div>
                        <div class="flex items-center justify-between text-[11px] pt-1.5 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                            <span class="text-[#64748B] dark:text-[#94A3B8]" x-text="formatDateTime(ret.returned_at)"></span>
                            <span class="font-extrabold text-sm text-[#D97706] dark:text-amber-300" x-text="formatMoney(ret.total_amount) + ' ' + currencySymbol(ret.currency_code || 'SAR')"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</section>
