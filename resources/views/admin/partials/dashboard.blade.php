<section x-show="activeTab === 'dashboard'" class="space-y-6">
    {{-- Slim Sync Breadcrumb Line --}}
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[#64748B] dark:text-[#94A3B8]">
        <div class="flex items-center gap-2">
            <span class="font-bold text-[#1C2434] dark:text-[#F1F5F9]">ملخص الأداء الميداني</span>
            <span>•</span>
            <span class="tabular-nums">
                آخر مزامنة:
                <strong class="text-[#1C2434] dark:text-[#F1F5F9]" x-text="formattedSyncTime">لم يُحدّث بعد</strong>
            </span>
        </div>

        <span
            x-show="outboxItems.length > 0"
            class="px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/30 text-[#D97706] dark:text-amber-300 text-[11px] font-bold tabular-nums"
        >
            عمليات معلقة أوفلاين: <span x-text="outboxItems.length">0</span>
        </span>
    </div>

    {{-- Skeleton Loaders (only before first snapshot) --}}
    <div x-show="loadingBootstrap && !hasSnapshot" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
        <template x-for="i in 6" :key="i">
            <div class="h-32 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] admin-skeleton"></div>
        </template>
    </div>

    {{-- TailAdmin Metric Cards Grid --}}
    <div x-show="hasSnapshot || !loadingBootstrap" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
        {{-- Card 1: Today Sales --}}
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-3">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] flex items-center justify-center shrink-0">
                    <svg class="w-[22px] h-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l6-6 4 4 8-8" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 7h4v4" />
                    </svg>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] text-[11px] font-bold">
                    اليوم
                </span>
            </div>

            <div class="mt-4 flex items-baseline gap-1.5 tabular-nums">
                <span class="text-2xl sm:text-[28px] font-extrabold text-[#1C2434] dark:text-white leading-none" x-text="formatMoney(kpis.today_sales_yer)">0</span>
                <span class="text-xs font-semibold text-[#64748B] dark:text-[#94A3B8]">ر.ي</span>
            </div>
            <div class="mt-1.5 text-[13px] font-medium text-[#64748B] dark:text-[#94A3B8]">إجمالي مبيعات اليوم</div>
        </div>

        {{-- Card 2: Today Collections --}}
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-3">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 dark:bg-[#3C50E0]/15 text-[#3C50E0] dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-[22px] h-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <rect x="2" y="6" width="20" height="12" rx="2" />
                        <circle cx="12" cy="12" r="2.5" />
                        <path stroke-linecap="round" d="M6 12h.01M18 12h.01" />
                    </svg>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-indigo-50 dark:bg-[#3C50E0]/15 text-[#3C50E0] dark:text-indigo-300 text-[11px] font-bold">
                    تحصيل
                </span>
            </div>

            <div class="mt-4 flex items-baseline gap-1.5 tabular-nums">
                <span class="text-2xl sm:text-[28px] font-extrabold text-[#1C2434] dark:text-white leading-none" x-text="formatMoney(kpis.today_collections_yer)">0</span>
                <span class="text-xs font-semibold text-[#64748B] dark:text-[#94A3B8]">ر.ي</span>
            </div>
            <div class="mt-1.5 text-[13px] font-medium text-[#64748B] dark:text-[#94A3B8]">تحصيلات اليوم النقدية</div>
        </div>

        {{-- Card 3: Customer Debts (عليه) --}}
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-3">
                <div class="w-12 h-12 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-[22px] h-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l2 2 4-4m-9 8h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300 text-[11px] font-bold">
                    عليه
                </span>
            </div>

            <div class="mt-4 flex items-baseline gap-1.5 tabular-nums">
                <span class="text-2xl sm:text-[28px] font-extrabold text-[#E11D48] dark:text-rose-400 leading-none" x-text="formatMoney(kpis.total_customer_debt_yer)">0</span>
                <span class="text-xs font-semibold text-[#64748B] dark:text-[#94A3B8]">ر.ي</span>
            </div>
            <div class="mt-1.5 text-[13px] font-medium text-[#64748B] dark:text-[#94A3B8]">إجمالي مديونيات البقالات</div>
        </div>

        {{-- Card 4: Open Settlement Cycles --}}
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-3">
                <div class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-[22px] h-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[11px] font-bold">
                    مفتوحة الآن
                </span>
            </div>

            <div class="mt-4 text-2xl sm:text-[28px] font-extrabold text-[#1C2434] dark:text-white leading-none tabular-nums" x-text="kpis.open_cycles_count || 0">0</div>
            <div class="mt-1.5 text-[13px] font-medium text-[#64748B] dark:text-[#94A3B8]">دورات التصفية المفتوحة</div>
        </div>

        {{-- Card 5: Active Distributors --}}
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-3">
                <div class="w-12 h-12 rounded-xl bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <svg class="w-[22px] h-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />
                    </svg>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-[#313D4A] text-[#1C2434] dark:text-[#F1F5F9] text-[11px] font-bold tabular-nums">
                    <span x-text="kpis.active_distributors_count || 0">0</span> / <span x-text="kpis.total_distributors_count || 0">0</span> نشط
                </span>
            </div>

            <div class="mt-4 flex items-baseline gap-1.5 tabular-nums">
                <span class="text-2xl sm:text-[28px] font-extrabold text-[#1C2434] dark:text-white leading-none" x-text="kpis.active_distributors_count || 0">0</span>
                <span class="text-xs font-semibold text-[#64748B] dark:text-[#94A3B8]">موزع نشط</span>
            </div>
            <div class="mt-1.5 text-[13px] font-medium text-[#64748B] dark:text-[#94A3B8]">الموزعون الميدانيون</div>
        </div>

        {{-- Card 6: Active Regions & Customers --}}
        <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between gap-3">
                <div class="w-12 h-12 rounded-xl bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400 flex items-center justify-center shrink-0">
                    <svg class="w-[22px] h-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z" />
                        <circle cx="12" cy="10" r="3" />
                    </svg>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-[#313D4A] text-[#1C2434] dark:text-[#F1F5F9] text-[11px] font-bold tabular-nums">
                    <span x-text="kpis.total_customers_count || 0">0</span> بقالة
                </span>
            </div>

            <div class="mt-4 flex items-baseline gap-1.5 tabular-nums">
                <span class="text-2xl sm:text-[28px] font-extrabold text-[#1C2434] dark:text-white leading-none" x-text="kpis.active_regions_count || 0">0</span>
                <span class="text-xs font-semibold text-[#64748B] dark:text-[#94A3B8]">من أصل <span x-text="kpis.total_regions_count || 0">0</span></span>
            </div>
            <div class="mt-1.5 text-[13px] font-medium text-[#64748B] dark:text-[#94A3B8]">المناطق المفعّلة والبقالات</div>
        </div>
    </div>

    {{-- Main Content Grid (4 cols Quick Actions + 8 cols Recent Audit Log) --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 mt-6">
        {{-- Right Column (xl:col-span-4): Quick Actions --}}
        <div class="xl:col-span-4 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#E2E8F0] dark:border-[#2E3A47]">
                <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white">إجراءات سريعة</h3>
                <span class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8]">وصول مباشر</span>
            </div>

            <div class="space-y-2.5">
                <button
                    type="button"
                    @click="activeTab = 'distributors'; openCreateDistributorModal()"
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
                    @click="activeTab = 'regions'; openCreateRegionModal()"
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
                    @click="activeTab = 'distributors'"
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

        {{-- Left Column (xl:col-span-8): Audit Log & Alerts Feed --}}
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

                <div class="flex items-center gap-1.5">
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
    </div>
</section>
