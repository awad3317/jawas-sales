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
        class="no-print fixed inset-0 bg-black/60 backdrop-blur-2xs"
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
                    x-text="$store.ui.activeReceipt && $store.ui.activeReceipt.type === 'payment' ? 'معاينة وطباعة سند القبض' : 'معاينة وطباعة فاتورة البيع'"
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
                {{-- Pure Black-on-White 58mm/80mm Thermal Paper Container --}}
                <div
                    id="thermal-receipt-paper"
                    dir="rtl"
                    class="w-full max-w-[302px] mx-auto bg-white text-black rounded-lg shadow-sm border border-slate-300 px-3.5 py-4 text-xs leading-relaxed tabular-nums"
                >
                    {{-- Receipt Brand Header --}}
                    <div class="text-center border-b-2 border-dashed border-black pb-2.5 space-y-0.5">
                        <div class="text-base font-extrabold tracking-tight text-black">
                            <span x-text="$store.ui.activeReceipt.type === 'payment' ? 'شركة جواس — سند قبض' : 'شركة جواس'"></span>
                        </div>
                        <div class="text-[11px] font-bold text-black">
                            <span x-text="$store.ui.activeReceipt.type === 'payment' ? 'إيصال تحصيل مالي معتمد' : 'فاتورة مبيعات ميدانية'"></span>
                        </div>

                        {{-- Reprint Notice (Shown whenever print_count >= 1) --}}
                        <div
                            x-show="Number($store.ui.activeReceipt.print_count) >= 1"
                            class="inline-block mt-1 px-2 py-0.5 border border-black rounded text-[10px] font-extrabold text-black"
                        >
                            نسخة معاد طباعتها (<span x-text="$store.ui.activeReceipt.print_count"></span>)
                        </div>

                        {{-- Offline Pending Reference Badge --}}
                        <div
                            x-show="$store.ui.activeReceipt.is_offline"
                            class="inline-block mt-1 px-2 py-0.5 border border-dashed border-black rounded text-[10px] font-bold text-black"
                        >
                            إيصال محلي — بانتظار المزامنة
                        </div>
                    </div>

                    {{-- Common Metadata Block --}}
                    <div class="py-2.5 border-b border-dashed border-black space-y-1 text-[11px] text-black">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold" x-text="$store.ui.activeReceipt.type === 'payment' ? 'رقم السند:' : 'رقم الفاتورة:'"></span>
                            <span dir="ltr" class="font-extrabold" x-text="$store.ui.activeReceipt.number"></span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold">التاريخ:</span>
                            <span class="font-semibold" x-text="$store.ui.activeReceipt.timestamp_label"></span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold">الموزع:</span>
                            <span class="font-bold" x-text="$store.ui.activeReceipt.distributor_name"></span>
                        </div>
                        <div class="pt-0.5 border-t border-dotted border-black/40">
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-bold shrink-0" x-text="$store.ui.activeReceipt.type === 'payment' ? 'استلمنا من:' : 'العميل:'"></span>
                                <span class="font-extrabold text-left" x-text="$store.ui.activeReceipt.customer_name"></span>
                            </div>
                            <div
                                x-show="$store.ui.activeReceipt.customer_meta"
                                class="receipt-muted text-[10px] font-semibold text-black/80 text-left mt-0.5"
                                x-text="'📍 ' + $store.ui.activeReceipt.customer_meta"
                            ></div>
                        </div>
                    </div>

                    {{-- VARIANT A: SALES INVOICE BODY --}}
                    <template x-if="$store.ui.activeReceipt.type === 'invoice'">
                        <div>
                            {{-- Itemized Lines --}}
                            <div class="py-2 border-b-2 border-dashed border-black space-y-2 text-black">
                                <div class="flex items-center justify-between text-[10px] font-extrabold border-b border-black pb-1">
                                    <span>الصنف والكمية</span>
                                    <span>الإجمالي (ر.ي)</span>
                                </div>

                                <template x-for="(item, idx) in ($store.ui.activeReceipt.items || [])" :key="idx">
                                    <div class="space-y-0.5 border-b border-dotted border-black/30 pb-1.5 last:border-b-0 last:pb-0">
                                        <div class="flex items-start justify-between gap-2">
                                            <span class="font-extrabold text-[11px] leading-snug" x-text="item.name"></span>
                                            <span class="font-extrabold text-[11px] shrink-0" x-text="$store.ui.formatMoney(item.line_total)"></span>
                                        </div>
                                        <div class="flex items-center justify-between text-[10px] font-semibold text-black/85">
                                            <span x-text="item.units_summary"></span>
                                            <span x-text="item.price_detail"></span>
                                        </div>
                                        <div
                                            x-show="item.is_clearance"
                                            class="text-[10px] font-extrabold text-black"
                                        >
                                            * عرض تصفية على الكراتين (خصم: <span x-text="$store.ui.formatMoney(item.discount_amount)"></span> ر.ي)
                                        </div>
                                    </div>
                                </template>
                            </div>

                            {{-- Invoice Totals & Balances --}}
                            <div class="py-2.5 border-b border-dashed border-black space-y-1 text-[11px] text-black">
                                <div
                                    x-show="Number($store.ui.activeReceipt.discount_total_base) > 0"
                                    class="flex items-center justify-between"
                                >
                                    <span>الإجمالي قبل الخصم:</span>
                                    <span class="font-bold"><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.subtotal_base)"></span> ر.ي</span>
                                </div>

                                <div
                                    x-show="Number($store.ui.activeReceipt.discount_total_base) > 0"
                                    class="flex items-center justify-between"
                                >
                                    <span>إجمالي خصم التصفية:</span>
                                    <span class="font-bold">− <span x-text="$store.ui.formatMoney($store.ui.activeReceipt.discount_total_base)"></span> ر.ي</span>
                                </div>

                                <div class="flex items-center justify-between text-xs font-extrabold pt-0.5">
                                    <span>صافي الفاتورة:</span>
                                    <span><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.grand_total_base)"></span> ر.ي</span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <span>طريقة الدفع:</span>
                                    <span class="font-extrabold" x-text="$store.ui.activeReceipt.payment_type_label"></span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <span>المدفوع (باليمني):</span>
                                    <span class="font-extrabold"><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.paid_amount_base)"></span> ر.ي</span>
                                </div>

                                <div
                                    x-show="$store.ui.activeReceipt.is_foreign_currency && Number($store.ui.activeReceipt.paid_amount_original) > 0"
                                    class="receipt-box rounded border border-black/50 px-2 py-1 text-[10px] font-bold space-y-0.5"
                                >
                                    <div class="flex items-center justify-between">
                                        <span>المدفوع بالعملة:</span>
                                        <span>
                                            <span x-text="$store.ui.formatMoney($store.ui.activeReceipt.paid_amount_original)"></span>
                                            <span x-text="$store.ui.activeReceipt.currency_code"></span>
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span>سعر الصرف المعتمد:</span>
                                        <span><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.exchange_rate)"></span> ر.ي</span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between pt-0.5 border-t border-dotted border-black/40">
                                    <span class="font-bold">المتبقي آجل بهذه الفاتورة:</span>
                                    <span class="font-extrabold"><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.remaining_credit_base)"></span> ر.ي</span>
                                </div>

                                <div
                                    x-show="$store.ui.activeReceipt.customer_balance !== null && $store.ui.activeReceipt.customer_balance !== undefined"
                                    class="flex items-center justify-between pt-1 border-t border-black font-extrabold"
                                >
                                    <span x-text="$store.ui.balance.receiptLine($store.ui.activeReceipt.customer_balance).label"></span>
                                    <span x-text="$store.ui.balance.receiptLine($store.ui.activeReceipt.customer_balance).value"></span>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- VARIANT B: PAYMENT RECEIPT BODY --}}
                    <template x-if="$store.ui.activeReceipt.type === 'payment'">
                        <div class="py-2.5 border-b border-dashed border-black space-y-2 text-[11px] text-black">
                            <div class="receipt-box border-2 border-black rounded p-2 text-center space-y-0.5">
                                <div class="text-[10px] font-bold">المبلغ المستلم</div>
                                <div class="text-base font-extrabold">
                                    <span x-text="$store.ui.formatMoney($store.ui.activeReceipt.amount_original)"></span>
                                    <span x-text="$store.ui.activeReceipt.is_foreign_currency ? $store.ui.activeReceipt.currency_code : 'ر.ي'"></span>
                                </div>
                            </div>

                            <div
                                x-show="$store.ui.activeReceipt.is_foreign_currency"
                                class="space-y-1 border-b border-dotted border-black/40 pb-1.5"
                            >
                                <div class="flex items-center justify-between">
                                    <span>العملة المستلمة:</span>
                                    <span class="font-extrabold" x-text="$store.ui.activeReceipt.currency_code"></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span>سعر الصرف المعتمد:</span>
                                    <span class="font-bold"><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.exchange_rate)"></span> ر.ي</span>
                                </div>
                                <div class="flex items-center justify-between font-extrabold">
                                    <span>المعادل المقيد بالريال اليمني:</span>
                                    <span><span x-text="$store.ui.formatMoney($store.ui.activeReceipt.amount_base)"></span> ر.ي</span>
                                </div>
                            </div>

                            <div
                                x-show="$store.ui.activeReceipt.invoice_number"
                                class="flex items-center justify-between"
                            >
                                <span>مرتبط بالفاتورة:</span>
                                <span dir="ltr" class="font-extrabold" x-text="$store.ui.activeReceipt.invoice_number"></span>
                            </div>

                            <div
                                x-show="$store.ui.activeReceipt.note"
                                class="pt-0.5"
                            >
                                <span class="font-bold">البيان / ملاحظات:</span>
                                <p class="font-semibold mt-0.5" x-text="$store.ui.activeReceipt.note"></p>
                            </div>

                            <div
                                x-show="$store.ui.activeReceipt.customer_balance !== null && $store.ui.activeReceipt.customer_balance !== undefined"
                                class="flex items-center justify-between pt-1.5 border-t border-black font-extrabold text-xs"
                            >
                                <span x-text="$store.ui.balance.receiptLine($store.ui.activeReceipt.customer_balance).label"></span>
                                <span x-text="$store.ui.balance.receiptLine($store.ui.activeReceipt.customer_balance).value"></span>
                            </div>
                        </div>
                    </template>

                    {{-- Thermal Footer --}}
                    <div class="pt-2.5 text-center text-[10px] font-bold text-black space-y-0.5">
                        <div>شكراً لتعاملكم مع شركة جواس</div>
                        <div class="text-[9px] font-semibold">يرجى الاحتفاظ بالإيصال للمراجعة والمطابقة</div>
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
