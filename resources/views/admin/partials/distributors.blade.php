<section x-cloak x-show="activeTab === 'distributors'" class="space-y-5">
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
                x-model="distributorSearch"
                placeholder="ابحث باسم الموزع أو رقم الهاتف أو المنطقة..."
                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pr-9 pl-3.5 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
            >
        </div>

        <div class="flex items-center justify-between md:justify-end gap-2 flex-wrap">
            <div class="inline-flex rounded-xl bg-[#F1F5F9] dark:bg-[#1A222C] p-1 border border-[#E2E8F0] dark:border-[#2E3A47]">
                <button
                    type="button"
                    @click="distributorFilter = 'all'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition tabular-nums"
                    :class="distributorFilter === 'all'
                        ? 'bg-white dark:bg-[#24303F] text-[#1C2434] dark:text-white shadow-xs'
                        : 'text-[#64748B] dark:text-[#94A3B8]'"
                >الكل (<span x-text="distributors.length">0</span>)</button>
                <button
                    type="button"
                    @click="distributorFilter = 'active'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition"
                    :class="distributorFilter === 'active'
                        ? 'bg-white dark:bg-[#24303F] text-[#059669] dark:text-[#10B981] shadow-xs'
                        : 'text-[#64748B] dark:text-[#94A3B8]'"
                >النشطون فقط</button>
            </div>

            <button
                type="button"
                @click="openCreateDistributorModal()"
                class="admin-tap h-10 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold shadow-xs inline-flex items-center gap-1.5 shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                </svg>
                <span>إضافة موزع جديد</span>
            </button>
        </div>
    </div>

    {{-- Empty state --}}
    <div x-show="filteredDistributors.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center space-y-2">
        <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">لا يوجد موزعون مطابقون</div>
        <p class="text-xs text-[#64748B] dark:text-[#94A3B8]">جرّب تعديل معايير البحث أو إضافة موزع جديد وربطه بخط السير.</p>
    </div>

    {{-- Desktop TailAdmin Data Table (md+) --}}
    <div x-show="filteredDistributors.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-semibold text-[#64748B] dark:text-slate-300">
                        <th class="py-3.5 px-4">الموزع والهاتف</th>
                        <th class="py-3.5 px-4">مناطق خط السير</th>
                        <th class="py-3.5 px-4">قفل الجهاز والدورة</th>
                        <th class="py-3.5 px-4 text-center">الحالة</th>
                        <th class="py-3.5 px-4 text-left">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] text-xs">
                    <template x-for="dist in filteredDistributors" :key="dist.id">
                        <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <button
                                        type="button"
                                        @click="openDistributorProfile(dist)"
                                        class="group inline-flex items-center gap-1.5 font-extrabold text-sm text-[#1C2434] dark:text-white hover:text-[#059669] dark:hover:text-[#10B981] hover:underline text-right"
                                        title="فتح الملف التشغيلي والمالي للموزع"
                                    >
                                        <span x-text="dist.name"></span>
                                        <svg class="w-3.5 h-3.5 opacity-60 group-hover:opacity-100 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
                                        </svg>
                                    </button>
                                    <span
                                        x-show="dist.pending_sync"
                                        class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-bold"
                                    >بانتظار المزامنة</span>
                                </div>
                                <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-1 tabular-nums">
                                    <span dir="ltr" x-text="dist.phone_local || dist.phone"></span>
                                    • <strong class="text-[#1C2434] dark:text-slate-200" x-text="dist.customers_count || 0">0</strong> بقالة
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5 flex-wrap max-w-xs">
                                    <template x-if="!distributorHasActiveRoute(dist)">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 border border-amber-300/80 dark:border-amber-500/35 text-[#D97706] dark:text-amber-300 text-[11px] font-extrabold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#D97706] dark:bg-amber-300"></span>
                                            <span>بدون خط سير</span>
                                        </span>
                                    </template>
                                    <template x-for="reg in (dist.assigned_regions || [])" :key="reg.id">
                                        <span
                                            class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border"
                                            :class="reg.is_active === false
                                                ? 'bg-slate-100 dark:bg-[#1A222C] text-[#64748B] dark:text-[#94A3B8] border-[#E2E8F0] dark:border-[#2E3A47] opacity-70'
                                                : 'bg-[#F1F5F9] dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200 border-[#E2E8F0] dark:border-[#2E3A47]'"
                                            x-text="reg.is_active === false ? (reg.name + ' (معطّلة)') : reg.name"
                                        ></span>
                                    </template>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 space-y-1">
                                <div>
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold"
                                        :class="dist.has_device_lock
                                            ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300'
                                            : 'bg-slate-100 dark:bg-[#313D4A] text-[#64748B] dark:text-[#94A3B8]'"
                                    >
                                        <span x-text="dist.has_device_lock ? 'مرتبط بجهاز' : 'غير مرتبط'"></span>
                                        <span x-show="dist.has_device_lock && dist.device_id_preview" class="opacity-75 mx-1 tabular-nums" dir="ltr" x-text="'(' + dist.device_id_preview + ')'"></span>
                                    </span>
                                </div>
                                <div class="text-[11px] font-semibold tabular-nums" :class="dist.active_cycle ? 'text-[#059669] dark:text-[#10B981]' : 'text-[#64748B] dark:text-[#94A3B8]'" x-text="dist.active_cycle ? ('دورة مفتوحة #' + dist.active_cycle.id) : 'لا توجد دورة مفتوحة'"></div>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                                    :class="dist.is_active
                                        ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                                        : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="dist.is_active ? 'bg-[#10B981]' : 'bg-[#E11D48]'"></span>
                                    <span x-text="dist.is_active ? 'نشط' : 'موقوف'"></span>
                                </span>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                    <button
                                        type="button"
                                        @click="openDistributorProfile(dist)"
                                        class="admin-tap px-2.5 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 hover:bg-[#059669] hover:text-white text-[#059669] dark:text-[#10B981] font-extrabold"
                                    >الملف</button>

                                    <button
                                        type="button"
                                        x-show="dist.active_cycle && String(dist.active_cycle.id).indexOf('offline_') !== 0"
                                        @click="openCycleAuditModalById(dist.active_cycle.id)"
                                        class="admin-tap px-2.5 h-8 rounded-lg bg-[#059669] hover:bg-[#047857] text-white font-bold"
                                    >الدورة النشطة</button>

                                    <button
                                        type="button"
                                        x-show="!dist.active_cycle && dist.is_active && String(dist.id).indexOf('offline_') !== 0"
                                        @click="openNewCycleModal(dist.id)"
                                        class="admin-tap px-2.5 h-8 rounded-lg border border-emerald-300 dark:border-emerald-500/40 text-[#059669] dark:text-[#10B981] hover:bg-emerald-50 dark:hover:bg-emerald-500/10 font-bold"
                                    >فتح دورة</button>

                                    <button
                                        type="button"
                                        @click="openEditDistributorModal(dist)"
                                        title="تعديل البيانات وتعيين خط السير"
                                        class="admin-tap px-2.5 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] hover:bg-slate-200 dark:hover:bg-slate-600 text-[#1C2434] dark:text-white font-bold"
                                    >تعديل والخط</button>

                                    <button
                                        type="button"
                                        @click="openResetDeviceModal(dist)"
                                        :disabled="!dist.has_device_lock"
                                        title="تصفير قفل الجهاز (Reset Device)"
                                        class="admin-tap px-2.5 h-8 rounded-lg border border-amber-300 dark:border-amber-500/35 text-[#D97706] dark:text-amber-300 font-bold hover:bg-amber-50 dark:hover:bg-amber-500/10 disabled:opacity-40"
                                    >تصفير الجهاز</button>

                                    <button
                                        type="button"
                                        @click="submitToggleDistributor(dist)"
                                        class="admin-tap px-2.5 h-8 rounded-lg border font-bold"
                                        :class="dist.is_active
                                            ? 'border-rose-200 dark:border-rose-500/30 text-[#E11D48] dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/10'
                                            : 'border-emerald-200 dark:border-emerald-500/30 text-[#059669] dark:text-[#10B981] hover:bg-emerald-50 dark:hover:bg-emerald-500/10'"
                                        x-text="dist.is_active ? 'تعطيل' : 'تفعيل'"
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
    <div x-show="filteredDistributors.length > 0" class="md:hidden grid grid-cols-1 gap-3.5">
        <template x-for="dist in filteredDistributors" :key="dist.id">
            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <button
                                type="button"
                                @click="openDistributorProfile(dist)"
                                class="inline-flex items-center gap-1 text-sm font-extrabold text-[#1C2434] dark:text-white hover:text-[#059669] dark:hover:text-[#10B981] hover:underline text-right"
                            >
                                <span x-text="dist.name"></span>
                                <svg class="w-3.5 h-3.5 opacity-60 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
                                </svg>
                            </button>
                            <span
                                x-show="dist.pending_sync"
                                class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-bold"
                            >بانتظار المزامنة</span>
                        </div>
                        <div class="text-xs font-semibold text-[#64748B] dark:text-[#94A3B8] mt-0.5 tabular-nums">
                            هاتف: <span dir="ltr" x-text="dist.phone_local || dist.phone"></span>
                            • البقالات: <strong class="text-[#1C2434] dark:text-white" x-text="dist.customers_count || 0">0</strong>
                        </div>
                    </div>

                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0"
                        :class="dist.is_active
                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                            : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                        x-text="dist.is_active ? 'نشط' : 'موقوف'"
                    ></span>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <span
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold border"
                        :class="dist.has_device_lock
                            ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 border-amber-200 dark:border-amber-500/30'
                            : 'bg-[#F8FAFC] dark:bg-[#1A222C] text-[#64748B] dark:text-[#94A3B8] border-[#E2E8F0] dark:border-[#2E3A47]'"
                    >
                        <span x-text="dist.has_device_lock ? 'مرتبط بجهاز' : 'غير مرتبط بجهاز'"></span>
                        <span x-show="dist.has_device_lock && dist.device_id_preview" class="opacity-75 mx-1 tabular-nums" dir="ltr" x-text="'(' + dist.device_id_preview + ')'"></span>
                    </span>

                    <span
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold border"
                        :class="dist.active_cycle
                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] border-emerald-200 dark:border-emerald-500/30'
                            : 'bg-[#F8FAFC] dark:bg-[#1A222C] text-[#64748B] dark:text-[#94A3B8] border-[#E2E8F0] dark:border-[#2E3A47]'"
                        x-text="dist.active_cycle ? ('دورة مفتوحة #' + dist.active_cycle.id) : 'لا توجد دورة مفتوحة'"
                    ></span>
                </div>

                <div class="flex items-center gap-1.5 flex-wrap">
                    <template x-if="!distributorHasActiveRoute(dist)">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 border border-amber-300/80 dark:border-amber-500/35 text-[#D97706] dark:text-amber-300 text-[11px] font-extrabold">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#D97706] dark:bg-amber-300"></span>
                            <span>بدون خط سير</span>
                        </span>
                    </template>
                    <template x-for="reg in (dist.assigned_regions || [])" :key="reg.id">
                        <span
                            class="px-2.5 py-0.5 rounded-md text-[11px] font-bold border"
                            :class="reg.is_active === false
                                ? 'bg-slate-100 dark:bg-[#1A222C] text-[#64748B] dark:text-[#94A3B8] border-[#E2E8F0] dark:border-[#2E3A47] opacity-70'
                                : 'bg-[#F1F5F9] dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200 border-[#E2E8F0] dark:border-[#2E3A47]'"
                            x-text="reg.is_active === false ? (reg.name + ' (معطّلة)') : reg.name"
                        ></span>
                    </template>
                </div>

                <div class="pt-2.5 border-t border-[#E2E8F0] dark:border-[#2E3A47] grid grid-cols-2 sm:grid-cols-5 gap-2">
                    <button
                        type="button"
                        @click="openDistributorProfile(dist)"
                        class="admin-tap h-9 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] text-[11px] font-extrabold"
                    >الملف</button>

                    <button
                        type="button"
                        x-show="dist.active_cycle && String(dist.active_cycle.id).indexOf('offline_') !== 0"
                        @click="openCycleAuditModalById(dist.active_cycle.id)"
                        class="admin-tap h-9 rounded-lg bg-[#059669] text-white text-[11px] font-bold"
                    >الدورة النشطة</button>

                    <button
                        type="button"
                        x-show="!dist.active_cycle && dist.is_active && String(dist.id).indexOf('offline_') !== 0"
                        @click="openNewCycleModal(dist.id)"
                        class="admin-tap h-9 rounded-lg border border-emerald-300 dark:border-emerald-500/40 text-[#059669] dark:text-[#10B981] text-[11px] font-bold"
                    >فتح دورة</button>

                    <button
                        type="button"
                        @click="openEditDistributorModal(dist)"
                        class="admin-tap h-9 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-[11px] font-bold"
                    >تعديل والخط</button>

                    <button
                        type="button"
                        @click="openResetDeviceModal(dist)"
                        :disabled="!dist.has_device_lock"
                        class="admin-tap h-9 rounded-lg border border-amber-300 dark:border-amber-500/35 text-[#D97706] dark:text-amber-300 text-[11px] font-bold disabled:opacity-40"
                    >تصفير الجهاز</button>

                    <button
                        type="button"
                        @click="submitToggleDistributor(dist)"
                        class="admin-tap h-9 rounded-lg border text-[11px] font-bold"
                        :class="dist.is_active
                            ? 'border-rose-200 dark:border-rose-500/30 text-[#E11D48] dark:text-rose-300'
                            : 'border-emerald-200 dark:border-emerald-500/30 text-[#059669] dark:text-[#10B981]'"
                        x-text="dist.is_active ? 'تعطيل' : 'تفعيل'"
                    ></button>
                </div>
            </div>
        </template>
    </div>
</section>
