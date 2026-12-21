{{-- Mobile-First Invoice-Linked Sales Return Bottom Sheet Modal (Ergonomic Redesign) --}}
<div
    x-data
    x-cloak
    x-show="$store.ui.returnModal.open"
    id="jawas-sales-return-root"
    class="jawas-return-modal-root fixed inset-0 z-[60] flex items-end justify-center"
    aria-modal="true"
    role="dialog"
>
    {{-- Scrim --}}
    <div
        x-show="$store.ui.returnModal.open"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="$store.ui.closeSalesReturnModal()"
        class="fixed inset-0 bg-black/55 jawas-sheet-backdrop"
    ></div>

    {{-- Bottom Sheet Panel --}}
    <div
        x-show="$store.ui.returnModal.open"
        x-transition:enter="transition ease-out duration-250 transform"
        x-transition:enter-start="translate-y-full"
        x-transition:enter-end="translate-y-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="translate-y-0"
        x-transition:leave-end="translate-y-full"
        class="jawas-sheet-panel relative z-10 w-full max-w-[430px] max-h-[92vh] flex flex-col bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container rounded-t-3xl shadow-2xl border-t border-light-outline-variant dark:border-dark-outline px-4 pt-2 pb-5"
    >
        <div class="jawas-drag-handle"></div>

        {{-- Clean Header --}}
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-light-outline-variant dark:border-dark-outline shrink-0">
            <div class="min-w-0 space-y-1.5">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                        </svg>
                    </div>
                    <h3 class="text-base font-extrabold text-light-on-surface dark:text-dark-on-surface">تسجيل مرتجع مبيعات</h3>
                </div>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">
                    <span dir="ltr" class="px-2 py-0.5 rounded-md bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-extrabold" x-text="$store.ui.returnModal.invoice_number"></span>
                    <span class="truncate max-w-[160px]" x-text="$store.ui.returnModal.customer_name"></span>
                    <span x-show="$store.ui.returnModal.invoice_date_label" class="opacity-80" x-text="$store.ui.returnModal.invoice_date_label"></span>
                </div>
            </div>

            <button
                type="button"
                @click="$store.ui.closeSalesReturnModal()"
                :disabled="$store.ui.returnModal.submitting"
                class="w-9 h-9 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center hover:opacity-80 transition shrink-0"
                aria-label="إغلاق"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Body --}}
        <div class="flex-1 overflow-y-auto py-3.5 space-y-4">
            {{-- Error Alert --}}
            <div
                x-cloak
                x-show="$store.ui.returnModal.errorMessage !== ''"
                class="rounded-2xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-3 text-xs font-extrabold text-light-danger-text dark:text-dark-danger-text"
                x-text="$store.ui.returnModal.errorMessage"
            ></div>

            {{-- Slow-Network Inline Note (Modal stays responsive with cached items) --}}
            <div
                x-cloak
                x-show="$store.ui.returnModal.slowNote && $store.ui.returnModal.slowNote !== ''"
                class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700/70 px-3 py-2 text-[11px] font-bold text-amber-900 dark:text-amber-200"
                x-text="$store.ui.returnModal.slowNote"
            ></div>

            {{-- No Open Cycle Guard --}}
            <div
                x-cloak
                x-show="!$store.ui.hasOpenCycle"
                class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-400/70 px-3.5 py-2.5 text-xs font-extrabold text-amber-800 dark:text-amber-200"
            >
                لا توجد دورة تصفية مفتوحة حالياً — لا يمكن إصدار سند مرتجع.
            </div>

            {{-- Section Header + Compact Quick Actions --}}
            <div class="flex items-center justify-between gap-2">
                <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface">
                    الأصناف المتاحة للإرجاع (<span class="tabular-nums" x-text="$store.ui.returnModal.items.length">0</span>)
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button
                        type="button"
                        @click="$store.ui.fillAllReturnItems()"
                        :disabled="$store.ui.returnModal.submitting || $store.ui.returnModal.loading || $store.ui.returnModal.items.length === 0"
                        class="jawas-tap px-3 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-300 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200 text-[11px] font-extrabold disabled:opacity-45"
                    >إرجاع كامل الفاتورة</button>
                    <button
                        type="button"
                        @click="$store.ui.clearAllReturnItems()"
                        :disabled="$store.ui.returnModal.submitting || $store.ui.returnSelectedBaseUnitsTotal <= 0"
                        class="jawas-tap px-2.5 py-1.5 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant text-[11px] font-bold disabled:opacity-45"
                    >تصفير</button>
                </div>
            </div>

            {{-- Loading State --}}
            <div
                x-show="$store.ui.returnModal.loading"
                class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant flex flex-col items-center gap-2"
            >
                <span class="w-5 h-5 rounded-full border-2 border-emerald-600 border-t-transparent animate-spin"></span>
                <span>جاري جلب تفاصيل أصناف الفاتورة...</span>
            </div>

            {{-- Empty State --}}
            <div
                x-show="!$store.ui.returnModal.loading && $store.ui.returnModal.items.length === 0"
                class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
            >
                تم إرجاع جميع كميات هذه الفاتورة بالكامل.
            </div>

            {{-- Ergonomic Product Cards (Stacked Full-Width Touch Steppers) --}}
            <div x-show="!$store.ui.returnModal.loading" class="space-y-3">
                <template x-for="item in $store.ui.returnModal.items" :key="'ret-item-' + item.invoice_item_id">
                    <div
                        class="rounded-2xl border p-3.5 space-y-3 transition"
                        :class="$store.ui.computeReturnLineTotal(item) > 0
                            ? 'bg-emerald-50/40 dark:bg-emerald-950/20 border-emerald-500/70 shadow-2xs'
                            : 'bg-light-surface dark:bg-dark-surface border-light-outline-variant dark:border-dark-outline'"
                    >
                        {{-- Card Top: Bold Name + Clearance Badge + Natural Price Line + Subtotal Pill --}}
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface leading-snug" x-text="item.product_name"></span>
                                    <span
                                        x-show="item.is_clearance"
                                        class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[10px] font-extrabold border border-amber-300 dark:border-amber-700"
                                    >سعر تصفية</span>
                                </div>
                                <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums leading-relaxed">
                                    <span>سعر الفاتورة: </span>
                                    <span class="font-bold text-light-on-surface dark:text-dark-on-surface" x-text="$store.ui.formatMoney(item.effective_carton_price) + ' ' + $store.ui.currencySymbol(item.currency_code) + '/' + item.major_unit_name"></span>
                                    <span x-show="!item.is_carton_only">
                                        • <span class="font-bold text-light-on-surface dark:text-dark-on-surface" x-text="$store.ui.formatMoney(item.effective_small_unit_price) + ' ' + $store.ui.currencySymbol(item.currency_code) + '/' + item.small_unit_name"></span>
                                    </span>
                                </div>
                            </div>

                            <span
                                class="px-2.5 py-1 rounded-full text-xs font-extrabold tabular-nums shrink-0 transition"
                                :class="$store.ui.computeReturnLineTotal(item) > 0
                                    ? 'bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-200'
                                    : 'bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant'"
                                x-text="$store.ui.formatMoney($store.ui.computeReturnLineTotal(item)) + ' ' + $store.ui.currencySymbol(item.currency_code)"
                            ></span>
                        </div>

                        {{-- Available Pill + 1-Tap Return Available Button --}}
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" x-text="'المتاح: ' + item.remaining_label"></span>
                            <button
                                type="button"
                                @click="$store.ui.fillSingleReturnItem(item)"
                                :disabled="$store.ui.returnModal.submitting"
                                class="jawas-tap px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700 text-amber-800 dark:text-amber-200 text-[11px] font-extrabold disabled:opacity-45"
                            >إرجاع المتاح</button>
                        </div>

                        {{-- Smart Vertically-Stacked Unit Stepper Rows (Full-Width, min-h-[44px]) --}}
                        <div class="space-y-2 pt-2 border-t border-light-outline-variant dark:border-dark-outline">
                            {{-- Major Unit Row: Rendered ONLY when at least 1 full major unit is returnable --}}
                            <div
                                x-show="Math.floor(item.remaining_returnable_base_units / item.units_per_carton) > 0"
                                class="flex items-center justify-between gap-3 py-0.5"
                            >
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="item.major_unit_name"></div>
                                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" x-text="$store.ui.formatMoney(item.effective_carton_price) + ' ' + $store.ui.currencySymbol(item.currency_code)"></div>
                                </div>

                                <div class="flex items-center rounded-full border border-light-outline dark:border-dark-outline bg-light-surface-container dark:bg-dark-surface-container p-1 gap-1 shrink-0 min-h-[44px]">
                                    <button
                                        type="button"
                                        @click="$store.ui.adjustReturnQty(item, 'cartons_qty', -1)"
                                        :disabled="$store.ui.returnModal.submitting || (Number(item.cartons_qty) || 0) <= 0"
                                        class="jawas-tap w-9 h-9 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-extrabold text-lg flex items-center justify-center disabled:opacity-35 shrink-0"
                                        aria-label="إنقاص"
                                    >−</button>
                                    <input
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                        :max="Math.floor(item.remaining_returnable_base_units / item.units_per_carton)"
                                        :value="item.cartons_qty"
                                        @input="$store.ui.onReturnQtyInput(item, 'cartons_qty', $event.target.value, $event.target)"
                                        :disabled="$store.ui.returnModal.submitting"
                                        class="w-12 h-9 bg-transparent text-center text-sm font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface focus:outline-none"
                                    >
                                    <button
                                        type="button"
                                        @click="$store.ui.adjustReturnQty(item, 'cartons_qty', 1)"
                                        :disabled="$store.ui.returnModal.submitting || ((Number(item.cartons_qty) || 0) + 1) * item.units_per_carton + (Number(item.small_units_qty) || 0) > item.remaining_returnable_base_units"
                                        class="jawas-tap w-9 h-9 rounded-full bg-emerald-700 text-white font-extrabold text-lg flex items-center justify-center disabled:bg-slate-200 dark:disabled:bg-slate-700 disabled:text-slate-400 shrink-0"
                                        aria-label="زيادة"
                                    >+</button>
                                </div>
                            </div>

                            {{-- Small Unit Row: Rendered ONLY when dual-unit and > 0 remaining --}}
                            <div
                                x-show="!item.is_carton_only && item.remaining_returnable_base_units > 0"
                                class="flex items-center justify-between gap-3 py-0.5"
                            >
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="item.small_unit_name"></div>
                                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" x-text="$store.ui.formatMoney(item.effective_small_unit_price) + ' ' + $store.ui.currencySymbol(item.currency_code)"></div>
                                </div>

                                <div class="flex items-center rounded-full border border-light-outline dark:border-dark-outline bg-light-surface-container dark:bg-dark-surface-container p-1 gap-1 shrink-0 min-h-[44px]">
                                    <button
                                        type="button"
                                        @click="$store.ui.adjustReturnQty(item, 'small_units_qty', -1)"
                                        :disabled="$store.ui.returnModal.submitting || (Number(item.small_units_qty) || 0) <= 0"
                                        class="jawas-tap w-9 h-9 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-extrabold text-lg flex items-center justify-center disabled:opacity-35 shrink-0"
                                        aria-label="إنقاص"
                                    >−</button>
                                    <input
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                        :max="Math.max(0, item.remaining_returnable_base_units - ((Number(item.cartons_qty) || 0) * item.units_per_carton))"
                                        :value="item.small_units_qty"
                                        @input="$store.ui.onReturnQtyInput(item, 'small_units_qty', $event.target.value, $event.target)"
                                        :disabled="$store.ui.returnModal.submitting"
                                        class="w-12 h-9 bg-transparent text-center text-sm font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface focus:outline-none"
                                    >
                                    <button
                                        type="button"
                                        @click="$store.ui.adjustReturnQty(item, 'small_units_qty', 1)"
                                        :disabled="$store.ui.returnModal.submitting || ((Number(item.cartons_qty) || 0) * item.units_per_carton) + (Number(item.small_units_qty) || 0) + 1 > item.remaining_returnable_base_units"
                                        class="jawas-tap w-9 h-9 rounded-full bg-emerald-700 text-white font-extrabold text-lg flex items-center justify-center disabled:bg-slate-200 dark:disabled:bg-slate-700 disabled:text-slate-400 shrink-0"
                                        aria-label="زيادة"
                                    >+</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Clean Settlement Selector (2-Card Toggle) --}}
            <div class="space-y-2 pt-1">
                <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface">طريقة التسوية</div>
                <div class="grid grid-cols-2 gap-2.5">
                    <button
                        type="button"
                        @click="$store.ui.returnModal.settlement_type = 'credit'"
                        :disabled="$store.ui.returnModal.submitting"
                        class="jawas-tap rounded-2xl border-2 p-3.5 text-center transition flex flex-col items-center gap-1.5"
                        :class="$store.ui.returnModal.settlement_type === 'credit'
                            ? 'border-emerald-600 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 shadow-2xs'
                            : 'border-light-outline-variant dark:border-dark-outline bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface'"
                    >
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <div class="text-xs font-extrabold leading-snug">قيد في حساب البقالة</div>
                        <div class="text-[10px] font-semibold opacity-80">يُخصم من الدين أو يُسجَّل رصيداً له</div>
                    </button>

                    <button
                        type="button"
                        @click="if ($store.ui.canRefundReturnAsCash) { $store.ui.returnModal.settlement_type = 'cash'; }"
                        :disabled="$store.ui.returnModal.submitting || !$store.ui.canRefundReturnAsCash"
                        class="rounded-2xl border-2 p-3.5 text-center transition flex flex-col items-center gap-1.5"
                        :class="!$store.ui.canRefundReturnAsCash
                            ? 'border-light-outline-variant dark:border-dark-outline bg-light-surface-container-high/70 dark:bg-dark-surface-container-high/60 text-light-on-surface-variant dark:text-dark-on-surface-variant opacity-55 cursor-not-allowed'
                            : ($store.ui.returnModal.settlement_type === 'cash'
                                ? 'jawas-tap border-amber-500 bg-amber-50 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 shadow-2xs'
                                : 'jawas-tap border-light-outline-variant dark:border-dark-outline bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface')"
                    >
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="6" width="20" height="12" rx="2" />
                            <circle cx="12" cy="12" r="2.5" />
                        </svg>
                        <div class="text-xs font-extrabold leading-snug">رد نقدي (كاش)</div>
                        <div class="text-[10px] font-semibold opacity-85 tabular-nums" x-text="'المتاح بصندوقك: ' + $store.ui.formatMoney($store.ui.activeReturnAvailableCash) + ' ' + $store.ui.currencySymbol($store.ui.activeReturnCashCurrencyCode)"></div>
                    </button>
                </div>

                <div
                    x-cloak
                    x-show="!$store.ui.canRefundReturnAsCash"
                    class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700/70 px-3 py-2 text-[11px] font-bold text-amber-900 dark:text-amber-200 leading-relaxed tabular-nums"
                    x-text="'الرصيد النقدي المتاح في صندوقك (' + $store.ui.formatMoney($store.ui.activeReturnAvailableCash) + ' ' + $store.ui.currencySymbol($store.ui.activeReturnCashCurrencyCode) + ') أقل من قيمة المرتجع — سيتم تسجيله تلقائياً كرصيد في حساب البقالة.'"
                ></div>
            </div>

            {{-- Collapsible Optional Notes --}}
            <div>
                <button
                    type="button"
                    x-show="!$store.ui.returnModal.notesExpanded && !$store.ui.returnModal.notes"
                    @click="$store.ui.returnModal.notesExpanded = true"
                    class="jawas-tap w-full py-2 px-3 rounded-xl border border-dashed border-light-outline dark:border-dark-outline text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant text-right hover:border-primary/60 transition"
                >
                    + إضافة ملاحظة (اختياري)
                </button>

                <div
                    x-cloak
                    x-show="$store.ui.returnModal.notesExpanded || $store.ui.returnModal.notes"
                    class="space-y-1.5"
                >
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high">ملاحظة (اختياري)</label>
                        <button
                            type="button"
                            x-show="!$store.ui.returnModal.notes"
                            @click="$store.ui.returnModal.notesExpanded = false"
                            class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant hover:underline"
                        >إخفاء</button>
                    </div>
                    <input
                        type="text"
                        maxlength="500"
                        x-model="$store.ui.returnModal.notes"
                        :disabled="$store.ui.returnModal.submitting"
                        placeholder="مثال: استبدال أو طلب العميل..."
                        class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-xs font-semibold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-emerald-600"
                    >
                </div>
            </div>
        </div>

        {{-- Polished Sticky Footer Bar --}}
        <div class="pt-3 border-t border-light-outline-variant dark:border-dark-outline space-y-2.5 shrink-0">
            <div class="flex items-center justify-between gap-2 tabular-nums">
                <div class="min-w-0">
                    <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface">إجمالي المرتجع</div>
                    <div
                        x-cloak
                        x-show="$store.ui.returnSelectedBaseUnitsTotal > 0"
                        class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300 mt-0.5"
                        x-text="'يعود للمخزون • ' + ($store.ui.returnModal.settlement_type === 'cash' ? 'رد نقدي (كاش)' : 'قيد في حساب البقالة')"
                    ></div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0">
                    <template x-for="entry in $store.ui.returnTotalsByCurrency" :key="'rtot-' + entry.currency_code">
                        <span
                            class="px-3 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-300 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200 font-extrabold text-base"
                            x-text="$store.ui.formatMoney(entry.amount) + ' ' + entry.symbol"
                        ></span>
                    </template>
                    <span
                        x-show="$store.ui.returnTotalsByCurrency.length === 0"
                        class="font-extrabold text-light-on-surface-variant dark:text-dark-on-surface-variant text-base"
                        x-text="'0 ' + $store.ui.currencySymbol($store.ui.returnModal.currency_code || 'SAR')"
                    ></span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="$store.ui.submitSalesReturn()"
                    :disabled="$store.ui.returnModal.submitting || !$store.ui.hasOpenCycle || $store.ui.returnSelectedBaseUnitsTotal <= 0"
                    class="jawas-tap flex-1 h-12 rounded-2xl text-sm font-extrabold shadow-sm transition flex items-center justify-center gap-2"
                    :class="(!$store.ui.returnModal.submitting && $store.ui.hasOpenCycle && $store.ui.returnSelectedBaseUnitsTotal > 0)
                        ? 'bg-emerald-700 hover:bg-emerald-800 text-white'
                        : 'bg-slate-200 dark:bg-slate-700 text-slate-400 dark:text-slate-400 cursor-not-allowed shadow-none'"
                >
                    <span x-show="!$store.ui.returnModal.submitting">تأكيد وإصدار سند المرتجع</span>
                    <span x-cloak x-show="$store.ui.returnModal.submitting">جاري إصدار السند...</span>
                </button>
                <button
                    type="button"
                    @click="$store.ui.closeSalesReturnModal()"
                    :disabled="$store.ui.returnModal.submitting"
                    class="px-4 h-12 rounded-2xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high text-sm font-bold disabled:opacity-50 shrink-0"
                >إلغاء</button>
            </div>
        </div>
    </div>
</div>
