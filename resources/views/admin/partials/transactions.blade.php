<section x-cloak x-show="activeTab === 'transactions'" class="space-y-5">
    {{-- Sub-tab Switcher & Offline Status Indicator --}}
    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-[#F1F5F9] dark:bg-[#1A222C] p-1 border border-[#E2E8F0] dark:border-[#2E3A47]">
            <button
                type="button"
                @click="switchTransactionSubTab('invoices')"
                class="px-4 h-9 rounded-lg text-xs font-extrabold transition inline-flex items-center gap-2"
                :class="txSubTab === 'invoices' ? 'bg-white dark:bg-[#24303F] text-[#059669] dark:text-[#10B981] shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>فواتير المبيعات</span>
            </button>
            <button
                type="button"
                @click="switchTransactionSubTab('payments')"
                class="px-4 h-9 rounded-lg text-xs font-extrabold transition inline-flex items-center gap-2"
                :class="txSubTab === 'payments' ? 'bg-white dark:bg-[#24303F] text-[#059669] dark:text-[#10B981] shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span>سندات القبض</span>
            </button>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <span
                x-show="!isOnline"
                class="px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/30 text-[#D97706] dark:text-amber-300 text-[11px] font-extrabold"
            >وضع الأوفلاين: عرض آخر 40 عملية محفوظة</span>

            <button
                type="button"
                @click="exportTransactionsCsv()"
                class="admin-tap h-9 px-3.5 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] hover:border-[#059669] text-[#1C2434] dark:text-slate-200 text-xs font-extrabold inline-flex items-center gap-1.5"
            >
                <svg class="w-4 h-4 text-[#059669] dark:text-[#10B981]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" />
                </svg>
                <span>تصدير Excel CSV</span>
            </button>
        </div>
    </div>

    {{-- Dynamic Summary Strip --}}
    <div x-show="txSubTab === 'invoices'" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">عدد فواتير المبيعات</div>
            <div class="text-lg font-extrabold text-[#1C2434] dark:text-white tabular-nums mt-1" x-text="displayedInvoiceSummary.count">0</div>
        </div>
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">إجمالي المبيعات (سعودي)</div>
            <div class="text-lg font-extrabold text-[#1C2434] dark:text-white tabular-nums mt-1">
                <span x-text="formatMoney(displayedInvoiceSummary.by_currency && displayedInvoiceSummary.by_currency.SAR ? displayedInvoiceSummary.by_currency.SAR.total_sales : displayedInvoiceSummary.total_sales_yer)">0</span> <span class="text-xs font-bold">ر.س</span>
            </div>
            <div x-show="displayedInvoiceSummary.by_currency && displayedInvoiceSummary.by_currency.YER && Number(displayedInvoiceSummary.by_currency.YER.total_sales || 0) > 0" class="text-[11px] font-extrabold text-[#D97706] dark:text-amber-300 tabular-nums mt-0.5">
                + <span x-text="formatMoney(displayedInvoiceSummary.by_currency.YER.total_sales)">0</span> ر.ي
            </div>
        </div>
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">المدفوع نقداً (سعودي)</div>
            <div class="text-lg font-extrabold text-[#059669] dark:text-[#10B981] tabular-nums mt-1">
                <span x-text="formatMoney(displayedInvoiceSummary.by_currency && displayedInvoiceSummary.by_currency.SAR ? displayedInvoiceSummary.by_currency.SAR.total_paid : displayedInvoiceSummary.total_paid_yer)">0</span> <span class="text-xs font-bold">ر.س</span>
            </div>
            <div x-show="displayedInvoiceSummary.by_currency && displayedInvoiceSummary.by_currency.YER && Number(displayedInvoiceSummary.by_currency.YER.total_paid || 0) > 0" class="text-[11px] font-extrabold text-[#059669] dark:text-[#10B981] tabular-nums mt-0.5">
                + <span x-text="formatMoney(displayedInvoiceSummary.by_currency.YER.total_paid)">0</span> ر.ي
            </div>
        </div>
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">الآجل المتبقي (سعودي)</div>
            <div class="text-lg font-extrabold text-[#E11D48] dark:text-rose-400 tabular-nums mt-1">
                <span x-text="formatMoney(displayedInvoiceSummary.by_currency && displayedInvoiceSummary.by_currency.SAR ? displayedInvoiceSummary.by_currency.SAR.total_credit : displayedInvoiceSummary.total_credit_yer)">0</span> <span class="text-xs font-bold">ر.س</span>
            </div>
            <div x-show="displayedInvoiceSummary.by_currency && displayedInvoiceSummary.by_currency.YER && Number(displayedInvoiceSummary.by_currency.YER.total_credit || 0) > 0" class="text-[11px] font-extrabold text-[#D97706] dark:text-amber-300 tabular-nums mt-0.5">
                + <span x-text="formatMoney(displayedInvoiceSummary.by_currency.YER.total_credit)">0</span> ر.ي
            </div>
        </div>
    </div>

    <div x-show="txSubTab === 'payments'" class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">عدد السندات</div>
            <div class="text-lg font-extrabold text-[#1C2434] dark:text-white tabular-nums mt-1" x-text="displayedPaymentSummary.count">0</div>
        </div>
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">إجمالي التحصيل (المعادل بالر.س)</div>
            <div class="text-lg font-extrabold text-[#059669] dark:text-[#10B981] tabular-nums mt-1">
                <span x-text="formatMoney(displayedPaymentSummary.total_amount_yer)">0</span> <span class="text-xs font-bold">ر.س</span>
            </div>
        </div>
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8] mb-1.5">التوزيع حسب العملة</div>
            <div class="flex flex-wrap gap-1.5">
                <template x-for="cb in (displayedPaymentSummary.by_currency || [])" :key="cb.currency_code">
                    <span class="px-2 py-0.5 rounded-md bg-[#F1F5F9] dark:bg-[#1A222C] text-[11px] font-extrabold text-[#1C2434] dark:text-slate-200 tabular-nums">
                        <span x-text="formatMoney(cb.total_original)"></span> <span dir="ltr" x-text="cb.currency_code"></span>
                    </span>
                </template>
                <span x-show="!displayedPaymentSummary.by_currency || displayedPaymentSummary.by_currency.length === 0" class="text-xs text-[#64748B] dark:text-[#94A3B8]">—</span>
            </div>
        </div>
    </div>

    {{-- Filters Card --}}
    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6 gap-2.5">
            <div class="sm:col-span-2 relative">
                <span class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-[#64748B] dark:text-[#94A3B8]">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                    </svg>
                </span>
                <input
                    type="search"
                    x-model="txFilters.search"
                    @input.debounce.350ms="applyTransactionFilters(1)"
                    placeholder="بحث برقم فاتورة المبيعات / السند أو اسم البقالة..."
                    class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pr-9 pl-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                >
            </div>

            <select
                x-model="txFilters.distributor_id"
                @change="applyTransactionFilters(1)"
                class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
            >
                <option value="">كل الموزعين</option>
                <option x-show="txSubTab === 'payments'" value="office">الإدارة (تسديد مباشر)</option>
                <template x-for="d in distributors" :key="d.id">
                    <option :value="String(d.id)" x-text="d.name"></option>
                </template>
            </select>

            <select
                x-model="txFilters.region_id"
                @change="applyTransactionFilters(1)"
                class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
            >
                <option value="">كل المناطق</option>
                <template x-for="reg in regions" :key="reg.id">
                    <option :value="String(reg.id)" x-text="reg.name"></option>
                </template>
            </select>

            <select
                x-show="txSubTab === 'invoices'"
                x-model="txFilters.payment_type"
                @change="applyTransactionFilters(1)"
                class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
            >
                <option value="">كل طرق الدفع</option>
                <option value="cash">نقدي</option>
                <option value="partial">دفع جزئي</option>
                <option value="credit">آجل</option>
            </select>

            <select
                x-model="txFilters.currency_code"
                @change="applyTransactionFilters(1)"
                class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
            >
                <option value="">كل العملات</option>
                <template x-for="cur in currencies" :key="cur.code">
                    <option :value="cur.code" x-text="cur.name_ar + ' (' + cur.code + ')'"></option>
                </template>
            </select>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">من:</span>
                    <input
                        type="date"
                        x-model="txFilters.date_from"
                        @change="applyTransactionFilters(1)"
                        class="h-9 rounded-lg border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-2.5 text-xs font-bold tabular-nums text-[#1C2434] dark:text-[#F1F5F9]"
                    >
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">إلى:</span>
                    <input
                        type="date"
                        x-model="txFilters.date_to"
                        @change="applyTransactionFilters(1)"
                        class="h-9 rounded-lg border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-2.5 text-xs font-bold tabular-nums text-[#1C2434] dark:text-[#F1F5F9]"
                    >
                </div>

                <label class="inline-flex items-center gap-2 px-3 h-9 rounded-lg border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] cursor-pointer select-none">
                    <input type="checkbox" x-model="txFilters.reprinted_only" @change="applyTransactionFilters(1)" class="w-4 h-4 rounded text-[#E11D48]">
                    <span class="text-xs font-bold text-[#1C2434] dark:text-slate-200">المعاد طباعتها فقط</span>
                </label>
            </div>

            <button
                type="button"
                @click="resetTransactionFilters()"
                class="text-xs font-bold text-[#64748B] hover:text-[#1C2434] dark:text-[#94A3B8] dark:hover:text-white"
            >مسح الفلاتر</button>
        </div>
    </div>

    {{-- Loading State --}}
    <div x-show="txLoading" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-8 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
        جاري تحميل البيانات...
    </div>

    {{-- Invoices List --}}
    <div x-show="!txLoading && txSubTab === 'invoices'">
        <div x-show="displayedInvoices.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center space-y-2">
            <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">لا توجد فواتير مبيعات مطابقة</div>
            <p class="text-xs text-[#64748B] dark:text-[#94A3B8]">جرّب توسيع نطاق البحث أو التاريخ.</p>
        </div>

        <div x-show="displayedInvoices.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-semibold text-[#64748B] dark:text-slate-300">
                            <th class="py-3.5 px-4">رقم الفاتورة</th>
                            <th class="py-3.5 px-4">البقالة والمنطقة</th>
                            <th class="py-3.5 px-4">الموزع</th>
                            <th class="py-3.5 px-4">الدفع والطباعة</th>
                            <th class="py-3.5 px-4">الإجمالي / المتبقي</th>
                            <th class="py-3.5 px-4">التاريخ والوقت</th>
                            <th class="py-3.5 px-4 text-left">عرض</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] text-xs">
                        <template x-for="inv in displayedInvoices" :key="inv.id">
                            <tr @click="openArchiveInvoiceModal(inv)" class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] cursor-pointer transition-colors">
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white tabular-nums" dir="ltr" x-text="inv.invoice_number"></td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-[#1C2434] dark:text-white" x-text="inv.customer_name"></div>
                                    <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8]" x-text="inv.region_name || '—'"></div>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-[#1C2434] dark:text-slate-200" x-text="inv.distributor_name"></td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[10.5px] font-bold"
                                            :class="inv.payment_type === 'cash' ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]' : (inv.payment_type === 'partial' ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300' : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300')"
                                            x-text="inv.payment_type === 'cash' ? 'نقدي' : (inv.payment_type === 'partial' ? 'دفع جزئي' : 'آجل')"
                                        ></span>
                                        <span
                                            x-show="Number(inv.print_count || 0) > 1"
                                            class="px-2 py-0.5 rounded-full bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 text-[10px] font-extrabold tabular-nums"
                                            x-text="'إعادة طباعة ×' + inv.print_count"
                                        ></span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 tabular-nums">
                                    <div class="font-extrabold text-[#1C2434] dark:text-white">
                                        <span x-text="formatMoney(inv.total_amount)"></span> <span x-text="currencySymbolFor(inv.currency_code)">ر.س</span>
                                    </div>
                                    <div x-show="Number(inv.remaining_amount) > 0" class="text-[11px] font-bold text-[#E11D48] dark:text-rose-400">
                                        متبقي: <span x-text="formatMoney(inv.remaining_amount)"></span> <span x-text="currencySymbolFor(inv.currency_code)">ر.س</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums" x-text="formatDateTime(inv.issued_at)"></td>
                                <td class="py-3.5 px-4 text-left">
                                    <button type="button" @click.stop="openArchiveInvoiceModal(inv)" class="admin-tap h-8 px-3 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-[11px] font-extrabold">تفاصيل</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="displayedInvoices.length > 0" class="md:hidden space-y-3">
            <template x-for="inv in displayedInvoices" :key="inv.id">
                <div @click="openArchiveInvoiceModal(inv)" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 space-y-2 cursor-pointer">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums" dir="ltr" x-text="inv.invoice_number"></span>
                        <span class="text-xs font-extrabold text-[#059669] dark:text-[#10B981] tabular-nums" x-text="formatMoney(inv.total_amount) + ' ' + currencySymbolFor(inv.currency_code)"></span>
                    </div>
                    <div class="text-xs font-bold text-[#1C2434] dark:text-slate-200" x-text="inv.customer_name + (inv.region_name ? ' • ' + inv.region_name : '')"></div>
                    <div class="flex items-center justify-between text-[11px] text-[#64748B] dark:text-[#94A3B8]">
                        <span x-text="inv.distributor_name"></span>
                        <span class="tabular-nums" x-text="formatDateTime(inv.issued_at)"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Payments List --}}
    <div x-show="!txLoading && txSubTab === 'payments'">
        <div x-show="displayedPayments.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center space-y-2">
            <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">لا توجد سندات قبض مطابقة</div>
            <p class="text-xs text-[#64748B] dark:text-[#94A3B8]">جرّب تغيير العملة أو الموزع أو نطاق التاريخ.</p>
        </div>

        <div x-show="displayedPayments.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-semibold text-[#64748B] dark:text-slate-300">
                            <th class="py-3.5 px-4">رقم السند</th>
                            <th class="py-3.5 px-4">البقالة والمنطقة</th>
                            <th class="py-3.5 px-4">جهة التحصيل</th>
                            <th class="py-3.5 px-4">المبلغ بالعملة</th>
                            <th class="py-3.5 px-4">المبلغ المقيد في الحساب</th>
                            <th class="py-3.5 px-4">التاريخ والوقت</th>
                            <th class="py-3.5 px-4 text-left">عرض</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] text-xs">
                        <template x-for="pay in displayedPayments" :key="pay.id">
                            <tr @click="openArchivePaymentModal(pay)" class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] cursor-pointer transition-colors">
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white tabular-nums" dir="ltr" x-text="pay.receipt_number"></td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-[#1C2434] dark:text-white" x-text="pay.customer_name"></div>
                                    <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8]" x-text="pay.region_name || '—'"></div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10.5px] font-bold"
                                        :class="pay.is_office_payment ? 'bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300' : 'bg-[#F1F5F9] dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200'"
                                        x-text="pay.distributor_name"
                                    ></span>
                                </td>
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white tabular-nums">
                                    <span x-text="formatMoney(pay.amount)"></span> <span dir="ltr" x-text="pay.currency_code"></span>
                                </td>
                                <td class="py-3.5 px-4 font-extrabold text-[#059669] dark:text-[#10B981] tabular-nums">
                                    <span x-text="formatMoney(pay.target_amount != null ? pay.target_amount : (pay.amount_sar != null ? pay.amount_sar : pay.amount_yer))"></span>
                                    <span x-text="currencySymbolFor(pay.target_currency_code || 'SAR')">ر.س</span>
                                </td>
                                <td class="py-3.5 px-4 text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums" x-text="formatDateTime(pay.paid_at)"></td>
                                <td class="py-3.5 px-4 text-left">
                                    <button type="button" @click.stop="openArchivePaymentModal(pay)" class="admin-tap h-8 px-3 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-[11px] font-extrabold">تفاصيل</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="displayedPayments.length > 0" class="md:hidden space-y-3">
            <template x-for="pay in displayedPayments" :key="pay.id">
                <div @click="openArchivePaymentModal(pay)" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 space-y-2 cursor-pointer">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums" dir="ltr" x-text="pay.receipt_number"></span>
                        <span class="text-xs font-extrabold text-[#059669] dark:text-[#10B981] tabular-nums" x-text="formatMoney(pay.target_amount != null ? pay.target_amount : (pay.amount_sar != null ? pay.amount_sar : pay.amount_yer)) + ' ' + currencySymbolFor(pay.target_currency_code || 'SAR')"></span>
                    </div>
                    <div class="text-xs font-bold text-[#1C2434] dark:text-slate-200" x-text="pay.customer_name"></div>
                    <div class="flex items-center justify-between text-[11px] text-[#64748B] dark:text-[#94A3B8]">
                        <span x-text="pay.distributor_name"></span>
                        <span class="tabular-nums" x-text="formatDateTime(pay.paid_at)"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Pagination (Online Archive) --}}
    <div x-show="isOnline && txPagination.last_page > 1" class="flex items-center justify-between gap-3 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-3 text-xs font-bold">
        <div class="text-[#64748B] dark:text-[#94A3B8] tabular-nums">
            صفحة <span x-text="txPagination.current_page">1</span> من <span x-text="txPagination.last_page">1</span> (<span x-text="txPagination.total">0</span> سجل)
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                :disabled="txPagination.current_page <= 1"
                @click="applyTransactionFilters(txPagination.current_page - 1)"
                class="h-8 px-3 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white disabled:opacity-40"
            >السابق</button>
            <button
                type="button"
                :disabled="txPagination.current_page >= txPagination.last_page"
                @click="applyTransactionFilters(txPagination.current_page + 1)"
                class="h-8 px-3 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white disabled:opacity-40"
            >التالي</button>
        </div>
    </div>
</section>
