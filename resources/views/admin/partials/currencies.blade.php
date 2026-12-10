<section x-cloak x-show="activeTab === 'currencies'" class="space-y-5">
    {{-- Info Header Card --}}
    <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-extrabold text-[#1C2434] dark:text-white">إدارة العملات وأسعار الصرف مقابل الريال اليمني (YER)</h2>
            <p class="text-[11px] text-[#64748B] dark:text-[#94A3B8] mt-0.5">
                أي تعديل على أسعار الصرف يُسجّل في سجل الأسعار والتدقيق ويُحدّث تلقائياً لدى الموزعين عند المزامنة.
            </p>
        </div>

        <span class="px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] text-xs font-extrabold tabular-nums">
            <span x-text="currencies.length">0</span> عملات معتمدة
        </span>
    </div>

    {{-- Currency Cards Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <template x-for="curr in currencies" :key="curr.code">
            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-col justify-between space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div
                            class="w-12 h-12 rounded-xl flex items-center justify-center font-extrabold text-sm tracking-wide shrink-0 tabular-nums"
                            :class="curr.is_base
                                ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] border border-emerald-200 dark:border-emerald-500/30'
                                : 'bg-indigo-50 dark:bg-[#3C50E0]/15 text-[#3C50E0] dark:text-indigo-300 border border-indigo-200 dark:border-[#3C50E0]/30'"
                            dir="ltr"
                            x-text="curr.code"
                        ></div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white truncate" x-text="curr.name_ar || curr.name"></h3>
                                <span
                                    x-show="curr.pending_sync"
                                    class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-bold"
                                >بانتظار المزامنة</span>
                            </div>
                            <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-0.5">
                                الرمز: <strong class="text-[#1C2434] dark:text-slate-200" x-text="curr.symbol"></strong>
                            </div>
                        </div>
                    </div>

                    <span
                        class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0"
                        :class="curr.is_base
                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                            : (curr.is_active
                                ? 'bg-slate-100 dark:bg-[#313D4A] text-[#1C2434] dark:text-slate-200'
                                : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300')"
                        x-text="curr.is_base ? 'عملة الأساس' : (curr.is_active ? 'مفعّلة' : 'معطّلة')"
                    ></span>
                </div>

                {{-- Rate Display Box --}}
                <div class="rounded-xl bg-[#F7F9FC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] p-3.5 space-y-1.5">
                    <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8]">سعر الصرف المعتمد</div>
                    <div class="flex items-baseline justify-between gap-2 tabular-nums">
                        <span class="text-lg font-extrabold text-[#1C2434] dark:text-white" dir="ltr">
                            1 <span x-text="curr.code"></span> =
                            <span class="text-[#059669] dark:text-[#10B981]" x-text="formatExchangeRate(curr.exchange_rate)"></span>
                        </span>
                        <span class="text-xs font-bold text-[#64748B] dark:text-[#94A3B8]">ر.ي</span>
                    </div>
                    <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8] tabular-nums flex items-center justify-between gap-2 pt-1 border-t border-[#E2E8F0]/70 dark:border-[#2E3A47]">
                        <span>آخر تحديث: <span x-text="curr.updated_at ? formatDateTime(curr.updated_at) : '—'"></span></span>
                        <span x-show="curr.updated_by_name" x-text="curr.updated_by_name"></span>
                    </div>
                </div>

                {{-- Action --}}
                <div class="pt-1">
                    <template x-if="curr.is_base">
                        <div class="h-10 rounded-xl bg-[#F1F5F9] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] text-[#64748B] dark:text-[#94A3B8] text-xs font-bold flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85">
                                <rect x="3" y="11" width="18" height="11" rx="2" />
                                <path stroke-linecap="round" d="M7 11V7a5 5 0 0110 0v4" />
                            </svg>
                            <span>ثابتة كعملة أساس للنظام (1.00 ر.ي)</span>
                        </div>
                    </template>

                    <template x-if="!curr.is_base">
                        <button
                            type="button"
                            @click="openEditCurrencyModal(curr)"
                            class="admin-tap w-full h-10 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold flex items-center justify-center gap-2 transition"
                        >
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z" />
                            </svg>
                            <span>تحديث سعر الصرف</span>
                        </button>
                    </template>
                </div>
            </div>
        </template>
    </div>
</section>
