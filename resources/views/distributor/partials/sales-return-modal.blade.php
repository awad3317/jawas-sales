{{-- Mobile-First Invoice-Linked Sales Return Bottom Sheet Modal --}}
<div
    x-data
    x-cloak
    x-show="$store.ui.returnModal.open"
    class="fixed inset-0 z-[60] flex items-end justify-center"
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
        class="jawas-sheet-panel relative z-10 w-full max-w-[430px] max-h-[92vh] flex flex-col bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container rounded-t-2xl shadow-2xl border-t border-light-outline-variant dark:border-dark-outline px-4 pt-2 pb-5"
    >
        <div class="jawas-drag-handle"></div>

        {{-- Header --}}
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-light-outline-variant dark:border-dark-outline shrink-0">
            <div class="min-w-0 space-y-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <div class="w-8 h-8 rounded-xl bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                        </svg>
                    </div>
                    <h3 class="text-base font-extrabold text-light-on-surface dark:text-dark-on-surface">تسجيل مرتجع مبيعات</h3>
                </div>
                <div class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant flex flex-wrap items-center gap-x-1.5 gap-y-0.5 tabular-nums">
                    <span dir="ltr" class="px-1.5 py-0.5 rounded bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-extrabold" x-text="$store.ui.returnModal.invoice_number"></span>
                    <span>•</span>
                    <span x-text="$store.ui.returnModal.customer_name"></span>
                    <span x-show="$store.ui.returnModal.invoice_date_label">• <span x-text="$store.ui.returnModal.invoice_date_label"></span></span>
                </div>
            </div>

            <button
                type="button"
                @click="$store.ui.closeSalesReturnModal()"
                :disabled="$store.ui.returnModal.submitting"
                class="w-8 h-8 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center hover:opacity-80 transition shrink-0"
                aria-label="إغلاق"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Body --}}
        <div class="flex-1 overflow-y-auto py-3 space-y-3">
            {{-- Error Alert --}}
            <div
                x-cloak
                x-show="$store.ui.returnModal.errorMessage !== ''"
                class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-2.5 text-xs font-extrabold text-light-danger-text dark:text-dark-danger-text"
                x-text="$store.ui.returnModal.errorMessage"
            ></div>

            {{-- No Open Cycle Guard --}}
            <div
                x-cloak
                x-show="!$store.ui.hasOpenCycle"
                class="rounded-xl bg-light-warning-bg dark:bg-dark-warning-bg border border-warning px-3.5 py-2.5 text-xs font-extrabold text-light-warning-text dark:text-dark-warning-text"
            >
                لا توجد دورة تصفية مفتوحة حالياً — لا يمكن تسجيل مرتجع مبيعات.
            </div>

            {{-- Quick Fill / Reset Actions --}}
            <div class="flex items-center justify-between gap-2">
                <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface">
                    الأصناف المتاحة للإرجاع (<span class="tabular-nums" x-text="$store.ui.returnModal.items.length">0</span>)
                </div>
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="$store.ui.fillAllReturnItems()"
                        :disabled="$store.ui.returnModal.submitting || $store.ui.returnModal.items.length === 0"
                        class="jawas-tap px-3 py-1.5 rounded-lg bg-light-warning-bg dark:bg-dark-warning-bg border border-warning/60 text-light-warning-text dark:text-dark-warning-text text-[11px] font-extrabold disabled:opacity-50"
                    >إرجاع الكل</button>
                    <button
                        type="button"
                        @click="$store.ui.clearAllReturnItems()"
                        :disabled="$store.ui.returnModal.submitting"
                        class="jawas-tap px-2.5 py-1.5 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant text-[11px] font-bold disabled:opacity-50"
                    >تصفير</button>
                </div>
            </div>

            {{-- Empty State --}}
            <div
                x-show="$store.ui.returnModal.items.length === 0"
                class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline p-5 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
            >
                تم إرجاع جميع كميات هذه الفاتورة بالكامل.
            </div>

            {{-- Returnable Items Cards (Strictly Read-Only Locked Sold Prices) --}}
            <div class="space-y-2.5">
                <template x-for="item in $store.ui.returnModal.items" :key="'ret-item-' + item.invoice_item_id">
                    <div
                        class="rounded-xl border p-3 space-y-2.5 transition"
                        :class="((Number(item.cartons_qty) || 0) + (Number(item.small_units_qty) || 0)) > 0
                            ? 'bg-light-warning-bg/35 dark:bg-dark-warning-bg/25 border-warning'
                            : 'bg-light-surface dark:bg-dark-surface border-light-outline-variant dark:border-dark-outline'"
                    >
                        {{-- Item Header: Name, Clearance Badge & Locked Prices --}}
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="item.product_name"></span>
                                    <span
                                        x-show="item.is_clearance"
                                        class="px-2 py-0.5 rounded-full bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[10px] font-extrabold border border-warning/50"
                                    >سعر تصفية</span>
                                </div>
                                <div class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">
                                    <span>السعر المقفول: </span>
                                    <strong class="text-light-on-surface dark:text-dark-on-surface" x-text="$store.ui.formatMoney(item.effective_carton_price) + ' ' + $store.ui.currencySymbol(item.currency_code) + ' / ' + item.major_unit_name"></strong>
                                    <span x-show="!item.is_carton_only">
                                        • <strong class="text-light-on-surface dark:text-dark-on-surface" x-text="$store.ui.formatMoney(item.effective_small_unit_price) + ' ' + $store.ui.currencySymbol(item.currency_code) + ' / ' + item.small_unit_name"></strong>
                                    </span>
                                </div>
                                <div class="text-[11px] font-extrabold text-primary dark:text-dark-success-text tabular-nums" x-text="'المتاح للإرجاع: ' + item.remaining_label"></div>
                            </div>

                            <div class="text-left shrink-0 tabular-nums">
                                <div class="text-[10px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">قيمة المرتجع</div>
                                <div
                                    class="text-sm font-extrabold"
                                    :class="$store.ui.computeReturnLineTotal(item) > 0 ? 'text-light-warning-text dark:text-dark-warning-text' : 'text-light-on-surface-variant dark:text-dark-on-surface-variant'"
                                    x-text="$store.ui.formatMoney($store.ui.computeReturnLineTotal(item)) + ' ' + $store.ui.currencySymbol(item.currency_code)"
                                ></div>
                            </div>
                        </div>

                        {{-- Touch Steppers (Strictly Capped at Remaining Returnable Base Units) --}}
                        <div class="grid gap-2 pt-2 border-t border-light-outline-variant dark:border-dark-outline" :class="item.is_carton_only ? 'grid-cols-1' : 'grid-cols-2'">
                            {{-- Major Unit Stepper --}}
                            <div class="space-y-1">
                                <label class="block text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="item.major_unit_name"></label>
                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        @click="$store.ui.adjustReturnQty(item, 'cartons_qty', -1)"
                                        :disabled="$store.ui.returnModal.submitting || (Number(item.cartons_qty) || 0) <= 0"
                                        class="jawas-tap w-9 h-9 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-extrabold text-base flex items-center justify-center disabled:opacity-40 shrink-0"
                                    >−</button>
                                    <input
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                        :max="Math.floor(item.remaining_returnable_base_units / item.units_per_carton)"
                                        :value="item.cartons_qty"
                                        @input="$store.ui.onReturnQtyInput(item, 'cartons_qty', $event.target.value, $event.target)"
                                        :disabled="$store.ui.returnModal.submitting"
                                        class="w-full min-w-0 h-9 rounded-lg border border-light-outline dark:border-dark-outline bg-light-surface-container dark:bg-dark-surface-container text-center text-sm font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary"
                                    >
                                    <button
                                        type="button"
                                        @click="$store.ui.adjustReturnQty(item, 'cartons_qty', 1)"
                                        :disabled="$store.ui.returnModal.submitting || ((Number(item.cartons_qty) || 0) + 1) * item.units_per_carton + (Number(item.small_units_qty) || 0) > item.remaining_returnable_base_units"
                                        class="jawas-tap w-9 h-9 rounded-lg bg-primary text-on-primary font-extrabold text-base flex items-center justify-center disabled:opacity-40 shrink-0"
                                    >+</button>
                                </div>
                            </div>

                            {{-- Small Unit Stepper (Hidden for Carton-Only Products) --}}
                            <div x-show="!item.is_carton_only" class="space-y-1">
                                <label class="block text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="item.small_unit_name"></label>
                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        @click="$store.ui.adjustReturnQty(item, 'small_units_qty', -1)"
                                        :disabled="$store.ui.returnModal.submitting || (Number(item.small_units_qty) || 0) <= 0"
                                        class="jawas-tap w-9 h-9 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-extrabold text-base flex items-center justify-center disabled:opacity-40 shrink-0"
                                    >−</button>
                                    <input
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                        :max="Math.max(0, item.remaining_returnable_base_units - ((Number(item.cartons_qty) || 0) * item.units_per_carton))"
                                        :value="item.small_units_qty"
                                        @input="$store.ui.onReturnQtyInput(item, 'small_units_qty', $event.target.value, $event.target)"
                                        :disabled="$store.ui.returnModal.submitting"
                                        class="w-full min-w-0 h-9 rounded-lg border border-light-outline dark:border-dark-outline bg-light-surface-container dark:bg-dark-surface-container text-center text-sm font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary"
                                    >
                                    <button
                                        type="button"
                                        @click="$store.ui.adjustReturnQty(item, 'small_units_qty', 1)"
                                        :disabled="$store.ui.returnModal.submitting || ((Number(item.cartons_qty) || 0) * item.units_per_carton) + (Number(item.small_units_qty) || 0) + 1 > item.remaining_returnable_base_units"
                                        class="jawas-tap w-9 h-9 rounded-lg bg-primary text-on-primary font-extrabold text-base flex items-center justify-center disabled:opacity-40 shrink-0"
                                    >+</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Required Settlement Type Selector (2 Large Touch Cards) --}}
            <div class="space-y-2 pt-1">
                <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface">طريقة تسوية المرتجع (إلزامي)</div>
                <div class="grid grid-cols-2 gap-2.5">
                    <button
                        type="button"
                        @click="$store.ui.returnModal.settlement_type = 'credit'"
                        :disabled="$store.ui.returnModal.submitting"
                        class="jawas-tap rounded-xl border-2 p-3 text-right transition space-y-1"
                        :class="$store.ui.returnModal.settlement_type === 'credit'
                            ? 'border-primary bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text'
                            : 'border-light-outline-variant dark:border-dark-outline bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface'"
                    >
                        <div class="flex items-center justify-between gap-1">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span
                                class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0"
                                :class="$store.ui.returnModal.settlement_type === 'credit' ? 'border-primary bg-primary' : 'border-light-outline dark:border-dark-outline'"
                            >
                                <span x-show="$store.ui.returnModal.settlement_type === 'credit'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                            </span>
                        </div>
                        <div class="text-xs font-extrabold leading-snug">خصم من مديونية البقالة</div>
                        <div class="text-[10px] opacity-80 font-semibold">لا يؤثر على النقد بالصندوق</div>
                    </button>

                    <button
                        type="button"
                        @click="$store.ui.returnModal.settlement_type = 'cash'"
                        :disabled="$store.ui.returnModal.submitting"
                        class="jawas-tap rounded-xl border-2 p-3 text-right transition space-y-1"
                        :class="$store.ui.returnModal.settlement_type === 'cash'
                            ? 'border-danger bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text'
                            : 'border-light-outline-variant dark:border-dark-outline bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface'"
                    >
                        <div class="flex items-center justify-between gap-1">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <rect x="2" y="6" width="20" height="12" rx="2" />
                                <circle cx="12" cy="12" r="2.5" />
                            </svg>
                            <span
                                class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0"
                                :class="$store.ui.returnModal.settlement_type === 'cash' ? 'border-danger bg-danger' : 'border-light-outline dark:border-dark-outline'"
                            >
                                <span x-show="$store.ui.returnModal.settlement_type === 'cash'" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                            </span>
                        </div>
                        <div class="text-xs font-extrabold leading-snug">رد نقدي من الصندوق (كاش)</div>
                        <div class="text-[10px] opacity-80 font-semibold">يُخصم من الكاش المتوقع</div>
                    </button>
                </div>
            </div>

            {{-- Optional Notes --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1">
                    ملاحظات (اختياري)
                </label>
                <input
                    type="text"
                    maxlength="500"
                    x-model="$store.ui.returnModal.notes"
                    :disabled="$store.ui.returnModal.submitting"
                    placeholder="مثال: استبدال أو انتهاء موسم أو طلب العميل..."
                    class="w-full h-10 px-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-xs font-semibold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary"
                >
            </div>
        </div>

        {{-- Sticky Footer: Live Return Total + Confirm Button --}}
        <div class="pt-3 border-t border-light-outline-variant dark:border-dark-outline space-y-2.5 shrink-0">
            <div class="flex items-center justify-between gap-2 text-xs tabular-nums">
                <span class="font-extrabold text-light-on-surface-variant dark:text-dark-on-surface-variant">إجمالي المرتجع:</span>
                <div class="flex flex-wrap items-center justify-end gap-1.5">
                    <template x-for="entry in $store.ui.returnTotalsByCurrency" :key="'rtot-' + entry.currency_code">
                        <span
                            class="px-2.5 py-1 rounded-lg bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text font-extrabold text-sm"
                            x-text="$store.ui.formatMoney(entry.amount) + ' ' + entry.symbol"
                        ></span>
                    </template>
                    <span x-show="$store.ui.returnTotalsByCurrency.length === 0" class="font-extrabold text-light-on-surface-variant dark:text-dark-on-surface-variant text-sm">0</span>
                </div>
            </div>

            <div class="jawas-modal-actions !pt-0">
                <button
                    type="button"
                    @click="$store.ui.submitSalesReturn()"
                    :disabled="$store.ui.returnModal.submitting || !$store.ui.hasOpenCycle || $store.ui.returnSelectedBaseUnitsTotal <= 0"
                    class="jawas-modal-btn-primary bg-warning text-on-warning text-sm shadow-sm hover:opacity-95 transition disabled:opacity-50"
                >
                    <span x-show="!$store.ui.returnModal.submitting">تأكيد وتسجيل المرتجع</span>
                    <span x-cloak x-show="$store.ui.returnModal.submitting">جاري تسجيل المرتجع...</span>
                </button>
                <button
                    type="button"
                    @click="$store.ui.closeSalesReturnModal()"
                    :disabled="$store.ui.returnModal.submitting"
                    class="jawas-modal-btn-secondary bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high text-sm disabled:opacity-50"
                >إلغاء</button>
            </div>
        </div>
    </div>
</div>
