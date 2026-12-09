<section x-cloak x-show="activeTab === 'regions'" class="space-y-5">
    {{-- TailAdmin Toolbar Card --}}
    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-col md:flex-row md:items-center justify-between gap-3">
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
                x-model="regionSearch"
                placeholder="ابحث باسم المنطقة أو خط السير..."
                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pr-9 pl-3.5 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
            >
        </div>

        <div class="flex items-center justify-between md:justify-end gap-2 flex-wrap">
            <div class="inline-flex rounded-xl bg-[#F1F5F9] dark:bg-[#1A222C] p-1 border border-[#E2E8F0] dark:border-[#2E3A47]">
                <button
                    type="button"
                    @click="regionFilter = 'all'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition tabular-nums"
                    :class="regionFilter === 'all'
                        ? 'bg-white dark:bg-[#24303F] text-[#1C2434] dark:text-white shadow-xs'
                        : 'text-[#64748B] dark:text-[#94A3B8]'"
                >الكل (<span x-text="regions.length">0</span>)</button>
                <button
                    type="button"
                    @click="regionFilter = 'active'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition"
                    :class="regionFilter === 'active'
                        ? 'bg-white dark:bg-[#24303F] text-[#059669] dark:text-[#10B981] shadow-xs'
                        : 'text-[#64748B] dark:text-[#94A3B8]'"
                >المفعّلة فقط</button>
            </div>

            <button
                type="button"
                @click="openCreateRegionModal()"
                class="admin-tap h-10 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold shadow-xs inline-flex items-center gap-1.5 shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                </svg>
                <span>إضافة منطقة جديدة</span>
            </button>
        </div>
    </div>

    {{-- Empty State --}}
    <div x-show="filteredRegions.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center space-y-2">
        <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">لا توجد مناطق مطابقة</div>
        <p class="text-xs text-[#64748B] dark:text-[#94A3B8]">جرّب تعديل نص البحث أو إزالة الفلتر، أو أضف منطقة جديدة.</p>
    </div>

    {{-- Desktop TailAdmin Data Table (md+) --}}
    <div x-show="filteredRegions.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-semibold text-[#64748B] dark:text-slate-300">
                        <th class="py-3.5 px-4">المنطقة / خط السير</th>
                        <th class="py-3.5 px-4 text-center">عدد البقالات</th>
                        <th class="py-3.5 px-4 text-center">الموزعون المعينون</th>
                        <th class="py-3.5 px-4 text-center">الحالة</th>
                        <th class="py-3.5 px-4 text-left">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] text-xs">
                    <template x-for="region in filteredRegions" :key="region.id">
                        <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-extrabold text-sm text-[#1C2434] dark:text-white" x-text="region.name"></span>
                                    <span
                                        x-show="region.pending_sync"
                                        class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-bold"
                                    >بانتظار المزامنة</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-extrabold text-[#1C2434] dark:text-white tabular-nums" x-text="region.customers_count || 0">0</td>
                            <td class="py-3.5 px-4 text-center font-extrabold text-[#1C2434] dark:text-white tabular-nums" x-text="region.distributors_count || 0">0</td>
                            <td class="py-3.5 px-4 text-center">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                                    :class="region.is_active
                                        ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                                        : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="region.is_active ? 'bg-[#10B981]' : 'bg-[#E11D48]'"></span>
                                    <span x-text="region.is_active ? 'مفعّلة' : 'معطّلة'"></span>
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        @click="openEditRegionModal(region)"
                                        title="تعديل المنطقة"
                                        class="admin-tap px-3 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] hover:bg-slate-200 dark:hover:bg-slate-600 text-[#1C2434] dark:text-white font-bold inline-flex items-center gap-1.5"
                                    >
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" />
                                        </svg>
                                        <span>تعديل</span>
                                    </button>

                                    <button
                                        type="button"
                                        @click="submitToggleRegion(region)"
                                        class="admin-tap px-3 h-8 rounded-lg border font-bold"
                                        :class="region.is_active
                                            ? 'border-rose-200 dark:border-rose-500/30 text-[#E11D48] dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/10'
                                            : 'border-emerald-200 dark:border-emerald-500/30 text-[#059669] dark:text-[#10B981] hover:bg-emerald-50 dark:hover:bg-emerald-500/10'"
                                        x-text="region.is_active ? 'تعطيل' : 'تفعيل'"
                                    ></button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Stacked Cards (<md) --}}
    <div x-show="filteredRegions.length > 0" class="md:hidden grid grid-cols-1 gap-3">
        <template x-for="region in filteredRegions" :key="region.id">
            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white truncate" x-text="region.name"></h3>
                            <span
                                x-show="region.pending_sync"
                                class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-bold"
                            >بانتظار المزامنة</span>
                        </div>
                        <div class="mt-1.5 flex items-center gap-3 text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] tabular-nums">
                            <span>البقالات: <strong class="text-[#1C2434] dark:text-white" x-text="region.customers_count || 0">0</strong></span>
                            <span>الموزعون: <strong class="text-[#1C2434] dark:text-white" x-text="region.distributors_count || 0">0</strong></span>
                        </div>
                    </div>

                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0"
                        :class="region.is_active
                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                            : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                        x-text="region.is_active ? 'مفعّلة' : 'معطّلة'"
                    ></span>
                </div>

                <div class="pt-2.5 border-t border-[#E2E8F0] dark:border-[#2E3A47] flex items-center gap-2">
                    <button
                        type="button"
                        @click="openEditRegionModal(region)"
                        class="admin-tap flex-1 h-9 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-bold"
                    >تعديل</button>

                    <button
                        type="button"
                        @click="submitToggleRegion(region)"
                        class="admin-tap flex-1 h-9 rounded-lg border text-xs font-bold"
                        :class="region.is_active
                            ? 'border-rose-200 dark:border-rose-500/30 text-[#E11D48] dark:text-rose-300'
                            : 'border-emerald-200 dark:border-emerald-500/30 text-[#059669] dark:text-[#10B981]'"
                        x-text="region.is_active ? 'تعطيل المنطقة' : 'تفعيل المنطقة'"
                    ></button>
                </div>
            </div>
        </template>
    </div>
</section>
