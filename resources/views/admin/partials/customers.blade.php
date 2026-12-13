<section x-cloak x-show="activeTab === 'customers'" class="space-y-5">
    {{-- Customers Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">إجمالي مديونيات البقالات (عليه)</div>
                <div class="text-lg font-extrabold text-[#E11D48] dark:text-rose-400 tabular-nums mt-0.5">
                    <span x-text="formatMoney(customerSummaryStats.total_debt_yer)">0</span>
                    <span class="text-xs font-bold">ر.ي</span>
                </div>
                <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-0.5 tabular-nums">
                    <span x-text="customerSummaryStats.indebted_customers_count">0</span> بقالة مدينة
                </div>
            </div>
            <span class="w-11 h-11 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                    <rect x="2" y="5" width="20" height="14" rx="2" />
                    <path stroke-linecap="round" d="M2 10h20" />
                </svg>
            </span>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">إجمالي الأرصدة الدائنة (له)</div>
                <div class="text-lg font-extrabold text-[#3C50E0] dark:text-indigo-400 tabular-nums mt-0.5">
                    <span x-text="formatMoney(customerSummaryStats.total_credit_yer)">0</span>
                    <span class="text-xs font-bold">ر.ي</span>
                </div>
                <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-0.5">مبالغ مدفوعة مقدماً</div>
            </div>
            <span class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8v10" />
                    <circle cx="12" cy="12" r="9" />
                </svg>
            </span>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">البقالات المطابقة للفلتر</div>
                <div class="text-lg font-extrabold text-[#1C2434] dark:text-white tabular-nums mt-0.5">
                    <span x-text="filteredCustomers.length">0</span>
                    <span class="text-xs font-semibold text-[#64748B] dark:text-[#94A3B8]">/ <span x-text="customers.length">0</span></span>
                </div>
                <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-0.5">كافة المناطق وخطوط السير</div>
            </div>
            <span class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l2-4h14l2 4M4 9v10a1 1 0 001 1h14a1 1 0 001-1V9M9 20v-6h6v6" />
                </svg>
            </span>
        </div>
    </div>

    {{-- TailAdmin Filter & Actions Toolbar --}}
    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1">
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
                        x-model="customerSearch"
                        placeholder="ابحث باسم البقالة أو رقم الهاتف أو العنوان..."
                        class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pr-9 pl-3.5 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                    >
                </div>

                <select
                    x-model="customerRegionFilter"
                    class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                >
                    <option value="">كل المناطق</option>
                    <template x-for="reg in regions" :key="reg.id">
                        <option :value="String(reg.id)" x-text="reg.name"></option>
                    </template>
                </select>
            </div>

            <div class="flex items-center justify-between lg:justify-end gap-2 flex-wrap">
                <button
                    type="button"
                    @click="exportCustomersCsv()"
                    class="admin-tap h-10 px-3.5 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] hover:border-[#059669] text-[#1C2434] dark:text-slate-200 text-xs font-extrabold inline-flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4 text-[#059669] dark:text-[#10B981]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" />
                    </svg>
                    <span>تصدير Excel CSV</span>
                </button>

                <button
                    type="button"
                    @click="openCreateCustomerModal()"
                    class="admin-tap h-10 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold shadow-xs inline-flex items-center gap-1.5 shrink-0"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                    </svg>
                    <span>إضافة بقالة جديدة</span>
                </button>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2 flex-wrap pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
            <div class="inline-flex rounded-xl bg-[#F1F5F9] dark:bg-[#1A222C] p-1 border border-[#E2E8F0] dark:border-[#2E3A47] flex-wrap">
                <button
                    type="button"
                    @click="customerBalanceFilter = 'all'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition tabular-nums"
                    :class="customerBalanceFilter === 'all' ? 'bg-white dark:bg-[#24303F] text-[#1C2434] dark:text-white shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >الكل</button>
                <button
                    type="button"
                    @click="customerBalanceFilter = 'debt'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition"
                    :class="customerBalanceFilter === 'debt' ? 'bg-white dark:bg-[#24303F] text-[#E11D48] dark:text-rose-400 shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >مدين (عليه)</button>
                <button
                    type="button"
                    @click="customerBalanceFilter = 'settled'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition"
                    :class="customerBalanceFilter === 'settled' ? 'bg-white dark:bg-[#24303F] text-[#059669] dark:text-[#10B981] shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >خالص</button>
                <button
                    type="button"
                    @click="customerBalanceFilter = 'credit'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition"
                    :class="customerBalanceFilter === 'credit' ? 'bg-white dark:bg-[#24303F] text-[#3C50E0] dark:text-indigo-400 shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >دائن (له)</button>
            </div>

            <div class="inline-flex rounded-xl bg-[#F1F5F9] dark:bg-[#1A222C] p-1 border border-[#E2E8F0] dark:border-[#2E3A47]">
                <button
                    type="button"
                    @click="customerActiveFilter = 'all'"
                    class="px-2.5 h-8 rounded-lg text-[11px] font-bold transition"
                    :class="customerActiveFilter === 'all' ? 'bg-white dark:bg-[#24303F] text-[#1C2434] dark:text-white shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >جميع الحالات</button>
                <button
                    type="button"
                    @click="customerActiveFilter = 'active'"
                    class="px-2.5 h-8 rounded-lg text-[11px] font-bold transition"
                    :class="customerActiveFilter === 'active' ? 'bg-white dark:bg-[#24303F] text-[#059669] dark:text-[#10B981] shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >المفعّلة</button>
                <button
                    type="button"
                    @click="customerActiveFilter = 'inactive'"
                    class="px-2.5 h-8 rounded-lg text-[11px] font-bold transition"
                    :class="customerActiveFilter === 'inactive' ? 'bg-white dark:bg-[#24303F] text-[#E11D48] dark:text-rose-400 shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >المعطّلة</button>
            </div>
        </div>
    </div>

    {{-- Empty State --}}
    <div x-show="filteredCustomers.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center space-y-2">
        <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">لا توجد بقالات مطابقة</div>
        <p class="text-xs text-[#64748B] dark:text-[#94A3B8]">جرّب تغيير المنطقة أو فلتر الرصيد أو إضافة بقالة جديدة.</p>
    </div>

    {{-- Desktop Table (md+) --}}
    <div x-show="filteredCustomers.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-semibold text-[#64748B] dark:text-slate-300">
                        <th class="py-3.5 px-4">البقالة والمنطقة</th>
                        <th class="py-3.5 px-4">الهاتف والعنوان</th>
                        <th class="py-3.5 px-4">الرصيد الحالي</th>
                        <th class="py-3.5 px-4 text-center">فواتير المبيعات / السندات</th>
                        <th class="py-3.5 px-4 text-center">الحالة</th>
                        <th class="py-3.5 px-4 text-left">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] text-xs">
                    <template x-for="cust in filteredCustomers" :key="cust.id">
                        <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-extrabold text-sm text-[#1C2434] dark:text-white" x-text="cust.name"></span>
                                    <span
                                        x-show="cust.pending_sync"
                                        class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-bold"
                                    >بانتظار المزامنة</span>
                                </div>
                                <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-1" x-text="cust.region_name || 'بدون منطقة'"></div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-[#1C2434] dark:text-slate-200 tabular-nums" dir="ltr" x-text="cust.phone_local || cust.phone || '—'"></div>
                                <div x-show="cust.address" class="text-[11px] text-[#64748B] dark:text-[#94A3B8] mt-0.5 truncate max-w-[200px]" x-text="cust.address"></div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <template x-if="customerCurrencyBadges(cust).length === 0">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]">خالص</span>
                                    </template>
                                    <template x-for="badge in customerCurrencyBadges(cust)" :key="'cb-' + cust.id + '-' + badge.id">
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-extrabold tabular-nums"
                                            :class="badge.status === 'debt'
                                                ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'
                                                : 'bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300'"
                                            x-text="badge.text"
                                        ></span>
                                    </template>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center tabular-nums font-bold text-[#64748B] dark:text-slate-300">
                                <span x-text="cust.invoices_count || 0">0</span> فاتورة مبيعات • <span x-text="cust.payments_count || 0">0</span> سند
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span
                                    class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold"
                                    :class="cust.is_active ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]' : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                                    x-text="cust.is_active ? 'مفعّلة' : 'معطّلة'"
                                ></span>
                            </td>
                            <td class="py-3.5 px-4 text-left">
                                <div class="inline-flex items-center gap-1.5 flex-wrap justify-end">
                                    <button
                                        type="button"
                                        x-show="!cust.pending_sync"
                                        @click="openCustomerStatementModal(cust)"
                                        class="admin-tap h-8 px-2.5 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] hover:bg-[#059669] hover:text-white text-[#1C2434] dark:text-slate-200 text-[11px] font-extrabold"
                                    >كشف حساب</button>
                                    <button
                                        type="button"
                                        x-show="!cust.pending_sync"
                                        @click="openOfficePaymentModal(cust)"
                                        class="admin-tap h-8 px-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 hover:bg-[#059669] hover:text-white text-[#059669] dark:text-[#10B981] text-[11px] font-extrabold"
                                    >تسديد مباشر</button>
                                    <button
                                        type="button"
                                        x-show="!cust.pending_sync"
                                        @click="openCustomerAccountModal(cust)"
                                        class="admin-tap h-8 px-2.5 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 hover:bg-[#3C50E0] hover:text-white text-[#3C50E0] dark:text-indigo-300 text-[11px] font-extrabold"
                                    >+ فتح دفتر</button>
                                    <button
                                        type="button"
                                        @click="openEditCustomerModal(cust)"
                                        class="admin-tap h-8 px-2.5 rounded-lg border border-[#E2E8F0] dark:border-[#2E3A47] text-[#1C2434] dark:text-slate-200 text-[11px] font-bold"
                                    >تعديل</button>
                                    <button
                                        type="button"
                                        @click="submitToggleCustomer(cust)"
                                        class="admin-tap h-8 px-2.5 rounded-lg text-[11px] font-bold"
                                        :class="cust.is_active ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300' : 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'"
                                        x-text="cust.is_active ? 'تعطيل' : 'تفعيل'"
                                    ></button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Cards (<md) --}}
    <div x-show="filteredCustomers.length > 0" class="md:hidden space-y-3">
        <template x-for="cust in filteredCustomers" :key="cust.id">
            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-extrabold text-[#1C2434] dark:text-white truncate" x-text="cust.name"></span>
                            <span
                                x-show="cust.pending_sync"
                                class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] text-[10px] font-bold"
                            >بانتظار المزامنة</span>
                        </div>
                        <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-0.5">
                            <span x-text="cust.region_name || 'بدون منطقة'"></span>
                            <span x-show="cust.phone_local"> • <span dir="ltr" class="tabular-nums" x-text="cust.phone_local"></span></span>
                        </div>
                    </div>
                    <span
                        class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                        :class="cust.is_active ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]' : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                        x-text="cust.is_active ? 'مفعّلة' : 'معطّلة'"
                    ></span>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47] flex-wrap">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <template x-if="customerCurrencyBadges(cust).length === 0">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]">خالص</span>
                        </template>
                        <template x-for="badge in customerCurrencyBadges(cust)" :key="'cbm-' + cust.id + '-' + badge.id">
                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-extrabold tabular-nums"
                                :class="badge.status === 'debt'
                                    ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'
                                    : 'bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300'"
                                x-text="badge.text"
                            ></span>
                        </template>
                    </div>
                    <span class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8] tabular-nums">
                        <span x-text="cust.invoices_count || 0">0</span> فاتورة مبيعات • <span x-text="cust.payments_count || 0">0</span> سند
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        x-show="!cust.pending_sync"
                        @click="openCustomerStatementModal(cust)"
                        class="admin-tap py-2 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-extrabold"
                    >كشف حساب</button>
                    <button
                        type="button"
                        x-show="!cust.pending_sync"
                        @click="openOfficePaymentModal(cust)"
                        class="admin-tap py-2 rounded-lg bg-[#059669] text-white text-xs font-extrabold"
                    >تسديد مباشر</button>
                    <button
                        type="button"
                        @click="openEditCustomerModal(cust)"
                        class="admin-tap py-2 rounded-lg border border-[#E2E8F0] dark:border-[#2E3A47] text-[#1C2434] dark:text-white text-xs font-bold"
                    >تعديل</button>
                    <button
                        type="button"
                        @click="submitToggleCustomer(cust)"
                        class="admin-tap py-2 rounded-lg text-xs font-bold"
                        :class="cust.is_active ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300' : 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'"
                        x-text="cust.is_active ? 'تعطيل' : 'تفعيل'"
                    ></button>
                </div>
            </div>
        </template>
    </div>
</section>
