<section x-cloak x-show="activeTab === 'cycles'" class="space-y-5">
    {{-- TailAdmin Toolbar Card --}}
    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="relative flex-1 max-w-md">
            <span class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-[#64748B] dark:text-[#94A3B8]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7" />
                    <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                </svg>
            </span>
            <input
                type="search"
                inputmode="search"
                x-model="cycleSearch"
                placeholder="ابحث باسم الموزع أو خط السير أو رقم الدورة..."
                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pr-9 pl-3.5 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
            >
        </div>

        <div class="flex items-center justify-between lg:justify-end gap-2 flex-wrap">
            <div class="inline-flex rounded-xl bg-[#F1F5F9] dark:bg-[#1A222C] p-1 border border-[#E2E8F0] dark:border-[#2E3A47]">
                <button
                    type="button"
                    @click="switchCycleFilter('open')"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition tabular-nums"
                    :class="cycleFilter === 'open'
                        ? 'bg-white dark:bg-[#24303F] text-[#059669] dark:text-[#10B981] shadow-xs'
                        : 'text-[#64748B] dark:text-[#94A3B8]'"
                >الدورات المفتوحة (<span x-text="openCyclesCount">0</span>)</button>
                <button
                    type="button"
                    @click="switchCycleFilter('closed')"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition"
                    :class="cycleFilter === 'closed'
                        ? 'bg-white dark:bg-[#24303F] text-[#1C2434] dark:text-white shadow-xs'
                        : 'text-[#64748B] dark:text-[#94A3B8]'"
                >الدورات المغلقة</button>
                <button
                    type="button"
                    @click="switchCycleFilter('all')"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition"
                    :class="cycleFilter === 'all'
                        ? 'bg-white dark:bg-[#24303F] text-[#1C2434] dark:text-white shadow-xs'
                        : 'text-[#64748B] dark:text-[#94A3B8]'"
                >الكل</button>
            </div>

            <button
                type="button"
                @click="openNewCycleModal()"
                class="admin-tap h-10 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold shadow-xs inline-flex items-center gap-1.5 shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                </svg>
                <span>فتح دورة جديدة لموزع</span>
            </button>
        </div>
    </div>

    {{-- Empty State --}}
    <div x-show="filteredCycles.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center space-y-2">
        <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">لا توجد دورات تصفية مطابقة</div>
        <p class="text-xs text-[#64748B] dark:text-[#94A3B8]">جرّب تغيير الفلتر أو فتح دورة جديدة لأحد الموزعين النشطين.</p>
    </div>

    {{-- Desktop TailAdmin Data Table (md+) --}}
    <div x-show="filteredCycles.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-semibold text-[#64748B] dark:text-slate-300">
                        <th class="py-3.5 px-4">الدورة والموزع</th>
                        <th class="py-3.5 px-4 text-center">الحالة</th>
                        <th class="py-3.5 px-4">الفتح والمدة</th>
                        <th class="py-3.5 px-4 text-center">العُهد وفواتير المبيعات</th>
                        <th class="py-3.5 px-4">إجمالي المبيعات</th>
                        <th class="py-3.5 px-4">الكاش المتوقع / التصفية</th>
                        <th class="py-3.5 px-4 text-left">الإجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] text-xs">
                    <template x-for="cycle in filteredCycles" :key="cycle.id">
                        <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-1.5 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] text-[10.5px] font-extrabold text-[#1C2434] dark:text-white tabular-nums" dir="ltr" x-text="'#' + cycle.id"></span>
                                    <span class="font-extrabold text-sm text-[#1C2434] dark:text-white" x-text="cycle.distributor_name"></span>
                                    <span
                                        x-show="cycle.carried_over_from_cycle_id"
                                        class="px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300 text-[10px] font-bold tabular-nums"
                                        x-text="'مرحّل من #' + cycle.carried_over_from_cycle_id"
                                    ></span>
                                    <span
                                        x-show="cycle.pending_sync"
                                        class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-bold"
                                    >بانتظار المزامنة</span>
                                </div>
                                <div class="flex flex-wrap gap-1 mt-1" x-show="cycle.regions && cycle.regions.length > 0">
                                    <template x-for="rName in (cycle.regions || [])" :key="rName">
                                        <span class="px-1.5 py-0.5 rounded bg-[#F1F5F9] dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300 text-[10px] font-bold" x-text="rName"></span>
                                    </template>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                                    :class="cycle.status === 'open'
                                        ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                                        : 'bg-slate-100 dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300'"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="cycle.status === 'open' ? 'bg-[#10B981]' : 'bg-[#64748B]'"></span>
                                    <span x-text="cycle.status === 'open' ? 'مفتوحة' : 'مغلقة'"></span>
                                </span>
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="text-[#1C2434] dark:text-slate-200 font-semibold tabular-nums" x-text="formatDateTime(cycle.opened_at)"></div>
                                <div class="mt-0.5 flex items-center gap-1.5 text-[11px] font-bold tabular-nums">
                                    <span
                                        class="w-1.5 h-1.5 rounded-full"
                                        :class="cycle.severity === 'danger' ? 'bg-[#E11D48]' : (cycle.severity === 'warning' ? 'bg-[#D97706]' : 'bg-[#10B981]')"
                                    ></span>
                                    <span
                                        :class="cycle.severity === 'danger' ? 'text-[#E11D48] dark:text-rose-400' : (cycle.severity === 'warning' ? 'text-[#D97706] dark:text-amber-300' : 'text-[#64748B] dark:text-[#94A3B8]')"
                                        x-text="formatCycleDuration(cycle)"
                                    ></span>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 text-center space-y-1">
                                <div class="font-bold text-[#1C2434] dark:text-slate-200 tabular-nums whitespace-nowrap">
                                    <span x-text="cycle.custodies_count || 0">0</span> عهدة •
                                    <span x-text="cycle.invoices_count || 0">0</span> فاتورة مبيعات
                                </div>
                                <div x-show="(cycle.unmatched_custodies_count || 0) > 0">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 text-[10px] font-extrabold tabular-nums">
                                        <span x-text="cycle.unmatched_custodies_count"></span> غير مطابقة
                                    </span>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white tabular-nums whitespace-nowrap" x-text="formatMoney(cycle.total_sales_yer) + ' ر.ي'"></td>

                            <td class="py-3.5 px-4 tabular-nums whitespace-nowrap">
                                <template x-if="cycle.cash_boxes && cycle.cash_boxes.length > 0">
                                    <div class="flex flex-col gap-1">
                                        <template x-for="cb in cycle.cash_boxes" :key="'cyb-' + cycle.id + '-' + cb.currency_code">
                                            <div class="text-[11px] font-extrabold text-[#059669] dark:text-[#10B981]">
                                                <span class="text-[#64748B] dark:text-[#94A3B8]" dir="ltr" x-text="cb.currency_code + ':'"></span>
                                                <span x-text="formatMoney(cb.expected_amount) + ' ' + currencySymbol(cb.currency_code)"></span>
                                                <span x-show="cycle.status === 'closed'" class="text-[10px] text-[#1C2434] dark:text-slate-300" x-text="'(سُلّم: ' + formatMoney(cb.delivered_amount) + ')'"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                <div x-show="!cycle.cash_boxes || cycle.cash_boxes.length === 0" class="font-extrabold text-[#059669] dark:text-[#10B981]" x-text="formatMoney(cycle.expected_cash_yer) + ' ر.ي'"></div>
                                <template x-if="cycle.status === 'closed'">
                                    <div class="text-[10.5px] font-bold mt-0.5"
                                        :class="Number(cycle.cash_variance_yer || 0) < 0
                                            ? 'text-[#E11D48] dark:text-rose-400'
                                            : (Number(cycle.cash_variance_yer || 0) > 0 ? 'text-[#D97706] dark:text-amber-300' : 'text-[#64748B] dark:text-[#94A3B8]')"
                                    >
                                        <span x-show="!cycle.cash_boxes || cycle.cash_boxes.length === 0">المُسلّم: <span x-text="formatMoney(cycle.actual_cash_yer)"></span></span>
                                        <span x-show="Number(cycle.cash_variance_yer || 0) !== 0" x-text="' (' + (Number(cycle.cash_variance_yer) < 0 ? 'عجز ' : 'زيادة ') + formatMoney(Math.abs(Number(cycle.cash_variance_yer))) + ')'"></span>
                                    </div>
                                    <div x-show="cycle.remaining_stock_action && cycle.remaining_stock_action !== 'none'" class="mt-0.5">
                                        <span
                                            class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                                            :class="remainingStockBadgeClass(cycle)"
                                            x-text="formatRemainingStockAction(cycle)"
                                        ></span>
                                    </div>
                                    <div x-show="cycle.closed_by_name" class="text-[10.5px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-0.5" x-text="'أُغلقت بواسطة: ' + cycle.closed_by_name"></div>
                                </template>
                            </td>

                            <td class="py-3.5 px-4 text-left whitespace-nowrap">
                                <button
                                    type="button"
                                    @click="openCycleAuditModal(cycle)"
                                    :disabled="String(cycle.id).indexOf('offline_') === 0"
                                    class="admin-tap px-3 h-8 rounded-lg text-[11px] font-extrabold transition disabled:opacity-50"
                                    :class="cycle.status === 'open'
                                        ? 'bg-[#059669] hover:bg-[#047857] text-white'
                                        : 'bg-[#EFF4FB] hover:bg-[#E2E8F0] dark:bg-[#313D4A] text-[#1C2434] dark:text-white'"
                                    x-text="String(cycle.id).indexOf('offline_') === 0 ? 'تُزامَن عند الاتصال' : (cycle.status === 'open' ? 'مراجعة / تصفية' : 'عرض الكشف')"
                                ></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Stacked Cards (<md) --}}
    <div x-show="filteredCycles.length > 0" class="md:hidden grid grid-cols-1 gap-3.5">
        <template x-for="cycle in filteredCycles" :key="'mc-' + cycle.id">
            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-1.5 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] text-[10px] font-extrabold tabular-nums" dir="ltr" x-text="'#' + cycle.id"></span>
                            <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white truncate" x-text="cycle.distributor_name"></h3>
                            <span
                                x-show="cycle.pending_sync"
                                class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-bold"
                            >بانتظار المزامنة</span>
                        </div>
                        <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] mt-0.5 tabular-nums">
                            <span x-text="formatDateTime(cycle.opened_at)"></span> •
                            <span x-text="formatCycleDuration(cycle)"></span>
                        </div>
                    </div>

                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0"
                        :class="cycle.status === 'open'
                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                            : 'bg-slate-100 dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300'"
                        x-text="cycle.status === 'open' ? 'مفتوحة' : 'مغلقة'"
                    ></span>
                </div>

                <div x-show="(cycle.unmatched_custodies_count || 0) > 0" class="px-2.5 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 text-[11px] font-extrabold tabular-nums">
                    تنبيه: توجد <span x-text="cycle.unmatched_custodies_count"></span> عهدة غير مطابقة في هذه الدورة
                </div>

                <div class="grid grid-cols-2 gap-2 rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] p-2.5 text-[11px] tabular-nums">
                    <div>
                        <div class="text-[#64748B] dark:text-[#94A3B8]">إجمالي المبيعات</div>
                        <div class="font-extrabold text-[#1C2434] dark:text-white" x-text="formatMoney(cycle.total_sales_yer) + ' ر.ي'"></div>
                    </div>
                    <div>
                        <div class="text-[#64748B] dark:text-[#94A3B8]">الكاش المتوقع</div>
                        <template x-if="cycle.cash_boxes && cycle.cash_boxes.length > 0">
                            <div class="space-y-0.5 mt-0.5">
                                <template x-for="cb in cycle.cash_boxes" :key="'cybm-' + cycle.id + '-' + cb.currency_code">
                                    <div class="font-extrabold text-[#059669] dark:text-[#10B981]">
                                        <span dir="ltr" x-text="cb.currency_code + ':'"></span>
                                        <span x-text="formatMoney(cb.expected_amount) + ' ' + currencySymbol(cb.currency_code)"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <div x-show="!cycle.cash_boxes || cycle.cash_boxes.length === 0" class="font-extrabold text-[#059669] dark:text-[#10B981]" x-text="formatMoney(cycle.expected_cash_yer) + ' ر.ي'"></div>
                    </div>
                    <div>
                        <div class="text-[#64748B] dark:text-[#94A3B8]">العُهد وفواتير المبيعات</div>
                        <div class="font-bold text-[#1C2434] dark:text-slate-200">
                            <span x-text="cycle.custodies_count || 0">0</span> عهدة • <span x-text="cycle.invoices_count || 0">0</span> فاتورة مبيعات
                        </div>
                    </div>
                    <div x-show="cycle.status === 'closed'">
                        <div class="text-[#64748B] dark:text-[#94A3B8]">المُسلّم / الفارق</div>
                        <div class="font-bold text-[#1C2434] dark:text-slate-200" x-text="formatMoney(cycle.actual_cash_yer) + ' ر.ي'"></div>
                        <div x-show="cycle.closed_by_name" class="text-[10px] text-[#64748B] dark:text-[#94A3B8] mt-0.5" x-text="'أُغلقت بواسطة: ' + cycle.closed_by_name"></div>
                    </div>
                </div>

                <button
                    type="button"
                    @click="openCycleAuditModal(cycle)"
                    :disabled="String(cycle.id).indexOf('offline_') === 0"
                    class="admin-tap w-full h-9 rounded-lg text-xs font-extrabold disabled:opacity-50"
                    :class="cycle.status === 'open'
                        ? 'bg-[#059669] text-white'
                        : 'bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white'"
                    x-text="String(cycle.id).indexOf('offline_') === 0 ? 'تُزامَن عند الاتصال' : (cycle.status === 'open' ? 'مراجعة / تصفية' : 'عرض الكشف')"
                ></button>
            </div>
        </template>
    </div>
</section>
