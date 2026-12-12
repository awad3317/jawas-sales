<section x-cloak x-show="activeTab === 'distributor-profile'" class="space-y-5">
    {{-- Top Breadcrumb & Back Navigation Bar --}}
    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-3 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <button
                type="button"
                @click="selectTab('distributors')"
                class="admin-tap h-9 px-3.5 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] hover:bg-slate-200 dark:hover:bg-slate-600 text-[#1C2434] dark:text-white text-xs font-extrabold inline-flex items-center gap-1.5 shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
                <span>العودة إلى الموزعين</span>
            </button>

            <nav aria-label="مسار التنقل" class="flex items-center gap-1.5 text-xs font-bold min-w-0">
                <button
                    type="button"
                    @click="selectTab('distributors')"
                    class="text-[#64748B] dark:text-[#94A3B8] hover:text-[#059669] dark:hover:text-[#10B981] truncate"
                >الموزعون الميدانيون</button>
                <span class="text-[#64748B] dark:text-[#94A3B8]">/</span>
                <span
                    class="text-[#1C2434] dark:text-white font-extrabold truncate"
                    x-text="distributorProfileData && distributorProfileData.distributor ? distributorProfileData.distributor.name : (distributorProfileTarget ? distributorProfileTarget.name : 'ملف الموزع')"
                ></span>
            </nav>
        </div>

        <button
            type="button"
            x-show="distributorProfileTarget && isOnline"
            @click="openDistributorProfile(distributorProfileTarget)"
            :disabled="distributorProfileLoading"
            class="admin-tap h-9 px-3.5 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] text-[#1C2434] dark:text-slate-200 text-xs font-bold inline-flex items-center gap-1.5 disabled:opacity-50"
        >
            <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': distributorProfileLoading }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M23 4v6h-6M1 20v-6h6" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15" />
            </svg>
            <span>تحديث الملف</span>
        </button>
    </div>

    {{-- Loading / Offline Banners --}}
    <div x-show="distributorProfileLoading" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-3 text-xs font-bold text-[#64748B] dark:text-[#94A3B8] flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-[#10B981] animate-ping"></span>
        <span>جاري تحديث البيانات التفصيلية للموزع...</span>
    </div>

    <div x-show="distributorProfileOfflineMode && !distributorProfileLoading" class="rounded-xl bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/30 px-4 py-2.5 text-xs font-bold text-[#D97706] dark:text-amber-300">
        وضع الأوفلاين: عرض أحدث البيانات المخزنة محلياً لهذا الموزع.
    </div>

    {{-- Full-Width Executive Distributor Header Card --}}
    <div x-show="distributorProfileData !== null" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5 min-w-0">
            <span
                class="w-14 h-14 rounded-2xl bg-[#059669]/15 text-[#059669] dark:text-[#10B981] font-extrabold text-xl flex items-center justify-center shrink-0"
                x-text="distributorProfileData && distributorProfileData.distributor && distributorProfileData.distributor.name ? distributorProfileData.distributor.name.charAt(0) : 'م'"
            ></span>

            <div class="min-w-0 space-y-1.5">
                <div class="flex items-center gap-2 flex-wrap">
                    <h2
                        class="text-lg font-extrabold text-[#1C2434] dark:text-white truncate"
                        x-text="distributorProfileData && distributorProfileData.distributor ? distributorProfileData.distributor.name : ''"
                    ></h2>
                    <span
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                        :class="distributorProfileData && distributorProfileData.distributor && distributorProfileData.distributor.is_active
                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                            : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                    >
                        <span class="w-1.5 h-1.5 rounded-full" :class="distributorProfileData && distributorProfileData.distributor && distributorProfileData.distributor.is_active ? 'bg-[#10B981]' : 'bg-[#E11D48]'"></span>
                        <span x-text="distributorProfileData && distributorProfileData.distributor && distributorProfileData.distributor.is_active ? 'نشط' : 'موقوف'"></span>
                    </span>
                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                        :class="distributorProfileData && distributorProfileData.distributor && distributorProfileData.distributor.has_device_lock
                            ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300'
                            : 'bg-[#F1F5F9] dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8]'"
                        x-text="distributorProfileData && distributorProfileData.distributor && distributorProfileData.distributor.has_device_lock ? 'مرتبط بجهاز' : 'غير مرتبط بجهاز'"
                    ></span>
                </div>

                <div class="flex items-center gap-2 flex-wrap text-xs font-semibold text-[#64748B] dark:text-[#94A3B8] tabular-nums">
                    <span dir="ltr" x-text="distributorProfileData && distributorProfileData.distributor ? (distributorProfileData.distributor.phone_local || distributorProfileData.distributor.phone) : ''"></span>
                    <template x-if="distributorProfileData && distributorProfileData.distributor && distributorProfileData.distributor.assigned_regions && distributorProfileData.distributor.assigned_regions.length > 0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <template x-for="reg in distributorProfileData.distributor.assigned_regions" :key="'fp-reg-' + reg.id">
                                <span class="px-2.5 py-0.5 rounded-md bg-[#F1F5F9] dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200 text-[11px] font-bold border border-[#E2E8F0] dark:border-[#2E3A47]" x-text="reg.name"></span>
                            </template>
                        </div>
                    </template>
                    <template x-if="!distributorProfileData || !distributorProfileData.distributor || !distributorProfileData.distributor.assigned_regions || distributorProfileData.distributor.assigned_regions.length === 0">
                        <span class="text-[11px] font-bold text-[#E11D48] dark:text-rose-400">غير معين على مناطق</span>
                    </template>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap shrink-0">
            <button
                type="button"
                x-show="distributorProfileData && distributorProfileData.active_cycle && String(distributorProfileData.active_cycle.id).indexOf('offline_') !== 0"
                @click="openCycleAuditModalById(distributorProfileData.active_cycle.id)"
                class="admin-tap h-10 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold shadow-xs"
            >مراجعة الدورة النشطة</button>

            <button
                type="button"
                x-show="distributorProfileData && !distributorProfileData.active_cycle && distributorProfileData.distributor && distributorProfileData.distributor.is_active && String(distributorProfileData.distributor.id).indexOf('offline_') !== 0"
                @click="openNewCycleModal(distributorProfileData.distributor.id)"
                class="admin-tap h-10 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold shadow-xs"
            >فتح دورة جديدة</button>

            <button
                type="button"
                x-show="distributorProfileData && distributorProfileData.distributor"
                @click="var d = distributorProfileTarget || distributorProfileData.distributor; if (d) { openEditDistributorModal(d); }"
                class="admin-tap h-10 px-3.5 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] hover:bg-slate-200 dark:hover:bg-slate-600 text-[#1C2434] dark:text-white text-xs font-bold"
            >تعديل والخط</button>

            <button
                type="button"
                x-show="distributorProfileData && distributorProfileData.distributor && distributorProfileData.distributor.has_device_lock"
                @click="var d = distributorProfileTarget || distributorProfileData.distributor; if (d) { openResetDeviceModal(d); }"
                class="admin-tap h-10 px-3.5 rounded-xl border border-amber-300 dark:border-amber-500/35 text-[#D97706] dark:text-amber-300 text-xs font-bold hover:bg-amber-50 dark:hover:bg-amber-500/10"
            >تصفير الجهاز</button>
        </div>
    </div>

    {{-- Pending Carryover Stock Notice (when no active cycle yet) --}}
    <template x-if="distributorProfileData && !distributorProfileData.active_cycle && distributorProfileData.pending_carryover">
        <div class="rounded-xl bg-indigo-50/80 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/30 p-4 space-y-1.5">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <span class="text-xs font-extrabold text-[#3C50E0] dark:text-indigo-300 tabular-nums">
                    بضاعة مرحّلة بانتظار الدورة القادمة (من الدورة #<span x-text="distributorProfileData.pending_carryover.from_cycle_id"></span>)
                </span>
                <span class="text-xs font-extrabold text-[#1C2434] dark:text-white tabular-nums" x-text="formatMoney(distributorProfileData.pending_carryover.value_yer) + ' ر.س'"></span>
            </div>
            <p class="text-[11.5px] text-[#64748B] dark:text-[#94A3B8]">
                سيتم نقل هذه الأصناف تلقائياً إلى مخزون السيارة فور فتح الدورة الجديدة للموزع.
            </p>
        </div>
    </template>

    {{-- 4-Column Executive KPI Strip --}}
    <div x-show="distributorProfileData !== null" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 tabular-nums">
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">قيمة مخزون السيارة الحالي</div>
            <div class="text-xl font-extrabold text-[#1C2434] dark:text-white mt-1.5" x-text="formatMoney(distributorProfileData ? distributorProfileData.total_van_stock_value_yer : 0) + ' ر.س'"></div>
            <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-1">
                <span x-text="distributorProfileData && distributorProfileData.van_stocks ? distributorProfileData.van_stocks.length : 0">0</span> أصناف متوفرة في السيارة
            </div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">مبيعات الدورة الحالية</div>
            <div class="text-xl font-extrabold text-[#1C2434] dark:text-white mt-1.5" x-text="formatMoney(distributorProfileData && distributorProfileData.stats && distributorProfileData.stats.current_cycle && distributorProfileData.stats.current_cycle.sales_by_currency ? distributorProfileData.stats.current_cycle.sales_by_currency.SAR : (distributorProfileData && distributorProfileData.stats && distributorProfileData.stats.current_cycle ? distributorProfileData.stats.current_cycle.total_sales_yer : 0)) + ' ر.س'"></div>
            <div x-show="distributorProfileData && distributorProfileData.stats && distributorProfileData.stats.current_cycle && distributorProfileData.stats.current_cycle.sales_by_currency && Number(distributorProfileData.stats.current_cycle.sales_by_currency.YER || 0) > 0" class="text-[11px] font-extrabold text-[#D97706] dark:text-amber-300 mt-0.5">
                + <span x-text="formatMoney(distributorProfileData.stats.current_cycle.sales_by_currency.YER)">0</span> ر.ي
            </div>
            <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-1">
                <span x-text="distributorProfileData && distributorProfileData.stats && distributorProfileData.stats.current_cycle ? distributorProfileData.stats.current_cycle.invoices_count : 0">0</span> فاتورة مبيعات مصدرة
            </div>
        </div>

        <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-xs font-bold text-[#059669] dark:text-[#10B981]">الكاش المتوقع توريده</div>
            <div class="text-xl font-extrabold text-[#059669] dark:text-[#10B981] mt-1.5" x-text="formatMoney(distributorProfileData && distributorProfileData.stats && distributorProfileData.stats.current_cycle ? distributorProfileData.stats.current_cycle.expected_cash_yer : 0) + ' ر.س'"></div>
            <div class="text-[11px] font-semibold text-[#059669]/80 dark:text-emerald-300/80 mt-1">
                <span x-text="distributorProfileData && distributorProfileData.stats && distributorProfileData.stats.current_cycle ? distributorProfileData.stats.current_cycle.payments_count : 0">0</span> سند قبض مسجل
            </div>
        </div>

        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)]">
            <div class="text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">إجمالي المبيعات التراكمي</div>
            <div class="text-xl font-extrabold text-[#3C50E0] dark:text-indigo-400 mt-1.5" x-text="formatMoney(distributorProfileData && distributorProfileData.stats && distributorProfileData.stats.lifetime ? distributorProfileData.stats.lifetime.total_sales_yer : 0) + ' ر.س'"></div>
            <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-1">
                التحصيل التراكمي: <span x-text="formatMoney(distributorProfileData && distributorProfileData.stats && distributorProfileData.stats.lifetime ? distributorProfileData.stats.lifetime.total_collections_yer : 0)">0</span> ر.س
            </div>
        </div>
    </div>

    {{-- Full-Width Tabbed Operational Panels --}}
    <div x-show="distributorProfileData !== null" class="space-y-4">
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-2 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <button
                type="button"
                @click="distributorProfileTab = 'stocks'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="distributorProfileTab === 'stocks' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >مخزون السيارة (<span x-text="distributorProfileData && distributorProfileData.van_stocks ? distributorProfileData.van_stocks.length : 0">0</span>)</button>

            <button
                type="button"
                @click="distributorProfileTab = 'transactions'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="distributorProfileTab === 'transactions' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >فواتير المبيعات والسندات</button>

            <button
                type="button"
                @click="distributorProfileTab = 'cycles'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="distributorProfileTab === 'cycles' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >العُهد والدورات</button>

            <button
                type="button"
                @click="distributorProfileTab = 'customers'"
                class="px-4 h-9 rounded-lg text-xs font-extrabold whitespace-nowrap transition tabular-nums"
                :class="distributorProfileTab === 'customers' ? 'bg-[#1C2434] text-white dark:bg-[#333A48]' : 'text-[#64748B] dark:text-[#94A3B8] hover:bg-[#F1F5F9] dark:hover:bg-[#1A222C]'"
            >بقالات خط السير (<span x-text="distributorProfileData && distributorProfileData.route_customers ? distributorProfileData.route_customers.length : 0">0</span>)</button>
        </div>

        {{-- Panel 1: Van Stock --}}
        <div x-show="distributorProfileTab === 'stocks'" class="space-y-3">
            <div x-show="!distributorProfileData || !distributorProfileData.van_stocks || distributorProfileData.van_stocks.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                لا يوجد مخزون متبقٍ في سيارة الموزع حالياً.
            </div>

            {{-- Desktop Table --}}
            <div x-show="distributorProfileData && distributorProfileData.van_stocks && distributorProfileData.van_stocks.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <table class="w-full text-right text-xs">
                    <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                        <tr>
                            <th class="py-3.5 px-4 font-bold">الصنف</th>
                            <th class="py-3.5 px-4 font-bold text-center">الوحدة الكبرى</th>
                            <th class="py-3.5 px-4 font-bold text-center">الوحدات الصغرى</th>
                            <th class="py-3.5 px-4 font-bold text-center">القيمة التقديرية</th>
                            <th class="py-3.5 px-4 font-bold text-left">تصفية الموزع</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                        <template x-for="st in (distributorProfileData && distributorProfileData.van_stocks ? distributorProfileData.van_stocks : [])" :key="'fp-st-' + st.product_id">
                            <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                                <td class="py-3.5 px-4">
                                    <div class="font-extrabold text-[#1C2434] dark:text-white" x-text="st.product_name"></div>
                                    <div class="flex items-center gap-1.5 flex-wrap mt-1">
                                        <span x-show="isCartonOnlyItem(st)" class="inline-flex px-1.5 py-0.5 rounded bg-[#F1F5F9] dark:bg-[#313D4A] text-[10px] font-bold text-[#64748B] dark:text-slate-300" x-text="(st.major_unit_name || st.large_unit_name || 'كرتون') + ' فقط'"></span>
                                        <template x-if="st.active_clearance">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10.5px] font-extrabold border border-amber-200/70 dark:border-amber-500/30">
                                                <span x-text="'سعر تصفية: ' + formatMoney(st.active_clearance.clearance_price) + ' ' + currencySymbolFor(st.currency_code)"></span>
                                                <span x-text="'• متبقي ' + st.active_clearance.remaining_cartons + ' / ' + st.active_clearance.max_cartons + ' ' + (st.major_unit_name || st.large_unit_name || 'كرتون')"></span>
                                            </span>
                                        </template>
                                    </div>
                                    <div x-show="st.active_clearance && st.active_clearance.reason" class="text-[10.5px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-0.5" x-text="'السبب: ' + st.active_clearance.reason"></div>
                                </td>
                                <td class="py-3.5 px-4 text-center font-extrabold text-[#1C2434] dark:text-white" x-text="st.cartons_qty + ' ' + (st.major_unit_name || st.large_unit_name || 'كرتون')"></td>
                                <td class="py-3.5 px-4 text-center font-bold text-[#64748B] dark:text-slate-300" x-text="formatSmallUnitsCell(st)"></td>
                                <td class="py-3.5 px-4 text-center font-extrabold text-[#059669] dark:text-[#10B981]" x-text="formatMoney(st.estimated_value_yer || 0) + ' ' + currencySymbolFor(st.currency_code)"></td>
                                <td class="py-3.5 px-4 text-left whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            x-show="st.active_clearance"
                                            @click="cancelDistributorClearance(st)"
                                            :disabled="!isOnline"
                                            class="admin-tap px-2.5 h-8 rounded-lg border border-rose-200 dark:border-rose-500/30 text-[#E11D48] dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/10 text-[11px] font-extrabold disabled:opacity-45"
                                        >إلغاء التصفية</button>
                                        <button
                                            type="button"
                                            @click="openDistributorClearanceModal(st)"
                                            :disabled="!isOnline || !distributorProfileData.active_cycle || Number(st.whole_cartons !== undefined ? st.whole_cartons : st.cartons_qty) < 1"
                                            class="admin-tap px-2.5 h-8 rounded-lg bg-amber-50 dark:bg-amber-500/15 hover:bg-amber-100 dark:hover:bg-amber-500/25 text-[#D97706] dark:text-amber-300 border border-amber-200 dark:border-amber-500/30 text-[11px] font-extrabold disabled:opacity-45"
                                            x-text="st.active_clearance ? 'تعديل السعر' : 'سعر تصفية'"
                                        ></button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div x-show="distributorProfileData && distributorProfileData.van_stocks && distributorProfileData.van_stocks.length > 0" class="md:hidden grid grid-cols-1 gap-3">
                <template x-for="st in (distributorProfileData && distributorProfileData.van_stocks ? distributorProfileData.van_stocks : [])" :key="'fp-stm-' + st.product_id">
                    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-2.5 tabular-nums">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-extrabold text-[#1C2434] dark:text-white truncate" x-text="st.product_name"></div>
                                <div class="text-xs font-bold text-[#64748B] dark:text-[#94A3B8] mt-1" x-text="formatVanStockQty(st)"></div>
                            </div>
                            <div class="text-left font-extrabold text-sm text-[#059669] dark:text-[#10B981] shrink-0" x-text="formatMoney(st.estimated_value_yer || 0) + ' ' + currencySymbolFor(st.currency_code)"></div>
                        </div>
                        <div x-show="st.active_clearance" class="px-2.5 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[11px] font-extrabold">
                            <span x-text="st.active_clearance ? ('تصفية: ' + formatMoney(st.active_clearance.clearance_price) + ' ' + currencySymbolFor(st.currency_code) + ' • متبقي ' + st.active_clearance.remaining_cartons + ' / ' + st.active_clearance.max_cartons + ' ' + (st.major_unit_name || st.large_unit_name || 'كرتون')) : ''"></span>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                            <button
                                type="button"
                                x-show="st.active_clearance"
                                @click="cancelDistributorClearance(st)"
                                :disabled="!isOnline"
                                class="admin-tap px-3 h-8 rounded-lg border border-rose-200 dark:border-rose-500/30 text-[#E11D48] dark:text-rose-300 text-[11px] font-extrabold disabled:opacity-45"
                            >إلغاء التصفية</button>
                            <button
                                type="button"
                                @click="openDistributorClearanceModal(st)"
                                :disabled="!isOnline || !distributorProfileData.active_cycle || Number(st.whole_cartons !== undefined ? st.whole_cartons : st.cartons_qty) < 1"
                                class="admin-tap px-3 h-8 rounded-lg bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 border border-amber-200 dark:border-amber-500/30 text-[11px] font-extrabold disabled:opacity-45"
                                x-text="st.active_clearance ? 'تعديل التصفية' : 'سعر تصفية'"
                            ></button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Panel 2: Invoices & Payments --}}
        <div x-show="distributorProfileTab === 'transactions'" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <div class="px-4 py-3 bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-extrabold text-[#1C2434] dark:text-white">
                    آخر فواتير المبيعات الصادرة
                </div>
                <div x-show="!distributorProfileData || !distributorProfileData.recent_invoices || distributorProfileData.recent_invoices.length === 0" class="p-8 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                    لا توجد فواتير مبيعات مسجلة.
                </div>
                <div class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
                    <template x-for="inv in (distributorProfileData && distributorProfileData.recent_invoices ? distributorProfileData.recent_invoices : [])" :key="'fp-inv-' + inv.id">
                        <div @click="openArchiveInvoiceModal(inv)" class="px-4 py-3 hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] cursor-pointer flex items-center justify-between gap-2 text-xs transition-colors">
                            <div class="min-w-0">
                                <div class="font-extrabold text-[#1C2434] dark:text-white tabular-nums" dir="ltr" x-text="inv.invoice_number"></div>
                                <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] truncate mt-0.5" x-text="inv.customer_name + ' • ' + formatDateTime(inv.issued_at)"></div>
                            </div>
                            <div class="text-left shrink-0 tabular-nums">
                                <div class="font-extrabold text-[#1C2434] dark:text-white" x-text="formatMoney(inv.total_amount) + ' ' + currencySymbolFor(inv.currency_code)"></div>
                                <div class="text-[10.5px] font-bold" :class="inv.payment_type === 'cash' ? 'text-[#059669]' : (inv.payment_type === 'partial' ? 'text-[#D97706]' : 'text-[#E11D48]')" x-text="inv.payment_type === 'cash' ? 'نقدي' : (inv.payment_type === 'partial' ? 'جزئي' : 'آجل')"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <div class="px-4 py-3 bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-extrabold text-[#1C2434] dark:text-white">
                    آخر سندات القبض المحصلة
                </div>
                <div x-show="!distributorProfileData || !distributorProfileData.recent_payments || distributorProfileData.recent_payments.length === 0" class="p-8 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                    لا توجد سندات مسجلة.
                </div>
                <div class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
                    <template x-for="pay in (distributorProfileData && distributorProfileData.recent_payments ? distributorProfileData.recent_payments : [])" :key="'fp-pay-' + pay.id">
                        <div @click="openArchivePaymentModal(pay)" class="px-4 py-3 hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] cursor-pointer flex items-center justify-between gap-2 text-xs transition-colors">
                            <div class="min-w-0">
                                <div class="font-extrabold text-[#1C2434] dark:text-white tabular-nums" dir="ltr" x-text="pay.receipt_number"></div>
                                <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] truncate mt-0.5" x-text="pay.customer_name + ' • ' + formatDateTime(pay.paid_at)"></div>
                            </div>
                            <div class="text-left font-extrabold tabular-nums shrink-0 text-[#059669] dark:text-[#10B981]" x-text="formatMoney(pay.target_amount != null ? pay.target_amount : (pay.amount_sar != null ? pay.amount_sar : pay.amount_yer)) + ' ' + currencySymbolFor(pay.target_currency_code || 'SAR')"></div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Panel 3: Custodies & Settlement Cycles History --}}
        <div x-show="distributorProfileTab === 'cycles'" class="space-y-4">
            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <div class="px-4 py-3 bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-extrabold text-[#1C2434] dark:text-white">
                    سجل دورات التصفية
                </div>
                <div x-show="!distributorProfileData || !distributorProfileData.cycles_history || distributorProfileData.cycles_history.length === 0" class="p-8 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                    لا توجد دورات مسجلة.
                </div>

                {{-- Desktop Cycles Table --}}
                <div x-show="distributorProfileData && distributorProfileData.cycles_history && distributorProfileData.cycles_history.length > 0" class="hidden md:block overflow-x-auto">
                    <table class="w-full text-right text-xs">
                        <thead class="bg-[#F8FAFC] dark:bg-[#2A3748] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-slate-300 font-semibold">
                            <tr>
                                <th class="py-3 px-4">الدورة</th>
                                <th class="py-3 px-4 text-center">الحالة</th>
                                <th class="py-3 px-4">الفترة</th>
                                <th class="py-3 px-4">مصير المخزون المتبقي</th>
                                <th class="py-3 px-4">المبيعات / المتوقع</th>
                                <th class="py-3 px-4 text-left">الإجراء</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                            <template x-for="cyc in (distributorProfileData && distributorProfileData.cycles_history ? distributorProfileData.cycles_history : [])" :key="'fp-cyc-' + cyc.id">
                                <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                                    <td class="py-3 px-4 font-extrabold text-[#1C2434] dark:text-white" dir="ltr" x-text="'#' + cyc.id"></td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold" :class="cyc.status === 'open' ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]' : 'bg-slate-100 dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300'" x-text="cyc.status === 'open' ? 'مفتوحة' : 'مغلقة'"></span>
                                    </td>
                                    <td class="py-3 px-4 text-[11px] text-[#64748B] dark:text-[#94A3B8]">
                                        <div x-text="formatDateTime(cyc.opened_at)"></div>
                                        <div x-show="cyc.closed_at" x-text="'إغلاق: ' + formatDateTime(cyc.closed_at)"></div>
                                        <div x-show="cyc.status === 'closed' && cyc.closed_by_name" class="font-semibold text-[#059669] dark:text-[#10B981]" x-text="'أُغلقت بواسطة: ' + cyc.closed_by_name"></div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span
                                            class="inline-flex px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold"
                                            :class="remainingStockBadgeClass(cyc.status === 'open' ? { cycle: cyc, van_stocks: distributorProfileData.van_stocks, remaining_stock_value_yer: distributorProfileData.total_van_stock_value_yer } : cyc)"
                                            x-text="formatRemainingStockAction(cyc.status === 'open' ? { cycle: cyc, van_stocks: distributorProfileData.van_stocks, remaining_stock_value_yer: distributorProfileData.total_van_stock_value_yer } : cyc)"
                                        ></span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-extrabold text-[#1C2434] dark:text-white" x-text="formatMoney(cyc.sales_by_currency && cyc.sales_by_currency.SAR != null ? cyc.sales_by_currency.SAR : cyc.total_sales_yer) + ' ر.س'"></div>
                                        <div x-show="cyc.sales_by_currency && Number(cyc.sales_by_currency.YER || 0) > 0" class="text-[10.5px] font-bold text-[#D97706] dark:text-amber-300" x-text="'+ ' + formatMoney(cyc.sales_by_currency.YER) + ' ر.ي'"></div>
                                        <div class="text-[11px] text-[#059669] dark:text-[#10B981]" x-text="'متوقع: ' + formatMoney(cyc.expected_cash_yer) + ' ر.س'"></div>
                                    </td>
                                    <td class="py-3 px-4 text-left">
                                        <button
                                            type="button"
                                            @click="openCycleAuditModal(cyc)"
                                            :disabled="String(cyc.id).indexOf('offline_') === 0"
                                            class="admin-tap px-3 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] hover:bg-slate-200 dark:hover:bg-slate-600 text-[#1C2434] dark:text-white text-[11px] font-extrabold disabled:opacity-50"
                                            x-text="cyc.status === 'open' ? 'مراجعة / تصفية' : 'عرض الكشف'"
                                        ></button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cycles List --}}
                <div x-show="distributorProfileData && distributorProfileData.cycles_history && distributorProfileData.cycles_history.length > 0" class="md:hidden divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
                    <template x-for="cyc in (distributorProfileData && distributorProfileData.cycles_history ? distributorProfileData.cycles_history : [])" :key="'fp-cycm-' + cyc.id">
                        <div @click="if (String(cyc.id).indexOf('offline_') !== 0) { openCycleAuditModal(cyc); }" class="p-4 space-y-2 text-xs cursor-pointer">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-extrabold tabular-nums" dir="ltr" x-text="'#' + cyc.id"></span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" :class="cyc.status === 'open' ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669]' : 'bg-slate-100 dark:bg-[#313D4A] text-[#64748B]'" x-text="cyc.status === 'open' ? 'مفتوحة' : 'مغلقة'"></span>
                                </div>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                                    :class="remainingStockBadgeClass(cyc.status === 'open' ? { cycle: cyc, van_stocks: distributorProfileData.van_stocks, remaining_stock_value_yer: distributorProfileData.total_van_stock_value_yer } : cyc)"
                                    x-text="formatRemainingStockAction(cyc.status === 'open' ? { cycle: cyc, van_stocks: distributorProfileData.van_stocks, remaining_stock_value_yer: distributorProfileData.total_van_stock_value_yer } : cyc)"
                                ></span>
                            </div>
                            <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums" x-text="formatDateTime(cyc.opened_at) + (cyc.closed_at ? ' — ' + formatDateTime(cyc.closed_at) : '')"></div>
                            <div x-show="cyc.status === 'closed' && cyc.closed_by_name" class="text-[10.5px] font-semibold text-[#059669] dark:text-[#10B981]" x-text="'أُغلقت بواسطة: ' + cyc.closed_by_name"></div>
                            <div class="flex items-center justify-between tabular-nums">
                                <span class="font-extrabold text-[#1C2434] dark:text-white">
                                    <span x-text="'مبيعات: ' + formatMoney(cyc.sales_by_currency && cyc.sales_by_currency.SAR != null ? cyc.sales_by_currency.SAR : cyc.total_sales_yer) + ' ر.س'"></span>
                                    <span x-show="cyc.sales_by_currency && Number(cyc.sales_by_currency.YER || 0) > 0" class="text-[#D97706] dark:text-amber-300" x-text="' + ' + formatMoney(cyc.sales_by_currency.YER) + ' ر.ي'"></span>
                                </span>
                                <span class="font-bold text-[#059669] dark:text-[#10B981]" x-text="'متوقع: ' + formatMoney(cyc.expected_cash_yer) + ' ر.س'"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <div class="px-4 py-3 bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-extrabold text-[#1C2434] dark:text-white">
                    آخر العُهد المستلمة
                </div>
                <div x-show="!distributorProfileData || !distributorProfileData.recent_custodies || distributorProfileData.recent_custodies.length === 0" class="p-8 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                    لا توجد عُهد مسجلة.
                </div>
                <div class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47]">
                    <template x-for="cus in (distributorProfileData && distributorProfileData.recent_custodies ? distributorProfileData.recent_custodies : [])" :key="'fp-cus-' + cus.id">
                        <div class="px-4 py-3 flex items-center justify-between gap-2 text-xs">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold tabular-nums text-[#1C2434] dark:text-white" dir="ltr" x-text="'فاتورة ورقية #' + cus.paper_invoice_number"></span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" :class="cus.is_matched ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]' : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'" x-text="cus.is_matched ? 'مطابقة' : 'غير مطابقة'"></span>
                                </div>
                                <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums mt-0.5" x-text="formatDateTime(cus.device_created_at)"></div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0 tabular-nums">
                                <span class="font-extrabold text-[#1C2434] dark:text-white" x-text="formatMoney(cus.calculated_total) + ' ' + currencySymbolFor(cus.currency_code)"></span>
                                <button type="button" x-show="cus.paper_photo_url" @click="openCustodyPhotoLightbox(cus)" class="admin-tap px-2.5 h-8 rounded-lg bg-[#1C2434] text-white text-[11px] font-bold">صورة</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Panel 4: Route Customers --}}
        <div x-show="distributorProfileTab === 'customers'" class="space-y-3">
            <div x-show="!distributorProfileData || !distributorProfileData.route_customers || distributorProfileData.route_customers.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
                لا توجد بقالات مسجلة في مناطق خط سير هذا الموزع.
            </div>

            {{-- Desktop Table --}}
            <div x-show="distributorProfileData && distributorProfileData.route_customers && distributorProfileData.route_customers.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
                <table class="w-full text-right text-xs">
                    <thead class="bg-[#F7F9FC] dark:bg-[#313D4A] text-[#64748B] dark:text-slate-300 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                        <tr>
                            <th class="py-3.5 px-4 font-bold">البقالة / العميل</th>
                            <th class="py-3.5 px-4 font-bold">المنطقة</th>
                            <th class="py-3.5 px-4 font-bold">الهاتف</th>
                            <th class="py-3.5 px-4 font-bold text-center">الرصيد</th>
                            <th class="py-3.5 px-4 font-bold text-left">كشف الحساب</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] tabular-nums">
                        <template x-for="rc in (distributorProfileData && distributorProfileData.route_customers ? distributorProfileData.route_customers : [])" :key="'fp-rc-' + rc.id">
                            <tr @click="openCustomerStatementById(rc.id)" class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] cursor-pointer transition-colors">
                                <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white" x-text="rc.name"></td>
                                <td class="py-3.5 px-4 text-[#64748B] dark:text-slate-300 font-bold" x-text="rc.region_name || '—'"></td>
                                <td class="py-3.5 px-4 text-[#64748B] dark:text-[#94A3B8] font-semibold" dir="ltr" x-text="rc.phone_local || '—'"></td>
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex flex-col items-center gap-1">
                                        <span
                                            class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-extrabold"
                                            :class="formatBalanceBadgeClass(rc.current_balance)"
                                            x-text="formatBalanceLabel(rc.current_balance, 'SAR')"
                                        ></span>
                                        <span
                                            x-show="Math.abs(Number(rc.balance_yer || 0)) > 0.009"
                                            class="inline-flex px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold"
                                            :class="formatBalanceBadgeClass(rc.balance_yer)"
                                            x-text="formatBalanceLabel(rc.balance_yer, 'YER')"
                                        ></span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-left">
                                    <span class="px-3 py-1 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-[11px] font-bold">عرض الكشف</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div x-show="distributorProfileData && distributorProfileData.route_customers && distributorProfileData.route_customers.length > 0" class="md:hidden grid grid-cols-1 gap-3">
                <template x-for="rc in (distributorProfileData && distributorProfileData.route_customers ? distributorProfileData.route_customers : [])" :key="'fp-rcm-' + rc.id">
                    <div @click="openCustomerStatementById(rc.id)" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex items-center justify-between gap-2 text-xs cursor-pointer">
                        <div>
                            <div class="font-extrabold text-[#1C2434] dark:text-white" x-text="rc.name"></div>
                            <div class="text-[11px] text-[#64748B] dark:text-[#94A3B8] mt-0.5 tabular-nums" x-text="(rc.region_name || '—') + (rc.phone_local ? ' • ' + rc.phone_local : '')"></div>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span
                                class="px-2.5 py-1 rounded-full text-[11px] font-extrabold tabular-nums"
                                :class="formatBalanceBadgeClass(rc.current_balance)"
                                x-text="formatBalanceLabel(rc.current_balance, 'SAR')"
                            ></span>
                            <span
                                x-show="Math.abs(Number(rc.balance_yer || 0)) > 0.009"
                                class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold tabular-nums"
                                :class="formatBalanceBadgeClass(rc.balance_yer)"
                                x-text="formatBalanceLabel(rc.balance_yer, 'YER')"
                            ></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</section>
