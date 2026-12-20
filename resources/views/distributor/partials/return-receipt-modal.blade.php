{{-- Reusable 58mm / 80mm Thermal Sales Return Receipt Print & WhatsApp Modal --}}
<div
    x-data
    x-cloak
    x-show="$store.ui.returnReceiptModalOpen && $store.ui.activeReturnReceipt"
    id="jawas-return-receipt-root"
    class="jawas-return-receipt-root fixed inset-0 z-[55] flex items-center justify-center p-4"
    aria-modal="true"
    role="dialog"
>
    {{-- Scrim (Hidden during @media print) --}}
    <div
        @click="$store.ui.closeReturnReceiptModal()"
        class="no-print fixed inset-0 bg-black/60 jawas-sheet-backdrop"
    ></div>

    {{-- Modal Shell --}}
    <div class="thermal-modal-shell relative z-10 w-full max-w-[380px] max-h-[92vh] flex flex-col rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline shadow-2xl overflow-hidden">
        {{-- Amber-Accented Modal Header (Hidden during @media print) --}}
        <div class="no-print flex items-center justify-between gap-2 px-4 py-3 border-b border-amber-700/30 bg-amber-700 text-white shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                </svg>
                <h3 class="text-sm font-extrabold truncate">معاينة وطباعة سند مرتجع مبيعات</h3>
            </div>

            <button
                type="button"
                @click="$store.ui.closeReturnReceiptModal()"
                class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition shrink-0"
                aria-label="إغلاق معاينة سند المرتجع"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Preview Viewport --}}
        <div class="thermal-scroll-viewport flex-1 overflow-y-auto p-3.5 bg-slate-200/80 dark:bg-slate-900/80">
            <template x-if="$store.ui.activeReturnReceipt">
                {{-- Official Black-on-White 58mm/80mm Thermal Paper Container (Zero Emojis) --}}
                <div
                    id="thermal-return-receipt-paper"
                    dir="rtl"
                    class="tr-paper"
                >
                    {{-- Official Receipt Brand Header --}}
                    <div class="tr-header">
                        <div class="tr-brand">شركة جواس</div>
                        <div class="tr-subtitle">سند مرتجع مبيعات ميداني</div>

                        <div
                            x-show="$store.ui.activeReturnReceipt.is_offline"
                            class="tr-reprint-badge"
                        >
                            سند محلي — بانتظار المزامنة
                        </div>
                    </div>

                    {{-- Metadata & Customer Block --}}
                    <div class="tr-section">
                        <div class="tr-row">
                            <span class="tr-label">رقم المرتجع:</span>
                            <span dir="ltr" class="tr-val" x-text="$store.ui.activeReturnReceipt.number"></span>
                        </div>
                        <div
                            x-show="$store.ui.activeReturnReceipt.invoice_number"
                            class="tr-row"
                        >
                            <span class="tr-label">مرجع الفاتورة الأصلية:</span>
                            <span dir="ltr" class="tr-val" x-text="$store.ui.activeReturnReceipt.invoice_number"></span>
                        </div>
                        <div class="tr-row">
                            <span class="tr-label">التاريخ:</span>
                            <span class="tr-val" x-text="$store.ui.activeReturnReceipt.timestamp_label"></span>
                        </div>
                        <div class="tr-row">
                            <span class="tr-label">الموزع:</span>
                            <span class="tr-val" x-text="$store.ui.activeReturnReceipt.distributor_name"></span>
                        </div>
                        <div class="tr-customer-block">
                            <div class="tr-row">
                                <span class="tr-label">العميل:</span>
                                <span class="tr-val" x-text="$store.ui.activeReturnReceipt.customer_name"></span>
                            </div>
                            <div
                                x-show="$store.ui.activeReturnReceipt.customer_meta"
                                class="tr-customer-sub"
                                x-text="$store.ui.activeReturnReceipt.customer_meta"
                            ></div>
                        </div>
                    </div>

                    {{-- Returned Items Breakdown --}}
                    <div class="tr-section">
                        <div class="tr-items-head">
                            <span>الصنف والكمية المرتجعة</span>
                            <span>الإجمالي (<span x-text="$store.ui.activeReturnReceipt.currency_symbol"></span>)</span>
                        </div>

                        <template x-for="(item, idx) in ($store.ui.activeReturnReceipt.items || [])" :key="'rrec-item-' + idx">
                            <div class="tr-item">
                                <div class="tr-item-top">
                                    <span>
                                        <span x-text="item.name"></span>
                                        <span
                                            x-show="item.is_clearance"
                                            style="display: inline-block; font-size: 9px; font-weight: 800; border: 1px solid #111827; padding: 0 4px; margin-right: 4px;"
                                        >سعر تصفية</span>
                                    </span>
                                    <span class="shrink-0">
                                        <span x-text="$store.ui.formatMoney(item.line_total)"></span>
                                        <span x-text="item.currency_symbol || $store.ui.activeReturnReceipt.currency_symbol"></span>
                                    </span>
                                </div>
                                <div
                                    x-show="item.breakdown_text"
                                    class="tr-item-breakdown"
                                    x-text="item.breakdown_text"
                                ></div>
                            </div>
                        </template>
                    </div>

                    {{-- Financial Summary --}}
                    <div class="tr-totals">
                        <div class="tr-row">
                            <span>عملة المرتجع:</span>
                            <span class="tr-val" dir="ltr" x-text="$store.ui.activeReturnReceipt.currency_code"></span>
                        </div>

                        <div class="tr-grand-row" style="margin-top: 4px; margin-bottom: 6px; padding-bottom: 6px; border-bottom: 1px dashed #4b5563;">
                            <span>إجمالي قيمة المرتجع:</span>
                            <span>
                                <span x-text="$store.ui.formatMoney($store.ui.activeReturnReceipt.total_amount)"></span>
                                <span x-text="$store.ui.activeReturnReceipt.currency_symbol"></span>
                            </span>
                        </div>

                        <div class="tr-row">
                            <span class="tr-label">طريقة التسوية:</span>
                            <span class="tr-val" x-text="$store.ui.activeReturnReceipt.settlement_label"></span>
                        </div>

                        <div
                            x-show="$store.ui.activeReturnReceipt.customer_balance !== null && $store.ui.activeReturnReceipt.customer_balance !== undefined"
                            class="tr-grand-row"
                        >
                            <span x-text="$store.ui.balance.receiptLine($store.ui.activeReturnReceipt.customer_balance, $store.ui.activeReturnReceipt.currency_code).label"></span>
                            <span x-text="$store.ui.balance.receiptLine($store.ui.activeReturnReceipt.customer_balance, $store.ui.activeReturnReceipt.currency_code).value"></span>
                        </div>

                        <div
                            x-show="$store.ui.activeReturnReceipt.notes"
                            style="font-size: 11px; margin-top: 6px; padding-top: 6px; border-top: 1px solid #d1d5db;"
                        >
                            <span class="tr-label">ملاحظات:</span>
                            <p style="font-weight: 600; margin: 2px 0 0 0;" x-text="$store.ui.activeReturnReceipt.notes"></p>
                        </div>
                    </div>

                    {{-- Official Footer --}}
                    <div class="tr-footer">
                        <div>شكراً لتعاملكم مع شركة جواس — يرجى الاحتفاظ بسند المرتجع للمراجعة والمطابقة</div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Bottom Print, WhatsApp Share & Close Buttons (Hidden during @media print) --}}
        <div class="no-print flex items-center gap-2 p-3.5 border-t border-light-outline-variant dark:border-dark-outline bg-light-surface-container dark:bg-dark-surface-container shrink-0">
            <button
                type="button"
                @click="$store.ui.printActiveReturnReceipt()"
                class="flex-1 h-11 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-extrabold shadow-sm active:scale-[0.99] transition flex items-center justify-center gap-1.5"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                </svg>
                <span>طباعة</span>
            </button>

            <button
                type="button"
                @click="$store.ui.shareReturnReceiptWhatsApp()"
                class="px-3.5 h-11 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm active:scale-[0.99] transition shrink-0"
            >
                واتساب
            </button>

            <button
                type="button"
                @click="$store.ui.closeReturnReceiptModal()"
                class="px-3.5 h-11 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high text-xs font-bold hover:opacity-90 transition shrink-0"
            >
                إغلاق
            </button>
        </div>
    </div>
</div>
