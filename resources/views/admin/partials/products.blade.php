<section x-cloak x-show="activeTab === 'products'" class="space-y-5">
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
                x-model="productSearch"
                placeholder="ابحث باسم المنتج أو الرمز (SKU) أو التصنيف..."
                class="w-full h-10 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pr-9 pl-3.5 text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9] focus:outline-none focus:border-[#059669]"
            >
        </div>

        <div class="flex items-center justify-between md:justify-end gap-2 flex-wrap">
            <div class="inline-flex rounded-xl bg-[#F1F5F9] dark:bg-[#1A222C] p-1 border border-[#E2E8F0] dark:border-[#2E3A47]">
                <button
                    type="button"
                    @click="productFilter = 'all'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition tabular-nums"
                    :class="productFilter === 'all'
                        ? 'bg-white dark:bg-[#24303F] text-[#1C2434] dark:text-white shadow-xs'
                        : 'text-[#64748B] dark:text-[#94A3B8]'"
                >الكل (<span x-text="products.length">0</span>)</button>
                <button
                    type="button"
                    @click="productFilter = 'active'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition"
                    :class="productFilter === 'active'
                        ? 'bg-white dark:bg-[#24303F] text-[#059669] dark:text-[#10B981] shadow-xs'
                        : 'text-[#64748B] dark:text-[#94A3B8]'"
                >المفعّلة</button>
                <button
                    type="button"
                    @click="productFilter = 'inactive'"
                    class="px-3 h-8 rounded-lg text-xs font-bold transition"
                    :class="productFilter === 'inactive'
                        ? 'bg-white dark:bg-[#24303F] text-[#E11D48] dark:text-rose-400 shadow-xs'
                        : 'text-[#64748B] dark:text-[#94A3B8]'"
                >المعطّلة</button>
            </div>

            <button
                type="button"
                @click="openCreateProductModal()"
                class="admin-tap h-10 px-4 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-xs font-extrabold shadow-xs inline-flex items-center gap-1.5 shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                </svg>
                <span>إضافة منتج جديد</span>
            </button>
        </div>
    </div>

    {{-- Empty State --}}
    <div x-show="filteredProducts.length === 0" class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-10 text-center space-y-2">
        <div class="text-sm font-extrabold text-[#1C2434] dark:text-white">لا توجد منتجات مطابقة</div>
        <p class="text-xs text-[#64748B] dark:text-[#94A3B8]">جرّب تعديل معايير البحث أو إضافة منتج جديد وتحديد أسعاره.</p>
    </div>

    {{-- Desktop TailAdmin Data Table (md+) --}}
    <div x-show="filteredProducts.length > 0" class="hidden md:block rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-[#F7F9FC] dark:bg-[#313D4A] border-b border-[#E2E8F0] dark:border-[#2E3A47] text-xs font-semibold text-[#64748B] dark:text-slate-300">
                        <th class="py-3.5 px-4">المنتج والرمز</th>
                        <th class="py-3.5 px-4 text-center">التعبئة والوحدة</th>
                        <th class="py-3.5 px-4">سعر الوحدة الكبرى</th>
                        <th class="py-3.5 px-4">سعر الوحدة الصغرى</th>
                        <th class="py-3.5 px-4">التصفية / الخصم</th>
                        <th class="py-3.5 px-4 text-center">الحالة</th>
                        <th class="py-3.5 px-4 text-left">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] dark:divide-[#2E3A47] text-xs">
                    <template x-for="prod in filteredProducts" :key="prod.id">
                        <tr class="hover:bg-[#F8FAFC] dark:hover:bg-[#2A3748] transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-extrabold text-sm text-[#1C2434] dark:text-white" x-text="prod.name"></span>
                                    <span
                                        x-show="prod.pending_sync"
                                        class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-bold"
                                    >بانتظار المزامنة</span>
                                </div>
                                <div class="flex items-center gap-2 text-[11px] text-[#64748B] dark:text-[#94A3B8] mt-1">
                                    <span x-show="prod.sku" class="font-semibold tabular-nums" dir="ltr" x-text="prod.sku"></span>
                                    <span x-show="prod.sku && prod.category_name">•</span>
                                    <span x-show="prod.category_name" class="px-1.5 py-0.5 rounded bg-[#F1F5F9] dark:bg-[#313D4A] font-semibold" x-text="prod.category_name"></span>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 text-center tabular-nums font-bold text-[#1C2434] dark:text-slate-200 whitespace-nowrap">
                                <span
                                    x-show="isCartonOnlyItem(prod)"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300 text-[11px] font-extrabold border border-indigo-200/70 dark:border-indigo-500/30"
                                    x-text="(prod.major_unit_name || prod.large_unit_name || 'كرتون') + ' فقط'"
                                ></span>
                                <span x-show="!isCartonOnlyItem(prod)">
                                    <span x-text="prod.units_per_carton"></span>
                                    <span class="text-[#64748B] dark:text-[#94A3B8]" x-text="prod.small_unit_name || 'باكت'"></span>
                                    <span class="text-[#64748B] dark:text-[#94A3B8]" x-text="' / ' + (prod.major_unit_name || prod.large_unit_name || 'كرتون')"></span>
                                </span>
                            </td>

                            <td class="py-3.5 px-4 font-extrabold text-[#1C2434] dark:text-white tabular-nums whitespace-nowrap">
                                <span x-text="formatMoney(prod.carton_price) + ' ' + currencySymbolFor(prod.currency_code)"></span>
                                <span class="text-[10.5px] font-bold text-[#64748B] dark:text-[#94A3B8]" x-text="'/ ' + (prod.major_unit_name || prod.large_unit_name || 'كرتون')"></span>
                                <span x-show="prod.currency_code === 'YER'" class="mr-1 px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-extrabold">يمني</span>
                            </td>

                            <td class="py-3.5 px-4 font-bold text-[#64748B] dark:text-slate-200 tabular-nums whitespace-nowrap" x-text="isCartonOnlyItem(prod) ? '—' : (formatMoney(prod.small_unit_price) + ' ' + currencySymbolFor(prod.currency_code))"></td>

                            <td class="py-3.5 px-4">
                                <div class="flex flex-col items-start gap-1">
                                    <template x-if="prod.has_clearance && prod.clearance_carton_price">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[11px] font-extrabold tabular-nums border border-amber-200/70 dark:border-amber-500/30">
                                            <span>تصفية:</span>
                                            <span x-text="formatMoney(prod.clearance_carton_price) + ' ' + currencySymbolFor(prod.currency_code)"></span>
                                        </span>
                                    </template>
                                    <template x-if="Number(prod.active_distributor_clearances_count || 0) > 0">
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300 text-[10.5px] font-extrabold tabular-nums border border-indigo-200/70 dark:border-indigo-500/30"
                                            x-text="'تصفية خاصة (' + prod.active_distributor_clearances_count + ' موزع)'"
                                        ></span>
                                    </template>
                                    <template x-if="(!prod.has_clearance || !prod.clearance_carton_price) && Number(prod.active_distributor_clearances_count || 0) === 0">
                                        <span class="text-[11px] text-[#64748B] dark:text-[#94A3B8]">—</span>
                                    </template>
                                </div>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                                    :class="prod.is_active
                                        ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                                        : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="prod.is_active ? 'bg-[#10B981]' : 'bg-[#E11D48]'"></span>
                                    <span x-text="prod.is_active ? 'مفعّل' : 'معطّل'"></span>
                                </span>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        @click="openEditProductModal(prod)"
                                        class="admin-tap px-2.5 h-8 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] hover:bg-slate-200 dark:hover:bg-slate-600 text-[#1C2434] dark:text-white font-bold"
                                    >تعديل والأسعار</button>

                                    <button
                                        type="button"
                                        @click="submitToggleProduct(prod)"
                                        class="admin-tap px-2.5 h-8 rounded-lg border font-bold"
                                        :class="prod.is_active
                                            ? 'border-rose-200 dark:border-rose-500/30 text-[#E11D48] dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/10'
                                            : 'border-emerald-200 dark:border-emerald-500/30 text-[#059669] dark:text-[#10B981] hover:bg-emerald-50 dark:hover:bg-emerald-500/10'"
                                        x-text="prod.is_active ? 'تعطيل' : 'تفعيل'"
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
    <div x-show="filteredProducts.length > 0" class="md:hidden grid grid-cols-1 gap-3.5">
        <template x-for="prod in filteredProducts" :key="'m-' + prod.id">
            <div class="rounded-xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] p-4 shadow-[0_1px_3px_rgba(0,0,0,0.03)] space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-extrabold text-[#1C2434] dark:text-white" x-text="prod.name"></h3>
                            <span
                                x-show="prod.pending_sync"
                                class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[10px] font-bold"
                            >بانتظار المزامنة</span>
                        </div>
                        <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#94A3B8] mt-0.5 tabular-nums flex items-center gap-1.5 flex-wrap">
                            <span x-show="prod.sku" dir="ltr" x-text="prod.sku + ' • '"></span>
                            <span x-show="isCartonOnlyItem(prod)" class="px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300 text-[10px] font-extrabold" x-text="(prod.major_unit_name || prod.large_unit_name || 'كرتون') + ' فقط'"></span>
                            <span x-show="!isCartonOnlyItem(prod)" x-text="prod.units_per_carton + ' ' + (prod.small_unit_name || 'باكت') + ' / ' + (prod.major_unit_name || prod.large_unit_name || 'كرتون')"></span>
                        </div>
                    </div>

                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0"
                        :class="prod.is_active
                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981]'
                            : 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-300'"
                        x-text="prod.is_active ? 'مفعّل' : 'معطّل'"
                    ></span>
                </div>

                <div class="grid grid-cols-2 gap-2 rounded-lg bg-[#F7F9FC] dark:bg-[#1A222C] p-2.5 text-xs tabular-nums">
                    <div>
                        <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]" x-text="'سعر ' + (prod.major_unit_name || prod.large_unit_name || 'كرتون')"></div>
                        <div class="font-extrabold text-[#1C2434] dark:text-white" x-text="formatMoney(prod.carton_price) + ' ' + currencySymbolFor(prod.currency_code)"></div>
                    </div>
                    <div>
                        <div class="text-[10.5px] text-[#64748B] dark:text-[#94A3B8]" x-text="isCartonOnlyItem(prod) ? 'الوحدة الصغرى' : ('سعر ' + (prod.small_unit_name || 'الوحدة'))"></div>
                        <div class="font-bold text-[#1C2434] dark:text-slate-200" x-text="isCartonOnlyItem(prod) ? '—' : (formatMoney(prod.small_unit_price) + ' ' + currencySymbolFor(prod.currency_code))"></div>
                    </div>
                </div>

                <div x-show="prod.has_clearance && prod.clearance_carton_price" class="px-2.5 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 text-[11px] font-extrabold tabular-nums">
                    عرض تصفية نشط: <span x-text="formatMoney(prod.clearance_carton_price) + ' ' + currencySymbolFor(prod.currency_code) + ' / ' + (prod.major_unit_name || prod.large_unit_name || 'كرتون')"></span>
                </div>

                <div x-show="Number(prod.active_distributor_clearances_count || 0) > 0" class="px-2.5 py-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-[#3C50E0] dark:text-indigo-300 text-[11px] font-extrabold tabular-nums" x-text="'تصفية خاصة (' + prod.active_distributor_clearances_count + ' موزع)'"></div>

                <div class="pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47] grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="openEditProductModal(prod)"
                        class="admin-tap h-9 rounded-lg bg-[#EFF4FB] dark:bg-[#313D4A] text-[#1C2434] dark:text-white text-xs font-bold"
                    >تعديل والأسعار</button>

                    <button
                        type="button"
                        @click="submitToggleProduct(prod)"
                        class="admin-tap h-9 rounded-lg border text-xs font-bold"
                        :class="prod.is_active
                            ? 'border-rose-200 dark:border-rose-500/30 text-[#E11D48] dark:text-rose-300'
                            : 'border-emerald-200 dark:border-emerald-500/30 text-[#059669] dark:text-[#10B981]'"
                        x-text="prod.is_active ? 'تعطيل' : 'تفعيل'"
                    ></button>
                </div>
            </div>
        </template>
    </div>
</section>
