<section x-cloak x-show="activeTab === 'customer-profile'" class="space-y-5">
    {{-- Top Navigation Breadcrumb + Quick Actions --}}
    <div class="flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-2.5 flex-wrap">
            <button
                type="button"
                @click="backFromCustomerProfile()"
                class="admin-tap inline-flex items-center gap-2 px-3.5 h-10 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-extrabold text-[#1C2434] dark:text-white hover:bg-[#F7F9FC] dark:hover:bg-[#313D4A] transition shadow-2xs"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6" />
                </svg>
                <span x-text="customerReturnTab === 'distributor-profile' ? 'العودة إلى ملف الموزع' : 'العودة إلى البقالات'"></span>
            </button>

            <div class="hidden sm:flex items-center gap-1.5 text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                <button type="button" @click="selectTab('customers')" class="hover:text-[#059669] dark:hover:text-[#10B981]">البقالات والمديونيات</button>
                <span>/</span>
                <span class="text-[#1C2434] dark:text-white font-extrabold truncate max-w-[220px]" x-text="statementCustomer ? ('كشف حساب: ' + statementCustomer.name) : 'كشف حساب البقالة'"></span>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <button
                type="button"
                @click="loadCustomerStatement()"
                :disabled="!isOnline || statementLoading"
                class="admin-tap h-10 px-3 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] text-[#1C2434] dark:text-white text-xs font-extrabold inline-flex items-center gap-1.5 disabled:opacity-50"
            >
                <svg class="w-4 h-4" :class="statementLoading ? 'animate-spin' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>تحديث</span>
            </button>

            <button
                type="button"
                x-show="statementCustomer && !statementCustomer.pending_sync"
                @click="openCustomerAccountModal(statementCustomer)"
                class="admin-tap h-10 px-3.5 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-200/70 dark:border-indigo-500/30 text-[#3C50E0] dark:text-indigo-300 text-xs font-extrabold"
            >+ فتح دفتر عملة إضافية</button>

            <button
                type="button"
                x-show="statementCustomer && !statementCustomer.pending_sync"
                @click="openOfficePaymentModal(statementCustomer)"
                class="admin-tap h-10 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold shadow-xs"
            >تسديد مباشر</button>

            <button
                type="button"
                x-show="statementCustomer"
                @click="openEditCustomerModal(statementCustomer)"
                class="admin-tap h-10 px-3.5 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] text-[#1C2434] dark:text-white text-xs font-extrabold"
            >تعديل البيانات</button>

            <button
                type="button"
                @click="exportCustomerStatementCsv()"
                class="admin-tap h-10 px-3.5 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] hover:border-[#059669] text-[#1C2434] dark:text-slate-200 text-xs font-extrabold inline-flex items-center gap-1.5"
            >
                <svg class="w-4 h-4 text-[#059669] dark:text-[#10B981]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" />
                </svg>
                <span>تصدير CSV</span>
            </button>

            <button
                type="button"
                @click="triggerAdminPrint('statement', { customer: statementCustomer, summary: statementData ? statementData.summary : {}, entries: statementData ? (statementData.ledger || statementData.entries) : [], filters: statementFilters })"
                class="admin-tap h-10 px-4 rounded-xl bg-[#1C2434] hover:bg-[#333A48] dark:bg-[#333A48] text-white text-xs font-extrabold inline-flex items-center gap-2 shadow-xs"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                </svg>
                <span>طباعة كشف الحساب (A4)</span>
            </button>
        </div>
    </div>

    {{-- Executive Store Profile Header Card --}}
    <div x-show="statementCustomer !== null" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5 min-w-0">
                <span class="w-14 h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200/70 dark:border-emerald-500/30 text-[#059669] dark:text-[#10B981] font-extrabold text-xl flex items-center justify-center shrink-0" x-text="statementCustomer && statementCustomer.name ? statementCustomer.name.charAt(0) : 'ب'"></span>

                <div class="min-w-0 space-y-1.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-lg font-extrabold text-[#1C2434] dark:text-white truncate" x-text="statementCustomer ? statementCustomer.name : ''"></h2>
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                            :class="statementCustomer && statementCustomer.is_active !== false
                                ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                                : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="statementCustomer && statementCustomer.is_active !== false ? 'bg-[#10B981]' : 'bg-[#E11D48]'"></span>
                            <span x-text="statementCustomer && statementCustomer.is_active !== false ? 'مفعّلة' : 'معطّلة'"></span>
                        </span>
                        <span
                            x-show="statementCustomer && (statementCustomer.region_name || statementCustomer.region)"
                            class="px-2.5 py-0.5 rounded-md bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200 text-[11px] font-bold"
                            x-text="statementCustomer ? (statementCustomer.region_name || statementCustomer.region) : ''"
                        ></span>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold text-[#64748B] dark:text-[#94A3B8] tabular-nums">
                        <span x-show="statementCustomer && (statementCustomer.phone_local || statementCustomer.phone)" dir="ltr" x-text="statementCustomer.phone_local || statementCustomer.phone"></span>
                        <span x-show="statementCustomer && statementCustomer.address">• <span x-text="statementCustomer.address"></span></span>
                        <span x-show="statementCustomer && statementCustomer.created_at">
                            • تاريخ التسجيل: <strong class="text-[#1C2434] dark:text-slate-200" x-text="formatDateTime(statementCustomer.created_at)"></strong>
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <template x-if="customerCurrencyBadges(statementCustomer).length === 0">
                    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-extrabold bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]">خالص</span>
                </template>
                <template x-for="badge in customerCurrencyBadges(statementCustomer)" :key="'cpb-' + badge.id">
                    <span
                        class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-extrabold tabular-nums"
                        :class="badge.status === 'debt'
                            ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'
                            : 'bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300'"
                        x-text="badge.text"
                    ></span>
                </template>

                <button
                    type="button"
                    x-show="statementCustomer"
                    @click="submitToggleCustomer(statementCustomer)"
                    class="admin-tap h-9 px-3 rounded-xl text-xs font-bold border"
                    :class="statementCustomer && statementCustomer.is_active !== false
                        ? 'border-rose-200 dark:border-rose-500/30 text-[#E11D48] dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/10'
                        : 'border-emerald-200 dark:border-emerald-500/30 text-[#059669] dark:text-[#10B981] hover:bg-emerald-50 dark:hover:bg-emerald-500/10'"
                    x-text="statementCustomer && statementCustomer.is_active !== false ? 'تعطيل الحساب' : 'تفعيل الحساب'"
                ></button>
            </div>
        </div>

        <div x-show="statementLoading" class="rounded-xl bg-[#F7F9FC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-2.5 text-xs font-bold text-[#64748B] dark:text-[#94A3B8] flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[#10B981] animate-ping"></span>
            <span>جاري جلب السجل المحاسبي الكامل للبقالة منذ التسجيل...</span>
        </div>

        <div x-show="statementOfflineMode && !statementLoading" class="rounded-xl bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/30 px-4 py-2.5 text-xs font-bold text-[#D97706] dark:text-amber-300">
            وضع الأوفلاين: يتم عرض الحركات المخزنة محلياً في آخر مزامنة.
        </div>
    </div>

    {{-- Currency Accounts Switcher Bar --}}
    <div x-show="statementCustomer !== null && statementVisibleAccountTabs.length > 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2.5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-center justify-between gap-2 flex-wrap">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <template x-for="acc in statementVisibleAccountTabs" :key="'acc-tab-' + (acc.id || acc.currency_code)">
                <button
                    type="button"
                    @click="selectStatementAccount(acc)"
                    class="admin-tap px-3.5 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition inline-flex items-center gap-2 tabular-nums border"
                    :class="(statementFilters.currency_code || (statementData && statementData.summary && statementData.summary.currency_code)) === String(acc.currency_code).toUpperCase()
                        ? 'bg-[#1C2434] text-white border-[#1C2434] dark:bg-[#333A48]'
                        : 'bg-[#F8FAFC] dark:bg-[#1A222C] text-[#1C2434] dark:text-slate-200 border-[#E2E8F0] dark:border-[#2E3A47] hover:border-[#059669]'"
                >
                    <span x-text="acc.currency_code === 'SAR' ? 'دفتر السعودي (SAR)' : (acc.currency_code === 'YER' ? 'دفتر اليمني (YER)' : ('دفتر ' + acc.currency_code))"></span>
                    <span
                        class="px-1.5 py-0.5 rounded text-[10px] font-extrabold"
                        :class="Number(acc.current_balance) > 0.009 ? 'bg-rose-500/20 text-rose-300' : 'bg-emerald-500/20 text-emerald-300'"
                        x-text="Math.abs(Number(acc.current_balance || 0)) > 0.009 ? (formatMoney(Math.abs(Number(acc.current_balance))) + ' ' + currencySymbol(acc.currency_code)) : 'خالص'"
                    ></span>
                </button>
            </template>
        </div>

        <button
            type="button"
            x-show="statementCustomer && !statementCustomer.pending_sync"
            @click="openCustomerAccountModal(statementCustomer)"
            class="admin-tap px-3 h-9 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300 text-xs font-extrabold whitespace-nowrap"
        >+ فتح دفتر عملة</button>
    </div>

    {{-- 5-Card Executive KPI Strip --}}
    <div x-show="statementData !== null" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3.5 tabular-nums">
        <div class="col-span-2 sm:col-span-1 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">
                الرصيد النهائي (<span x-text="(statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'SAR'"></span>)
            </div>
            <div class="mt-2">
                <span
                    class="inline-flex px-2.5 py-1 rounded-full text-xs font-extrabold"
                    :class="formatBalanceBadgeClass(statementData && statementData.summary ? statementData.summary.current_balance : 0)"
                    x-text="formatBalanceLabel(statementData && statementData.summary ? statementData.summary.current_balance : 0, (statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER')"
                ></span>
            </div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">إجمالي المشتريات (عليه)</div>
            <div class="text-lg font-extrabold text-[#E11D48] dark:text-rose-400 mt-1" x-text="formatMoney(statementData && statementData.summary ? statementData.summary.total_debit : 0) + ' ' + currencySymbol((statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER')"></div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">إجمالي المدفوعات (له)</div>
            <div class="text-lg font-extrabold text-[#059669] dark:text-[#10B981] mt-1" x-text="formatMoney(statementData && statementData.summary ? statementData.summary.total_credit : 0) + ' ' + currencySymbol((statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER')"></div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">عدد فواتير المبيعات</div>
            <div class="text-lg font-extrabold text-[#1C2434] dark:text-white mt-1" x-text="statementCustomerInvoices.length">0</div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8]">عدد سندات القبض</div>
            <div class="text-lg font-extrabold text-[#3C50E0] dark:text-indigo-400 mt-1" x-text="statementCustomerPayments.length">0</div>
        </div>
    </div>

    {{-- Full-Width Sub-Tabs --}}
    <div x-show="statementData !== null" class="space-y-4">
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <button
                type="button"
                @click="customerProfileTab = 'ledger'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="customerProfileTab === 'ledger' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >كشف الحساب الكامل (منذ التسجيل)</button>

            <button
                type="button"
                @click="customerProfileTab = 'invoices'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="customerProfileTab === 'invoices' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >فواتير المبيعات (<span x-text="statementCustomerInvoices.length">0</span>)</button>

            <button
                type="button"
                @click="customerProfileTab = 'payments'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="customerProfileTab === 'payments' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >سندات القبض والتسديدات (<span x-text="statementCustomerPayments.length">0</span>)</button>

            <button
                type="button"
                @click="customerProfileTab = 'returns'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="customerProfileTab === 'returns' ? 'bg-[#D97706] text-white' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >المرتجعات (<span x-text="statementCustomerReturns.length">0</span>)</button>
        </div>

        {{-- Sub-Tab 1: Complete Chronological Lifetime Ledger --}}
        <div x-show="customerProfileTab === 'ledger'" class="space-y-4">
            {{-- Filter Strip --}}
            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <select
                        x-model="statementFilters.type"
                        @change="loadCustomerStatement()"
                        class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                    >
                        <option value="">جميع الحركات</option>
                        <option value="invoice">فواتير المبيعات فقط</option>
                        <option value="payment">سندات القبض فقط</option>
                        <option value="return">المرتجعات فقط</option>
                        <option value="opening_balance">رصيد افتتاحي فقط</option>
                    </select>

                    <div class="flex items-center gap-1.5 text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                        <span>من</span>
                        <input
                            type="date"
                            x-model="statementFilters.from_date"
                            @change="loadCustomerStatement()"
                            class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>

                    <div class="flex items-center gap-1.5 text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                        <span>إلى</span>
                        <input
                            type="date"
                            x-model="statementFilters.to_date"
                            @change="loadCustomerStatement()"
                            class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold tabular-nums text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                        >
                    </div>
                </div>

                <button
                    type="button"
                    x-show="statementFilters.type !== '' || statementFilters.from_date !== '' || statementFilters.to_date !== ''"
                    @click="resetCustomerStatementFilters()"
                    class="admin-tap h-10 px-3.5 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] text-[#059669] dark:text-[#10B981] text-xs font-extrabold"
                >عرض السجل الكامل منذ التسجيل</button>
            </div>

            {{-- Period Opening Balance Banner (shown when date-filtered) --}}
            <div
                x-show="statementFilters.from_date !== '' && statementData && statementData.summary"
                class="rounded-xl bg-indigo-50/80 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 px-4 py-3 flex items-center justify-between gap-2 text-xs tabular-nums"
            >
                <span class="font-extrabold text-[#3C50E0] dark:text-indigo-300">الرصيد الافتتاحي قبل الفترة المحددة</span>
                <span
                    class="font-extrabold px-2.5 py-1 rounded-full"
                    :class="formatBalanceBadgeClass(statementData && statementData.summary ? statementData.summary.opening_balance : 0)"
                    x-text="formatBalanceLabel(statementData && statementData.summary ? statementData.summary.opening_balance : 0, (statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER')"
                ></span>
            </div>

            <div x-show="statementLedgerEntries.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                لا توجد حركات مسجلة ضمن معايير البحث المحددة.
            </div>

            {{-- Desktop Full Ledger Table (md+) --}}
            <div x-show="statementLedgerEntries.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-xs">
                        <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                            <tr>
                                <th class="py-3.5 px-4 font-bold">التاريخ والوقت</th>
                                <th class="py-3.5 px-4 font-bold">الحركة والمرجع</th>
                                <th class="py-3.5 px-4 font-bold">البيان والمنفذ</th>
                                <th class="py-3.5 px-4 font-bold text-center">عليه (<span x-text="currencySymbol((statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER')"></span>)</th>
                                <th class="py-3.5 px-4 font-bold text-center">له (<span x-text="currencySymbol((statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER')"></span>)</th>
                                <th class="py-3.5 px-4 font-bold text-left">الرصيد بعد</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                            <template x-for="entry in statementLedgerEntries" :key="'cp-led-' + entry.id">
                                <tr
                                    @click="openLedgerEntryReceiptModal(entry)"
                                    class="transition-colors"
                                    :class="(entry.entry_type === 'invoice' || entry.entry_type === 'payment') ? 'cursor-pointer hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748]' : ''"
                                >
                                    <td class="py-3.5 px-4 text-[#64748B] dark:text-[#94A3B8] whitespace-nowrap" x-text="formatDateTime(entry.device_created_at || entry.created_at)"></td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span
                                            class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-extrabold"
                                            :class="entry.entry_type === 'opening_balance'
                                                ? 'bg-slate-100 dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200'
                                                : (entry.entry_type === 'return'
                                                    ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300'
                                                    : (entry.entry_type === 'payment' || Number(entry.credit) > 0
                                                        ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                                                        : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'))"
                                            x-text="entry.entry_type === 'invoice' ? 'فاتورة مبيعات' : (entry.entry_type === 'return' ? 'مرتجع مبيعات' : (entry.type_label || 'حركة مالية'))"
                                        ></span>
                                        <span x-show="entry.reference_number" class="mr-1.5 px-2 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] text-[10.5px] font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="entry.reference_number"></span>
                                        <template x-if="entry.entry_type === 'return' && entry.sales_return">
                                            <span class="mr-1 inline-flex items-center gap-1">
                                                <span x-show="entry.sales_return.invoice_number" class="px-1.5 py-0.5 rounded bg-amber-50/70 dark:bg-amber-500/10 text-[10px] font-bold text-[#D97706] dark:text-amber-300" dir="ltr" x-text="'فاتورة ' + entry.sales_return.invoice_number"></span>
                                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold" :class="formatReturnSettlementBadgeClass(entry.sales_return.settlement_type)" x-text="formatReturnSettlementLabel(entry.sales_return.settlement_type)"></span>
                                            </span>
                                        </template>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-[#1C2434] dark:text-white" x-text="entry.description || entry.note || '—'"></div>
                                        <div x-show="entry.entry_type === 'return' && entry.sales_return && entry.sales_return.items && entry.sales_return.items.length > 0" class="text-[10.5px] font-semibold text-[#D97706] dark:text-amber-300 mt-0.5" x-text="'الأصناف: ' + formatReturnItemsSummary(entry.sales_return)"></div>
                                        <div x-show="entry.receipt_summary && entry.receipt_summary !== entry.description" class="text-[10.5px] font-extrabold text-[#059669] dark:text-[#10B981] mt-0.5" x-text="entry.receipt_summary"></div>
                                        <div x-show="entry.actor_name" class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8] mt-0.5" x-text="'بواسطة: ' + entry.actor_name"></div>
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-extrabold text-[#E11D48] dark:text-rose-400" x-text="Number(entry.debit) > 0 ? formatMoney(entry.debit) : '—'"></td>
                                    <td class="py-3.5 px-4 text-center font-extrabold text-[#059669] dark:text-[#10B981]">
                                        <span x-text="Number(entry.credit) > 0 ? formatMoney(entry.credit) : '—'"></span>
                                        <div x-show="entry.currency_code && entry.currency_code !== ((statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER') && Number(entry.credit) > 0" class="text-[10px] font-bold text-[#64748B] dark:text-[#94A3B8]">
                                            <span x-text="formatMoney(entry.amount_original)"></span> <span dir="ltr" x-text="entry.currency_code"></span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-left font-extrabold text-[#1C2434] dark:text-white whitespace-nowrap" x-text="formatBalanceLabel(entry.balance_after, (statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER')"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Mobile Full Ledger Cards (<md) --}}
            <div x-show="statementLedgerEntries.length > 0" class="md:hidden space-y-2.5">
                <template x-for="entry in statementLedgerEntries" :key="'cp-ledm-' + entry.id">
                    <div
                        @click="openLedgerEntryReceiptModal(entry)"
                        class="jawas-ledger-card rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-white dark:bg-[#24303F] p-3.5 transition-colors flex flex-col gap-2"
                        :class="[
                            entry.entry_type === 'opening_balance'
                                ? 'jawas-ledger-opening'
                                : (entry.entry_type === 'return'
                                    ? 'jawas-ledger-return'
                                    : (entry.entry_type === 'payment' || Number(entry.credit) > 0 ? 'jawas-ledger-payment' : 'jawas-ledger-invoice')),
                            (entry.entry_type === 'invoice' || entry.entry_type === 'payment') ? 'cursor-pointer' : ''
                        ]"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="space-y-0.5 min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span
                                        class="text-xs font-extrabold"
                                        :class="entry.entry_type === 'return' ? 'text-[#D97706] dark:text-amber-300' : 'text-[#1C2434] dark:text-white'"
                                        x-text="entry.entry_type === 'invoice' ? 'فاتورة مبيعات' : (entry.entry_type === 'return' ? 'مرتجع مبيعات' : (entry.type_label || 'حركة مالية'))"
                                    ></span>
                                    <span x-show="entry.reference_number" class="px-2 py-0.5 rounded bg-[#F1F5F9] dark:bg-[#313D4A] text-[10px] font-bold tabular-nums text-[#1C2434] dark:text-slate-200" dir="ltr" x-text="entry.reference_number"></span>
                                    <template x-if="entry.entry_type === 'return' && entry.sales_return">
                                        <span class="inline-flex items-center gap-1">
                                            <span x-show="entry.sales_return.invoice_number" class="px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-500/15 text-[10px] font-bold text-[#D97706] dark:text-amber-300" dir="ltr" x-text="entry.sales_return.invoice_number"></span>
                                            <span class="px-1.5 py-0.5 rounded-full text-[9.5px] font-extrabold" :class="formatReturnSettlementBadgeClass(entry.sales_return.settlement_type)" x-text="formatReturnSettlementLabel(entry.sales_return.settlement_type)"></span>
                                        </span>
                                    </template>
                                </div>
                                <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums" x-text="formatDateTime(entry.device_created_at || entry.created_at)"></div>
                            </div>
                            <div class="text-left shrink-0 tabular-nums">
                                <div class="text-xs font-extrabold" :class="Number(entry.debit) > 0 ? 'text-[#E11D48] dark:text-rose-400' : (entry.entry_type === 'return' ? 'text-[#D97706] dark:text-amber-300' : 'text-[#059669] dark:text-[#10B981]')" x-text="Number(entry.debit) > 0 ? ('عليه ' + formatMoney(entry.debit) + ' ' + currencySymbol((statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER')) : ('له ' + formatMoney(entry.credit) + ' ' + currencySymbol((statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER'))"></div>
                                <div class="text-[10.5px] font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="'الرصيد: ' + formatBalanceLabel(entry.balance_after, (statementData && statementData.summary && statementData.summary.currency_code) || statementFilters.currency_code || 'YER')"></div>
                            </div>
                        </div>
                        <div x-show="entry.entry_type === 'return' && entry.sales_return && entry.sales_return.items && entry.sales_return.items.length > 0" class="text-[11px] font-semibold text-[#D97706] dark:text-amber-300" x-text="'الأصناف: ' + formatReturnItemsSummary(entry.sales_return)"></div>
                        <div x-show="entry.receipt_summary && entry.receipt_summary !== entry.description" class="text-[11px] font-extrabold text-[#059669] dark:text-[#10B981]" x-text="entry.receipt_summary"></div>
                        <div x-show="entry.description || entry.actor_name" class="text-[11px] text-[#64748B] dark:text-[#94A3B8]">
                            <span x-text="entry.description || ''"></span>
                            <span x-show="entry.actor_name" class="font-bold text-[#1C2434] dark:text-slate-300" x-text="' • ' + entry.actor_name"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Sub-Tab 2: Complete Lifetime Sales Invoices --}}
        <div x-show="customerProfileTab === 'invoices'" class="space-y-3">
            <div x-show="statementCustomerInvoices.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                لا توجد فواتير مبيعات مسجلة لهذه البقالة حتى الآن.
            </div>

            {{-- Desktop Table --}}
            <div x-show="statementCustomerInvoices.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <table class="w-full text-right text-xs">
                    <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                        <tr>
                            <th class="py-3.5 px-4 font-bold">رقم الفاتورة</th>
                            <th class="py-3.5 px-4 font-bold">الموزع</th>
                            <th class="py-3.5 px-4 font-bold text-center">الأصناف</th>
                            <th class="py-3.5 px-4 font-bold text-center">طريقة الدفع</th>
                            <th class="py-3.5 px-4 font-bold">الإجمالي</th>
                            <th class="py-3.5 px-4 font-bold">المدفوع / المتبقي</th>
                            <th class="py-3.5 px-4 font-bold">التاريخ</th>
                            <th class="py-3.5 px-4 font-bold text-left">الإجراء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                        <template x-for="inv in statementCustomerInvoices" :key="'cp-inv-' + inv.id">
                            <tr @click="openArchiveInvoiceModal(inv)" class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] cursor-pointer transition-colors">
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white whitespace-nowrap" dir="ltr" x-text="inv.invoice_number"></td>
                                <td class="py-3.5 px-4 font-bold text-[#1C2434] dark:text-slate-200" x-text="inv.distributor_name || '—'"></td>
                                <td class="py-3.5 px-4 text-center font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="(inv.items_count || (inv.items ? inv.items.length : 0)) + ' أصناف'"></td>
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
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="text-[#059669] dark:text-[#10B981] font-bold" x-text="formatMoney(inv.paid_amount_original != null ? inv.paid_amount_original : inv.paid_amount)"></span>
                                    <span class="text-[#64748B] mx-1">/</span>
                                    <span class="text-[#E11D48] dark:text-rose-400 font-bold" x-text="formatMoney(inv.remaining_amount_original != null ? inv.remaining_amount_original : inv.remaining_amount)"></span>
                                </td>
                                <td class="py-3.5 px-4 text-[#64748B] dark:text-[#94A3B8] whitespace-nowrap" x-text="formatDateTime(inv.issued_at || inv.created_at)"></td>
                                <td class="py-3.5 px-4 text-left">
                                    <span class="px-3 py-1 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-[11px] font-bold">معاينة وطباعة</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div x-show="statementCustomerInvoices.length > 0" class="md:hidden grid grid-cols-1 gap-3">
                <template x-for="inv in statementCustomerInvoices" :key="'cp-invm-' + inv.id">
                    <div @click="openArchiveInvoiceModal(inv)" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-2 text-xs cursor-pointer tabular-nums">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="inv.invoice_number"></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold" :class="inv.payment_type === 'cash' ? 'bg-emerald-50 text-[#059669]' : (inv.payment_type === 'partial' ? 'bg-amber-50 text-[#D97706]' : 'bg-rose-50 text-[#E11D48]')" x-text="inv.payment_type === 'cash' ? 'نقدي' : (inv.payment_type === 'partial' ? 'جزئي' : 'آجل')"></span>
                        </div>
                        <div class="font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="(inv.distributor_name || '—') + ' • ' + (inv.items_count || 0) + ' أصناف'"></div>
                        <div class="flex items-center justify-between text-[11px] pt-1 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                            <span class="text-[#64748B] dark:text-[#94A3B8]" x-text="formatDateTime(inv.issued_at || inv.created_at)"></span>
                            <span class="font-extrabold text-sm text-[#1C2434] dark:text-white" x-text="formatMoney(inv.grand_total_original != null ? inv.grand_total_original : inv.total_amount) + ' ' + currencySymbol(inv.account_currency_code || inv.currency_code || 'SAR')"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Sub-Tab 3: Complete Lifetime Payment Receipts --}}
        <div x-show="customerProfileTab === 'payments'" class="space-y-3">
            <div x-show="statementCustomerPayments.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                لا توجد سندات قبض أو تسديدات مسجلة لهذه البقالة حتى الآن.
            </div>

            {{-- Desktop Table --}}
            <div x-show="statementCustomerPayments.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <table class="w-full text-right text-xs">
                    <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                        <tr>
                            <th class="py-3.5 px-4 font-bold">رقم السند</th>
                            <th class="py-3.5 px-4 font-bold">جهة التحصيل</th>
                            <th class="py-3.5 px-4 font-bold">المبلغ المستلم</th>
                            <th class="py-3.5 px-4 font-bold">سعر الصرف</th>
                            <th class="py-3.5 px-4 font-bold">المقيّد بالحساب</th>
                            <th class="py-3.5 px-4 font-bold">ملاحظات</th>
                            <th class="py-3.5 px-4 font-bold">التاريخ</th>
                            <th class="py-3.5 px-4 font-bold text-left">الإجراء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                        <template x-for="pay in statementCustomerPayments" :key="'cp-pay-' + pay.id">
                            <tr @click="openArchivePaymentModal(pay)" class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] cursor-pointer transition-colors">
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white whitespace-nowrap" dir="ltr" x-text="pay.receipt_number"></td>
                                <td class="py-3.5 px-4">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10.5px] font-extrabold"
                                        :class="pay.is_office_payment || pay.collected_by_type === 'admin'
                                            ? 'bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300'
                                            : 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'"
                                        x-text="pay.collected_by_name || pay.distributor_name || '—'"
                                    ></span>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-[#1C2434] dark:text-slate-200 whitespace-nowrap">
                                    <span x-text="formatMoney(pay.paid_amount != null ? pay.paid_amount : pay.amount)"></span>
                                    <span dir="ltr" x-text="pay.paid_currency_code || pay.currency_code || 'YER'"></span>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="(pay.paid_currency_code || pay.currency_code) === (pay.account_currency_code || pay.currency_code) ? '1.00' : formatExchangeRate(pay.exchange_rate)"></td>
                                <td class="py-3.5 px-4 font-extrabold text-[#059669] dark:text-[#10B981] whitespace-nowrap" x-text="formatMoney(pay.account_amount != null ? pay.account_amount : pay.amount_yer) + ' ' + currencySymbol(pay.account_currency_code || pay.currency_code || 'YER')"></td>
                                <td class="py-3.5 px-4 text-[#64748B] dark:text-[#94A3B8] max-w-xs truncate" x-text="pay.receipt_summary || pay.notes || '—'"></td>
                                <td class="py-3.5 px-4 text-[#64748B] dark:text-[#94A3B8] whitespace-nowrap" x-text="formatDateTime(pay.paid_at || pay.created_at)"></td>
                                <td class="py-3.5 px-4 text-left">
                                    <span class="px-3 py-1 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-[11px] font-bold">معاينة وطباعة</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div x-show="statementCustomerPayments.length > 0" class="md:hidden grid grid-cols-1 gap-3">
                <template x-for="pay in statementCustomerPayments" :key="'cp-paym-' + pay.id">
                    <div @click="openArchivePaymentModal(pay)" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-2 text-xs cursor-pointer tabular-nums">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="pay.receipt_number"></span>
                            <span class="font-extrabold text-[#059669] dark:text-[#10B981]" x-text="formatMoney(pay.account_amount != null ? pay.account_amount : pay.amount_yer) + ' ' + currencySymbol(pay.account_currency_code || pay.currency_code || 'YER')"></span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="pay.collected_by_name || pay.distributor_name || '—'"></span>
                            <span x-show="(pay.paid_currency_code || pay.currency_code) !== (pay.account_currency_code || pay.currency_code)" class="font-bold text-[#1C2434] dark:text-slate-200" x-text="formatMoney(pay.paid_amount != null ? pay.paid_amount : pay.amount) + ' ' + (pay.paid_currency_code || pay.currency_code) + ' (صرف ' + formatExchangeRate(pay.exchange_rate) + ')'"></span>
                        </div>
                        <div x-show="pay.receipt_summary" class="text-[11px] font-bold text-[#059669] dark:text-[#10B981]" x-text="pay.receipt_summary"></div>
                        <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8]" x-text="formatDateTime(pay.paid_at || pay.created_at)"></div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Sub-Tab 4: Customer Sales Returns --}}
        <div x-show="customerProfileTab === 'returns'" class="space-y-3">
            <div x-show="statementCustomerReturns.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                لا توجد مرتجعات مبيعات مسجلة لهذه البقالة حتى الآن.
            </div>

            {{-- Summary Strip --}}
            <div x-show="statementCustomerReturns.length > 0 && statementData" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs tabular-nums">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="font-bold text-[#64748B] dark:text-[#94A3B8]">خصم مديونية: <strong class="text-[#3C50E0] dark:text-indigo-300" x-text="formatCurrencyBreakdown(statementData ? (statementData.credit_returns_by_currency || (statementData.summary && statementData.summary.credit_returns_by_currency)) : null)"></strong></span>
                    <span class="font-bold text-[#64748B] dark:text-[#94A3B8]">رد كاش: <strong class="text-[#E11D48] dark:text-rose-400" x-text="formatCurrencyBreakdown(statementData ? (statementData.cash_returns_by_currency || (statementData.summary && statementData.summary.cash_returns_by_currency)) : null)"></strong></span>
                </div>
                <span class="font-extrabold text-[#D97706] dark:text-amber-300">الإجمالي: <span x-text="formatCurrencyBreakdown(statementData ? (statementData.total_returns_by_currency || (statementData.summary && statementData.summary.total_returns_by_currency)) : null)"></span></span>
            </div>

            {{-- Desktop Table --}}
            <div x-show="statementCustomerReturns.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <table class="w-full text-right text-xs">
                    <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                        <tr>
                            <th class="py-3.5 px-4 font-bold">رقم المرتجع</th>
                            <th class="py-3.5 px-4 font-bold">الفاتورة الأصلية</th>
                            <th class="py-3.5 px-4 font-bold">الموزع</th>
                            <th class="py-3.5 px-4 font-bold text-center">التسوية</th>
                            <th class="py-3.5 px-4 font-bold">الأصناف المرتجعة</th>
                            <th class="py-3.5 px-4 font-bold">الإجمالي</th>
                            <th class="py-3.5 px-4 font-bold text-left">التاريخ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                        <template x-for="ret in statementCustomerReturns" :key="'cp-ret-' + ret.id">
                            <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white whitespace-nowrap" dir="ltr" x-text="ret.return_number"></td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] text-[10.5px] font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="ret.invoice_number || ('#' + ret.invoice_id)"></span>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-[#1C2434] dark:text-slate-200" x-text="ret.distributor_name || '—'"></td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold" :class="formatReturnSettlementBadgeClass(ret.settlement_type)" x-text="formatReturnSettlementLabel(ret.settlement_type)"></span>
                                </td>
                                <td class="py-3.5 px-4 text-[#64748B] dark:text-slate-300 max-w-xs truncate" :title="formatReturnItemsSummary(ret)" x-text="formatReturnItemsSummary(ret)"></td>
                                <td class="py-3.5 px-4 font-extrabold text-[#D97706] dark:text-amber-300 whitespace-nowrap" x-text="formatMoney(ret.total_amount) + ' ' + currencySymbol(ret.currency_code || 'SAR')"></td>
                                <td class="py-3.5 px-4 text-left text-[#64748B] dark:text-[#94A3B8] whitespace-nowrap" x-text="formatDateTime(ret.returned_at)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div x-show="statementCustomerReturns.length > 0" class="md:hidden grid grid-cols-1 gap-3">
                <template x-for="ret in statementCustomerReturns" :key="'cp-retm-' + ret.id">
                    <div class="jawas-ledger-card jawas-ledger-return rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-2 text-xs tabular-nums">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="ret.return_number"></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold" :class="formatReturnSettlementBadgeClass(ret.settlement_type)" x-text="formatReturnSettlementLabel(ret.settlement_type)"></span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="ret.distributor_name || '—'"></span>
                            <span class="px-1.5 py-0.5 rounded bg-[#EFF4FB] dark:bg-[#313D4A] font-bold text-[#1C2434] dark:text-white" dir="ltr" x-text="ret.invoice_number || ('#' + ret.invoice_id)"></span>
                        </div>
                        <div class="text-[11px] text-[#64748B] dark:text-slate-300" x-text="formatReturnItemsSummary(ret)"></div>
                        <div class="flex items-center justify-between text-[11px] pt-1 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                            <span class="text-[#64748B] dark:text-[#94A3B8]" x-text="formatDateTime(ret.returned_at)"></span>
                            <span class="font-extrabold text-sm text-[#D97706] dark:text-amber-300" x-text="formatMoney(ret.total_amount) + ' ' + currencySymbol(ret.currency_code || 'SAR')"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</section>
