<section x-cloak x-show="activeTab === 'regions'" class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">المناطق وخطوط السير</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                إدارة المناطق الجغرافية ومراقبة توزيع البقالات والموزعين — تعمل أوفلاين وتُزامن تلقائياً
            </p>
        </div>

        <button
            type="button"
            @click="openCreateRegionModal()"
            class="admin-tap px-4 h-10 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs shrink-0"
        >
            + إضافة منطقة جديدة
        </button>
    </div>

    {{-- Search & Filter --}}
    <div class="rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-3 flex flex-col sm:flex-row gap-2.5">
        <div class="relative flex-1">
            <input
                type="search"
                inputmode="search"
                x-model="regionSearch"
                placeholder="ابحث باسم المنطقة..."
                class="w-full h-10 rounded-xl border border-slate-300 dark:border-dark-outline bg-slate-50 dark:bg-slate-900 px-3.5 text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:border-emerald-600"
            >
        </div>
        <div class="flex items-center gap-1.5">
            <button
                type="button"
                @click="regionFilter = 'all'"
                class="px-3 h-10 rounded-xl text-xs font-extrabold border transition"
                :class="regionFilter === 'all'
                    ? 'bg-[#0F172A] text-white border-[#0F172A]'
                    : 'bg-slate-50 dark:bg-dark-surface text-slate-700 dark:text-slate-300 border-slate-200 dark:border-dark-outline'"
            >الكل (<span x-text="regions.length">0</span>)</button>
            <button
                type="button"
                @click="regionFilter = 'active'"
                class="px-3 h-10 rounded-xl text-xs font-extrabold border transition"
                :class="regionFilter === 'active'
                    ? 'bg-emerald-600 text-white border-emerald-600'
                    : 'bg-slate-50 dark:bg-dark-surface text-slate-700 dark:text-slate-300 border-slate-200 dark:border-dark-outline'"
            >المفعّلة فقط</button>
        </div>
    </div>

    {{-- Regions Cards / Grid --}}
    <div x-show="filteredRegions.length === 0" class="rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-8 text-center text-xs font-bold text-slate-400">
        لا توجد مناطق مطابقة لخيارات البحث.
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
        <template x-for="region in filteredRegions" :key="region.id">
            <div class="rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-4 shadow-xs flex flex-col justify-between gap-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate" x-text="region.name"></h3>
                            <span
                                x-show="region.pending_sync"
                                class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 text-[10px] font-extrabold"
                            >بانتظار المزامنة</span>
                        </div>
                        <div class="mt-1.5 flex items-center gap-3 text-[11px] font-bold text-slate-500 dark:text-slate-400 tabular-nums">
                            <span>البقالات: <strong class="text-slate-800 dark:text-slate-200" x-text="region.customers_count || 0">0</strong></span>
                            <span>الموزعون: <strong class="text-slate-800 dark:text-slate-200" x-text="region.distributors_count || 0">0</strong></span>
                        </div>
                    </div>

                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold shrink-0"
                        :class="region.is_active
                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                            : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'"
                        x-text="region.is_active ? 'مفعّلة' : 'معطّلة'"
                    ></span>
                </div>

                <div class="pt-2.5 border-t border-slate-100 dark:border-dark-outline flex items-center gap-2">
                    <button
                        type="button"
                        @click="openEditRegionModal(region)"
                        class="admin-tap flex-1 h-9 rounded-xl bg-slate-100 dark:bg-dark-surface-high hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-extrabold"
                    >تعديل</button>

                    <button
                        type="button"
                        @click="submitToggleRegion(region)"
                        class="admin-tap flex-1 h-9 rounded-xl border text-xs font-extrabold"
                        :class="region.is_active
                            ? 'border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40'
                            : 'border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40'"
                        x-text="region.is_active ? 'تعطيل المنطقة' : 'تفعيل المنطقة'"
                    ></button>
                </div>
            </div>
        </template>
    </div>
</section>
