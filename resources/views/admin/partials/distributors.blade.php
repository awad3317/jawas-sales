<section x-cloak x-show="activeTab === 'distributors'" class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">الموزعون وربط خطوط السير</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                إنشاء حسابات الموزعين، ربط مناطق خط السير (distributor_region)، وتصفير قفل الجهاز
            </p>
        </div>

        <button
            type="button"
            @click="openCreateDistributorModal()"
            class="admin-tap px-4 h-10 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs shrink-0"
        >
            + إضافة موزع جديد
        </button>
    </div>

    {{-- Search & Filter --}}
    <div class="rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-3 flex flex-col sm:flex-row gap-2.5">
        <div class="relative flex-1">
            <input
                type="search"
                inputmode="search"
                x-model="distributorSearch"
                placeholder="ابحث باسم الموزع أو رقم الهاتف أو المنطقة..."
                class="w-full h-10 rounded-xl border border-slate-300 dark:border-dark-outline bg-slate-50 dark:bg-slate-900 px-3.5 text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:border-emerald-600"
            >
        </div>
        <div class="flex items-center gap-1.5">
            <button
                type="button"
                @click="distributorFilter = 'all'"
                class="px-3 h-10 rounded-xl text-xs font-extrabold border transition"
                :class="distributorFilter === 'all'
                    ? 'bg-[#0F172A] text-white border-[#0F172A]'
                    : 'bg-slate-50 dark:bg-dark-surface text-slate-700 dark:text-slate-300 border-slate-200 dark:border-dark-outline'"
            >الكل (<span x-text="distributors.length">0</span>)</button>
            <button
                type="button"
                @click="distributorFilter = 'active'"
                class="px-3 h-10 rounded-xl text-xs font-extrabold border transition"
                :class="distributorFilter === 'active'
                    ? 'bg-emerald-600 text-white border-emerald-600'
                    : 'bg-slate-50 dark:bg-dark-surface text-slate-700 dark:text-slate-300 border-slate-200 dark:border-dark-outline'"
            >النشطون فقط</button>
        </div>
    </div>

    {{-- Empty state --}}
    <div x-show="filteredDistributors.length === 0" class="rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-8 text-center text-xs font-bold text-slate-400">
        لا يوجد موزعون مطابقون لخيارات البحث.
    </div>

    {{-- Distributors Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
        <template x-for="dist in filteredDistributors" :key="dist.id">
            <div class="rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline p-4 shadow-xs space-y-3">
                {{-- Top Header --}}
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="dist.name"></h3>
                            <span
                                x-show="dist.pending_sync"
                                class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 text-[10px] font-extrabold"
                            >بانتظار المزامنة</span>
                        </div>
                        <div class="text-xs font-bold text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                            هاتف: <span dir="ltr" x-text="dist.phone_local || dist.phone"></span>
                            • البقالات على الخط: <strong class="text-slate-700 dark:text-slate-200" x-text="dist.customers_count || 0">0</strong>
                        </div>
                    </div>

                    <div class="flex flex-col items-end gap-1 shrink-0">
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold"
                            :class="dist.is_active
                                ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                                : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'"
                            x-text="dist.is_active ? 'نشط' : 'موقوف'"
                        ></span>
                    </div>
                </div>

                {{-- Badges: Device Lock + Active Settlement Cycle --}}
                <div class="flex items-center gap-2 flex-wrap">
                    <span
                        class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold border"
                        :class="dist.has_device_lock
                            ? 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800'
                            : 'bg-slate-50 dark:bg-dark-surface text-slate-600 dark:text-slate-300 border-slate-200 dark:border-dark-outline'"
                    >
                        <span x-text="dist.has_device_lock ? 'مرتبط بجهاز' : 'غير مرتبط بجهاز'"></span>
                        <span x-show="dist.has_device_lock && dist.device_id_preview" class="opacity-75 mx-1" dir="ltr" x-text="'(' + dist.device_id_preview + ')'"></span>
                    </span>

                    <span
                        class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold border"
                        :class="dist.active_cycle
                            ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                            : 'bg-slate-50 dark:bg-dark-surface text-slate-500 dark:text-slate-400 border-slate-200 dark:border-dark-outline'"
                        x-text="dist.active_cycle ? ('دورة مفتوحة #' + dist.active_cycle.id) : 'لا توجد دورة مفتوحة'"
                    ></span>
                </div>

                {{-- Assigned Regions Chips --}}
                <div class="space-y-1.5">
                    <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">مناطق خط السير المعينة:</div>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <template x-if="!dist.assigned_regions || dist.assigned_regions.length === 0">
                            <span class="text-[11px] font-bold text-rose-600 dark:text-rose-400">لم تُعيّن مناطق بعد</span>
                        </template>
                        <template x-for="reg in (dist.assigned_regions || [])" :key="reg.id">
                            <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-dark-surface-high text-slate-800 dark:text-slate-200 text-[11px] font-extrabold border border-slate-200 dark:border-dark-outline" x-text="reg.name"></span>
                        </template>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="pt-2.5 border-t border-slate-100 dark:border-dark-outline grid grid-cols-3 gap-2">
                    <button
                        type="button"
                        @click="openEditDistributorModal(dist)"
                        class="admin-tap h-9 rounded-xl bg-slate-100 dark:bg-dark-surface-high hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-[11px] font-extrabold"
                    >تعديل والخط</button>

                    <button
                        type="button"
                        @click="openResetDeviceModal(dist)"
                        :disabled="!dist.has_device_lock"
                        class="admin-tap h-9 rounded-xl border border-amber-300 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-[11px] font-extrabold hover:bg-amber-50 dark:hover:bg-amber-950/40 disabled:opacity-45"
                    >تصفير الجهاز</button>

                    <button
                        type="button"
                        @click="submitToggleDistributor(dist)"
                        class="admin-tap h-9 rounded-xl border text-[11px] font-extrabold"
                        :class="dist.is_active
                            ? 'border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40'
                            : 'border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40'"
                        x-text="dist.is_active ? 'تعطيل الحساب' : 'تفعيل الحساب'"
                    ></button>
                </div>
            </div>
        </template>
    </div>
</section>
