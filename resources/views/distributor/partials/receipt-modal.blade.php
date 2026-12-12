{{-- Reusable 58mm / 80mm Thermal Receipt Print Modal (Sales Invoices & Payment Receipts) --}}
<div
    x-data
    x-cloak
    x-show="$store.ui.receiptModalOpen && $store.ui.activeReceipt"
    id="jawas-receipt-root"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    aria-modal="true"
    role="dialog"
>
    {{-- Scrim (Hidden during @media print) --}}
    <div
        @click="$store.ui.closeReceiptModal()"
        class="no-print fixed inset-0 bg-black/60 jawas-sheet-backdrop"
    ></div>

    {{-- Modal Shell --}}
    <div class="thermal-modal-shell relative z-10 w-full max-w-[380px] max-h-[92vh] flex flex-col rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline shadow-2xl overflow-hidden">
        {{-- Modal Action Header (Hidden during @media print) --}}
        <div class="no-print flex items-center justify-between gap-2 px-4 py-3 border-b border-light-outline-variant dark:border-dark-outline bg-brand-header text-on-brand-header shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                </svg>
                <h3
                    class="text-sm font-extrabold truncate"
                    x-text="$store.ui.activeReceipt && $store.ui.activeReceipt.type === 'payment' ? 'معاينة وطباعة سند القبض' : 'معاينة وطباعة فاتورة المبيعات'"
                >
                    معاينة وطباعة الإيصال
                </h3>
            </div>

            <button
                type="button"
                @click="$store.ui.closeReceiptModal()"
                class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition shrink-0"
                aria-label="إغلاق المعاينة"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Preview Viewport --}}
        <div class="thermal-scroll-viewport flex-1 overflow-y-auto p-3.5 bg-slate-200/80 dark:bg-slate-900/80">
            <template x-if="$store.ui.activeReceipt">
                {{-- Official Black-on-White 58mm/80mm Thermal Paper Container (Zero Emojis) --}}
                <div
                    id="thermal-receipt-paper"
                    dir="rtl"
                    class="tr-paper"
                >
                    {{-- Official Receipt Brand Header --}}
                    <div class="tr-header">
                        <div class="tr-brand">
                            <span x-text="$store.ui.activeReceipt.type === 'payment' ? 'شركة جواس — سند قبض' : 'شركة جواس'"></span>
                        </div>
                        <div class="tr-subtitle">
                            <span x-text="$store.ui.activeReceipt.type === 'payment' ? 'إيصال تحصيل مالي معتمد' : 'فاتورة مبيعات ميدانية'"></span>
                        </div>

                        {{-- Reprint Notice (Shown whenever print_count >= 1) --}}
                        <div
                            x-show="Number($store.ui.activeReceipt.print_count) >= 1"
                            class="tr-reprint-badge"
                        >
                            نسخة معاد طباعتها (<span x-text="$store.ui.activeReceipt.print_count"></span>)
                        </div>

                        {{-- Offline Pending Reference Badge --}}
                        <div
                            x-show="$store.ui.activeReceipt.is_offline"
                            class="tr-reprint-badge"
                        >
                            إيصال محلي — بانتظار المزامنة
                        </div>
                    </div>

                    {{-- Common Metadata & Customer Block --}}
                    <div class="tr-section">
                        <div class="tr-row">
                            <span class="tr-label" x-text="$store.ui.activeReceipt.type === 'payment' ? 'رقم السند:' : 'رقم الفاتورة:'"></span>
                            <span dir="ltr" class="tr-val" x-text="$store.ui.activeReceipt.number"></span>
                        </div>
                        <div class="tr-row">
                            <span class="tr-label">التاريخ:</span>
                            <span class="tr-val" x-text="$store.ui.activeReceipt.timestamp_label"></span>
                        </div>
                        <div class="tr-row">
                            <span class="tr-label">الموزع:</span>
                            <span class="tr-val" x-text="$store.ui.activeReceipt.distributor_name"></span>
                        </div>
                        <div class="tr-customer-block">
                            <div class="tr-row">
                                <span class="tr-label" x-text="$store.ui.activeReceipt.type === 'payment' ? 'استلمنا من:' : 'العميل:'"></span>
                                <span class="tr-val" x-text="$store.ui.activeReceipt.customer_name"></span>
                            </div>
                            <div
                                x-show="$store.ui.activeReceipt.customer_meta"
                                class="tr-customer-sub"
                                x-text="$store.ui.activeReceipt.customer_meta"
                            ></div>
                        </div>
                    </div>

                    {{-- VARIANT A: SALES INVOICE BODY --}}
                    <template x-if="$store.ui.activeReceipt.type === 'invoice'">
                        <div>
                            {{-- Itemized Lines --}}
                            <div class="tr-section">
                                <div class="tr-items-head">
                                    <span>الصنف والكمية</span>
                                    <span>الإجمالي (<span x-text="$store.ui.activeReceipt.currency_symbol || 'ر.س'">ر.س</span>)</span>
                                </div>

                                <template x-for="(item, idx) in ($store.ui.activeReceipt.items || [])" :key="idx">
                                    <div class="tr-item">
                                        <div class="tr-item-top">
                                            <span x-text="item.name"></span>
                                            <span class="shrink-0"><span x-text="$store.ui.formatMoney(item.line_total)"></span> <span x-text="$store.ui.activeReceipt.currency_symbol || 'ر.س'">ر.س</span></span>
                                        </div>
                                        <div
                                            x-show="item.breakdown_text"
                                            class="tr-item-breakdown"
                                            x-text="item.breakdown_text"
                                        ></div>
                                        <div
                                            x-show="Number(item.discount_amount) > 0"
                                            class="tr-item-discount"
                                        >
                                            خصم تصفية: −<span x-text="$store.ui.formatMoney(item.discount_amount)"></span> <span x-text="$store.ui.activeReceipt.currency_symbol || 'ر.س'">ر.س</span>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Invoice Totals & Balances --}}
                            <div class="tr-totals">
                                <div
                                    x-show="Number($store.ui.activeReceipt.discount_total_base) > 0"
                                    class="tr-row"
                                >
                                    <span>الإجمالي قبل الخصم:</span>
                                    <span class="tr-val"><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.subtotal_base)"></span> <span x-text="$store.ui.activeReceipt.currency_symbol || 'ر.س'">ر.س</span></span>
                                </div>

                                <div
                                    x-show="Number($store.ui.activeReceipt.discount_total_base) > 0"
                                    class="tr-row"
                                >
                                    <span>إجمالي خصم التصفية:</span>
                                    <span class="tr-val">− <span x-text="$store.ui.formatMoney($store.ui.activeReceipt.discount_total_base)"></span> <span x-text="$store.ui.activeReceipt.currency_symbol || 'ر.س'">ر.س</span></span>
                                </div>

                                <div class="tr-row">
                                    <span class="tr-label">صافي فاتورة المبيعات:</span>
                                    <span class="tr-val"><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.grand_total_base)"></span> <span x-text="$store.ui.activeReceipt.currency_symbol || 'ر.س'">ر.س</span></span>
                                </div>

                                <div class="tr-row">
                                    <span>طريقة الدفع:</span>
                                    <span class="tr-val" x-text="$store.ui.activeReceipt.payment_type_label"></span>
                                </div>

                                <div class="tr-row">
                                    <span>المدفوع (<span x-text="$store.ui.activeReceipt.currency_code || 'SAR'">SAR</span>):</span>
                                    <span class="tr-val"><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.paid_amount_base)"></span> <span x-text="$store.ui.activeReceipt.currency_symbol || 'ر.س'">ر.س</span></span>
                                </div>

                                {{-- Conditional Cross-Currency Payment Details --}}
                                <div
                                    x-show="$store.ui.activeReceipt.show_currency_box && Number($store.ui.activeReceipt.paid_amount_original) > 0"
                                    class="tr-sub-box"
                                >
                                    <div class="tr-row">
                                        <span>المدفوع فعلياً:</span>
                                        <span class="tr-val">
                                            <span x-text="$store.ui.formatMoney($store.ui.activeReceipt.paid_amount_original)"></span>
                                            <span x-text="$store.ui.activeReceipt.payment_currency_symbol"></span>
                                        </span>
                                    </div>
                                    <div class="tr-row">
                                        <span>سعر الصرف المعتمد:</span>
                                        <span dir="ltr" class="tr-val" x-text="$store.ui.activeReceipt.rate_relation_label"></span>
                                    </div>
                                    <div
                                        x-show="Number($store.ui.activeReceipt.rounding_diff_yer) !== 0"
                                        class="tr-row"
                                    >
                                        <span>فارق تقريب 100 ر.ي:</span>
                                        <span dir="ltr" class="tr-val" x-text="(Number($store.ui.activeReceipt.rounding_diff_yer) > 0 ? '+' : '') + $store.ui.formatMoney($store.ui.activeReceipt.rounding_diff_yer) + ' ر.ي'"></span>
                                    </div>
                                </div>

                                <div class="tr-row">
                                    <span class="tr-label">المتبقي آجل بهذه الفاتورة:</span>
                                    <span class="tr-val"><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.remaining_credit_base)"></span> <span x-text="$store.ui.activeReceipt.currency_symbol || 'ر.س'">ر.س</span></span>
                                </div>

                                <div
                                    x-show="$store.ui.activeReceipt.customer_balance !== null && $store.ui.activeReceipt.customer_balance !== undefined"
                                    class="tr-grand-row"
                                >
                                    <span x-text="$store.ui.balance.receiptLine($store.ui.activeReceipt.customer_balance, $store.ui.activeReceipt.balance_currency_code).label"></span>
                                    <span x-text="$store.ui.balance.receiptLine($store.ui.activeReceipt.customer_balance, $store.ui.activeReceipt.balance_currency_code).value"></span>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- VARIANT B: PAYMENT RECEIPT BODY --}}
                    <template x-if="$store.ui.activeReceipt.type === 'payment'">
                        <div class="tr-totals">
                            <div class="tr-box">
                                <div class="tr-muted" style="font-size: 10px; font-weight: 700;">المبلغ المستلم</div>
                                <div style="font-size: 15px; font-weight: 800; margin-top: 2px;">
                                    <span x-text="$store.ui.formatMoney($store.ui.activeReceipt.amount_original)"></span>
                                    <span x-text="$store.ui.activeReceipt.currency_symbol || 'ر.س'"></span>
                                </div>
                            </div>

                            <div
                                x-show="$store.ui.activeReceipt.show_currency_box"
                                class="tr-section"
                            >
                                <div class="tr-row">
                                    <span>العملة المستلمة:</span>
                                    <span class="tr-val" x-text="$store.ui.activeReceipt.currency_code"></span>
                                </div>
                                <div class="tr-row">
                                    <span>سعر الصرف المعتمد:</span>
                                    <span dir="ltr" class="tr-val" x-text="$store.ui.activeReceipt.rate_relation_label"></span>
                                </div>
                                <div class="tr-row">
                                    <span class="tr-label">المعادل المقيد (<span x-text="$store.ui.activeReceipt.target_currency_code || 'SAR'">SAR</span>):</span>
                                    <span class="tr-val"><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.target_amount != null ? $store.ui.activeReceipt.target_amount : $store.ui.activeReceipt.amount_base)"></span> <span x-text="$store.ui.activeReceipt.target_currency_symbol || 'ر.س'">ر.س</span></span>
                                </div>
                            </div>

                            <div
                                x-show="$store.ui.activeReceipt.invoice_number"
                                class="tr-row"
                            >
                                <span>مرتبط بالفاتورة:</span>
                                <span dir="ltr" class="tr-val" x-text="$store.ui.activeReceipt.invoice_number"></span>
                            </div>

                            <div
                                x-show="$store.ui.activeReceipt.note"
                                style="font-size: 11px; margin-top: 4px;"
                            >
                                <span class="tr-label">البيان / ملاحظات:</span>
                                <p style="font-weight: 600; margin: 2px 0 0 0;" x-text="$store.ui.activeReceipt.note"></p>
                            </div>

                            <div
                                x-show="$store.ui.activeReceipt.customer_balance !== null && $store.ui.activeReceipt.customer_balance !== undefined"
                                class="tr-grand-row"
                            >
                                <span x-text="$store.ui.balance.receiptLine($store.ui.activeReceipt.customer_balance, $store.ui.activeReceipt.balance_currency_code).label"></span>
                                <span x-text="$store.ui.balance.receiptLine($store.ui.activeReceipt.customer_balance, $store.ui.activeReceipt.balance_currency_code).value"></span>
                            </div>
                        </div>
                    </template>

                    {{-- Official Footer --}}
                    <div class="tr-footer">
                        <div>شكراً لتعاملكم مع شركة جواس</div>
                        <div class="tr-footer-sub">يرجى الاحتفاظ بالإيصال للمراجعة والمطابقة</div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Bottom Print & Close Buttons (Hidden during @media print) --}}
        <div class="no-print flex items-center gap-2.5 p-3.5 border-t border-light-outline-variant dark:border-dark-outline bg-light-surface-container dark:bg-dark-surface-container shrink-0">
            <button
                type="button"
                @click="$store.ui.printActiveReceipt()"
                :disabled="$store.ui.printingReceipt"
                class="w-[70%] h-11 rounded-xl bg-primary text-on-primary text-sm font-extrabold shadow-sm hover:opacity-95 active:scale-[0.99] transition flex items-center justify-center gap-2 disabled:opacity-60"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                </svg>
                <span>طباعة الإيصال</span>
            </button>

            <button
                type="button"
                @click="$store.ui.closeReceiptModal()"
                class="w-[30%] h-11 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high text-sm font-bold hover:opacity-90 transition"
            >
                إغلاق
            </button>
        </div>
    </div>
</div>
