<section x-cloak x-show="activeTab === 'auditLogs'" class="space-y-5">
    {{-- Audit Toolbar & Severity Pills --}}
    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="inline-flex rounded-xl bg-[#F1F5F9] dark:bg-[#1A222C] p-1 border border-[#E2E8F0] dark:border-[#2E3A47] flex-wrap">
                <button
                    type="button"
                    @click="auditFilters.severity = ''; loadAuditLogsFromServer(1)"
                    class="px-3.5 h-8 rounded-lg text-xs font-extrabold transition"
                    :class="auditFilters.severity === '' ? 'bg-white dark:bg-[#24303F] text-[#1C2434] dark:text-white shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >الكل</button>
                <button
                    type="button"
                    @click="auditFilters.severity = 'danger'; loadAuditLogsFromServer(1)"
                    class="px-3.5 h-8 rounded-lg text-xs font-extrabold transition"
                    :class="auditFilters.severity === 'danger' ? 'bg-white dark:bg-[#24303F] text-[#E11D48] dark:text-rose-400 shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >حرج</button>
                <button
                    type="button"
                    @click="auditFilters.severity = 'warning'; loadAuditLogsFromServer(1)"
                    class="px-3.5 h-8 rounded-lg text-xs font-extrabold transition"
                    :class="auditFilters.severity === 'warning' ? 'bg-white dark:bg-[#24303F] text-[#D97706] dark:text-amber-300 shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >تحذير</button>
                <button
                    type="button"
                    @click="auditFilters.severity = 'normal'; loadAuditLogsFromServer(1)"
                    class="px-3.5 h-8 rounded-lg text-xs font-extrabold transition"
                    :class="auditFilters.severity === 'normal' ? 'bg-white dark:bg-[#24303F] text-[#059669] dark:text-[#10B981] shadow-xs' : 'text-[#64748B] dark:text-[#94A3B8]'"
                >عادي</button>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <span
                    x-show="!isOnline"
                    class="px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[11px] font-extrabold"
                >وضع الأوفلاين: تصفية محلية لآخر 50 سجل</span>

                <button
                    type="button"
                    @click="exportAuditLogsCsv()"
                    class="admin-tap h-9 px-3.5 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] hover:border-[#059669] text-[#1C2434] dark:text-slate-200 text-xs font-extrabold inline-flex items-center gap-1.5"
                >
                    <svg class="w-4 h-4 text-[#059669] dark:text-[#10B981]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" />
                    </svg>
                    <span>تصدير Excel CSV</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
            <div class="lg:col-span-2 relative">
                <span class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-[#64748B] dark:text-[#94A3B8]">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                    </svg>
                </span>
                <input
                    type="search"
                    x-model="auditFilters.search"
                    @input.debounce.350ms="loadAuditLogsFromServer(1)"
                    placeholder="ابحث في تفاصيل الحدث أو اسم المنفّذ..."
                    class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pr-9 pl-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
                >
            </div>

            <select
                x-model="auditFilters.action"
                @change="loadAuditLogsFromServer(1)"
                class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
            >
                <option value="">كل أنواع الأحداث</option>
                <template x-for="act in availableAuditActions" :key="act.value">
                    <option :value="act.value" x-text="act.label"></option>
                </template>
            </select>

            <input
                type="date"
                x-model="auditFilters.date_from"
                @change="loadAuditLogsFromServer(1)"
                title="من تاريخ"
                class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold tabular-nums text-[#1C2434] dark:text-[#F1F5F9]"
            >

            <input
                type="date"
                x-model="auditFilters.date_to"
                @change="loadAuditLogsFromServer(1)"
                title="إلى تاريخ"
                class="h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] px-3 text-xs font-bold tabular-nums text-[#1C2434] dark:text-[#F1F5F9]"
            >
        </div>
    </div>

    <div x-show="auditLoading" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-8 text-center text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">
        جاري تحميل سجل التدقيق...
    </div>

    <div x-show="!auditLoading && displayedAuditLogs.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center space-y-2">
        <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">لا توجد سجلات تدقيق مطابقة</div>
        <p class="text-xs text-[#64748B] dark:text-[#94A3B8]">جرّب تغيير مستوى الخطورة أو نوع الحدث أو التاريخ.</p>
    </div>

    {{-- Desktop Table --}}
    <div x-show="!auditLoading && displayedAuditLogs.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-semibold text-[#64748B] dark:text-slate-300">
                        <th class="py-3.5 px-4">الدرجة</th>
                        <th class="py-3.5 px-4">الحدث والتفاصيل</th>
                        <th class="py-3.5 px-4">المنفّذ</th>
                        <th class="py-3.5 px-4">الكيان</th>
                        <th class="py-3.5 px-4 text-left">التاريخ والوقت</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] text-xs">
                    <template x-for="log in displayedAuditLogs" :key="log.id">
                        <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold"
                                    :class="log.severity === 'danger' || log.is_red_flag
                                        ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'
                                        : (log.severity === 'warning'
                                            ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300'
                                            : 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]')"
                                    x-text="log.severity_label || (log.is_red_flag ? 'حرج' : 'عادي')"
                                ></span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-extrabold text-[#1C2434] dark:text-white" x-text="log.action_label"></div>
                                <div class="text-[11.5px] text-[#64748B] dark:text-[#94A3B8] mt-0.5" x-text="log.summary"></div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-[#1C2434] dark:text-slate-200" x-text="log.actor_name || 'النظام'"></div>
                                <div x-show="log.actor_role" class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]" x-text="log.actor_role === 'admin' ? 'إدارة' : 'موزع'"></div>
                            </td>
                            <td class="py-3.5 px-4 text-[11px] font-bold text-[#64748B] dark:text-[#94A3B8] tabular-nums" dir="ltr">
                                <span x-text="(log.entity_type || '') + (log.entity_id ? ' #' + log.entity_id : '')"></span>
                            </td>
                            <td class="py-3.5 px-4 text-left text-[11px] text-[#64748B] dark:text-[#94A3B8] tabular-nums" x-text="formatDateTime(log.created_at)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile Cards --}}
    <div x-show="!auditLoading && displayedAuditLogs.length > 0" class="md:hidden space-y-3">
        <template x-for="log in displayedAuditLogs" :key="log.id">
            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-[#1C2434] dark:text-white" x-text="log.action_label"></span>
                    <span
                        class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                        :class="log.severity === 'danger' || log.is_red_flag
                            ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'
                            : (log.severity === 'warning'
                                ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300'
                                : 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]')"
                        x-text="log.severity_label || (log.is_red_flag ? 'حرج' : 'عادي')"
                    ></span>
                </div>
                <p class="text-xs text-[#64748B] dark:text-[#94A3B8]" x-text="log.summary"></p>
                <div class="flex items-center justify-between text-[11px] text-[#64748B] dark:text-[#94A3B8] pt-1 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
                    <span x-text="log.actor_name || 'النظام'"></span>
                    <span class="tabular-nums" x-text="formatDateTime(log.created_at)"></span>
                </div>
            </div>
        </template>
    </div>

    {{-- Pagination (Online) --}}
    <div x-show="isOnline && auditPagination.last_page > 1" class="flex items-center justify-between gap-3 rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] px-4 py-3 text-xs font-bold">
        <div class="text-[#64748B] dark:text-[#94A3B8] tabular-nums">
            صفحة <span x-text="auditPagination.current_page">1</span> من <span x-text="auditPagination.last_page">1</span> (<span x-text="auditPagination.total">0</span> سجل)
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                :disabled="auditPagination.current_page <= 1"
                @click="loadAuditLogsFromServer(auditPagination.current_page - 1)"
                class="h-8 px-3 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white disabled:opacity-40"
            >السابق</button>
            <button
                type="button"
                :disabled="auditPagination.current_page >= auditPagination.last_page"
                @click="loadAuditLogsFromServer(auditPagination.current_page + 1)"
                class="h-8 px-3 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white disabled:opacity-40"
            >التالي</button>
        </div>
    </div>
</section>
