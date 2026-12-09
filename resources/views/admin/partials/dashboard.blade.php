<section x-show="activeTab === 'dashboard'" class="space-y-5">
    {{-- Executive Header & Offline Snapshot Status --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white">
                نظرة عامة على العمليات
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                آخر تحديث للبيانات:
                <strong class="text-slate-700 dark:text-slate-200" x-text="formattedSyncTime">لم يُحدّث بعد</strong>
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <span
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-extrabold border"
                :class="isOnline
                    ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                    : 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800'"
            >
                <span class="w-2 h-2 rounded-full" :class="isOnline ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                <span x-text="isOnline ? 'متصل بالسيرفر' : 'وضع الأوفلاين (بيانات محلية)'"></span>
            </span>

            <button
                type="button"
                @click="refreshBootstrap(true)"
                :disabled="loadingBootstrap || !isOnline"
                class="admin-tap px-3.5 py-1.5 rounded-xl bg-[#0F172A] dark:bg-emerald-600 text-white text-xs font-extrabold disabled:opacity-50"
            >
                <span x-show="!loadingBootstrap">تحديث الآن</span>
                <span x-cloak x-show="loadingBootstrap">جاري التحديث...</span>
            </button>
        </div>
    </div>

    {{-- Skeleton Loaders (only before first snapshot) --}}
    <div x-show="loadingBootstrap && !hasSnapshot" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5">
        <template x-for="i in 6" :key="i">
            <div class="h-24 rounded-2xl border border-slate-200 dark:border-dark-outline admin-skeleton"></div>
        </template>
    </div>

    {{-- Primary KPI Grid --}}
    <div x-show="hasSnapshot || !loadingBootstrap" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5">
        <div class="admin-kpi-card admin-kpi-emerald rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-4 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400">مبيعات اليوم</div>
            <div class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">
                <span x-text="formatMoney(kpis.today_sales_yer)">0</span>
                <span class="text-xs font-bold text-slate-500">ر.ي</span>
            </div>
        </div>

        <div class="admin-kpi-card admin-kpi-slate rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-4 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400">تحصيلات اليوم</div>
            <div class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums">
                <span x-text="formatMoney(kpis.today_collections_yer)">0</span>
                <span class="text-xs font-bold text-slate-500">ر.ي</span>
            </div>
        </div>

        <div class="admin-kpi-card admin-kpi-rose rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-4 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400">إجمالي مديونيات البقالات (عليه)</div>
            <div class="mt-2 text-2xl font-extrabold text-rose-600 dark:text-rose-400 tabular-nums">
                <span x-text="formatMoney(kpis.total_customer_debt_yer)">0</span>
                <span class="text-xs font-bold text-slate-500">ر.ي</span>
            </div>
        </div>

        <div class="admin-kpi-card admin-kpi-amber rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-4 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400">دورات التصفية المفتوحة</div>
            <div class="mt-2 text-2xl font-extrabold text-slate-900 dark:text-white tabular-nums" x-text="kpis.open_cycles_count || 0">0</div>
        </div>

        <div class="admin-kpi-card admin-kpi-emerald rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-4 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400">الموزعون النشطون</div>
            <div class="mt-2 flex items-baseline gap-1.5 tabular-nums">
                <span class="text-2xl font-extrabold text-slate-900 dark:text-white" x-text="kpis.active_distributors_count || 0">0</span>
                <span class="text-xs font-bold text-slate-400">/ <span x-text="kpis.total_distributors_count || 0">0</span> إجمالي</span>
            </div>
        </div>

        <div class="admin-kpi-card admin-kpi-slate rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-4 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400">المناطق المفعّلة والبقالات</div>
            <div class="mt-2 flex items-baseline justify-between gap-2 tabular-nums">
                <div>
                    <span class="text-2xl font-extrabold text-slate-900 dark:text-white" x-text="kpis.active_regions_count || 0">0</span>
                    <span class="text-xs font-bold text-slate-400">/ <span x-text="kpis.total_regions_count || 0">0</span> منطقة</span>
                </div>
                <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-dark-surface-high text-[11px] font-extrabold text-slate-700 dark:text-slate-300">
                    <span x-text="kpis.total_customers_count || 0">0</span> بقالة
                </span>
            </div>
        </div>
    </div>

    {{-- Quick Shortcuts + Audit Alerts Feed --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-4 space-y-3">
            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">إجراءات سريعة</h3>
            <div class="space-y-2">
                <button
                    type="button"
                    @click="activeTab = 'distributors'; openCreateDistributorModal()"
                    class="admin-tap w-full px-3.5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold flex items-center justify-between"
                >
                    <span>+ إضافة موزع ميداني جديد</span>
                    <span>←</span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'regions'; openCreateRegionModal()"
                    class="admin-tap w-full px-3.5 py-2.5 rounded-xl bg-slate-100 dark:bg-dark-surface-high hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-extrabold flex items-center justify-between"
                >
                    <span>+ إضافة منطقة / خط سير جديد</span>
                    <span>←</span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'distributors'"
                    class="admin-tap w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-dark-outline text-slate-700 dark:text-slate-300 text-xs font-bold flex items-center justify-between"
                >
                    <span>إدارة ربط خطوط السير وأجهزة الموزعين</span>
                    <span>←</span>
                </button>
            </div>
        </div>

        <div class="lg:col-span-2 rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">
                    آخر التنبيهات وسجل التدقيق
                </h3>
                <span
                    class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold tabular-nums"
                    :class="(kpis.unreviewed_alerts_count || 0) > 0
                        ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'
                        : 'bg-slate-100 dark:bg-dark-surface-high text-slate-600 dark:text-slate-300'"
                >
                    تنبيهات حرجة: <span x-text="kpis.unreviewed_alerts_count || 0">0</span>
                </span>
            </div>

            <div x-show="recentActivity.length === 0" class="py-6 text-center text-xs font-bold text-slate-400">
                لا توجد حركات تدقيق مسجلة حتى الآن.
            </div>

            <div class="space-y-2 max-h-72 overflow-y-auto pr-0.5">
                <template x-for="log in recentActivity" :key="log.id">
                    <div
                        class="rounded-xl border px-3 py-2.5 flex items-start justify-between gap-2"
                        :class="log.is_red_flag
                            ? 'bg-rose-50/70 dark:bg-rose-950/30 border-rose-200 dark:border-rose-900/70'
                            : 'bg-slate-50 dark:bg-dark-surface border-slate-200 dark:border-dark-outline'"
                    >
                        <div class="min-w-0 space-y-0.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span
                                    x-show="log.is_red_flag"
                                    class="px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-extrabold"
                                >تنبيه</span>
                                <span class="text-xs font-extrabold text-slate-900 dark:text-white" x-text="log.action_label"></span>
                            </div>
                            <div class="text-[11px] text-slate-600 dark:text-slate-300" x-text="log.summary"></div>
                            <div class="text-[10px] text-slate-400 tabular-nums">
                                <span x-text="log.actor_name || 'النظام'"></span> • <span x-text="formatDateTime(log.created_at)"></span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</section>
