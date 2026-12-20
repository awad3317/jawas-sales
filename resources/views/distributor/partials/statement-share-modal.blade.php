{{-- Shareable & Printable Customer Account Statement Document Modal ("سند كشف حساب عميل") --}}
<div
    x-data
    x-cloak
    x-show="$store.ui.statementShareModal.open"
    id="jawas-statement-share-root"
    class="jawas-statement-share-root fixed inset-0 z-[56] flex items-center justify-center p-3"
    aria-modal="true"
    role="dialog"
>
    {{-- Scrim (Hidden during @media print) --}}
    <div
        @click="$store.ui.closeStatementShareModal()"
        class="no-print fixed inset-0 bg-black/60 jawas-sheet-backdrop"
    ></div>

    {{-- Modal Shell --}}
    <div class="thermal-modal-shell relative z-10 w-full max-w-[400px] max-h-[94vh] flex flex-col rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline shadow-2xl overflow-hidden">
        {{-- Modal Header & Quick Scope Controls (Hidden during @media print) --}}
        <div class="no-print shrink-0">
            <div class="flex items-center justify-between gap-2 px-4 py-3 bg-brand-header text-on-brand-header">
                <div class="flex items-center gap-2 min-w-0">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <h3 class="text-sm font-extrabold truncate">سند كشف حساب عميل</h3>
                </div>

                <button
                    type="button"
                    @click="$store.ui.closeStatementShareModal()"
                    class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition shrink-0"
                    aria-label="إغلاق معاينة كشف الحساب"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Period & Currency Scope Controls --}}
            <div class="px-3.5 py-2.5 bg-light-surface dark:bg-dark-surface border-b border-light-outline-variant dark:border-dark-outline space-y-2">
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                    <button
                        type="button"
                        @click="$store.ui.setStatementSharePeriod('7')"
                        :class="$store.ui.statementShareModal.period === '7'
                            ? 'bg-emerald-700 text-white border-emerald-700'
                            : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                        class="jawas-tap px-3 py-1 rounded-full border text-[11px] font-extrabold whitespace-nowrap shrink-0 transition"
                    >آخر 7 أيام</button>
                    <button
                        type="button"
                        @click="$store.ui.setStatementSharePeriod('30')"
                        :class="$store.ui.statementShareModal.period === '30'
                            ? 'bg-emerald-700 text-white border-emerald-700'
                            : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                        class="jawas-tap px-3 py-1 rounded-full border text-[11px] font-extrabold whitespace-nowrap shrink-0 transition"
                    >آخر 30 يوماً</button>
                    <button
                        type="button"
                        @click="$store.ui.setStatementSharePeriod('all')"
                        :class="$store.ui.statementShareModal.period === 'all'
                            ? 'bg-emerald-700 text-white border-emerald-700'
                            : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                        class="jawas-tap px-3 py-1 rounded-full border text-[11px] font-extrabold whitespace-nowrap shrink-0 transition"
                    >الكل</button>

                    <template x-if="$store.ui.statementShareCurrencies.length > 1">
                        <div class="contents">
                            <span class="w-px h-4 bg-light-outline-variant dark:bg-dark-outline shrink-0"></span>
                            <button
                                type="button"
                                @click="$store.ui.setStatementShareCurrency('ALL')"
                                :class="$store.ui.statementShareModal.currency === 'ALL'
                                    ? 'bg-amber-600 text-white border-amber-600'
                                    : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                                class="jawas-tap px-2.5 py-1 rounded-full border text-[11px] font-bold whitespace-nowrap shrink-0 transition"
                            >الكل</button>
                            <template x-for="cCode in $store.ui.statementShareCurrencies" :key="'sscur-' + cCode">
                                <button
                                    type="button"
                                    @click="$store.ui.setStatementShareCurrency(cCode)"
                                    :class="$store.ui.statementShareModal.currency === cCode
                                        ? 'bg-amber-600 text-white border-amber-600'
                                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                                    class="jawas-tap px-2.5 py-1 rounded-full border text-[11px] font-extrabold whitespace-nowrap shrink-0 transition"
                                    x-text="$store.ui.currencySymbol(cCode)"
                                ></button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Scrollable Clean B&W Print-Friendly Statement Preview --}}
        <div class="thermal-scroll-viewport flex-1 overflow-y-auto p-3.5 bg-slate-200/80 dark:bg-slate-900/80">
            <div
                id="thermal-statement-paper"
                dir="rtl"
                class="tr-paper"
            >
                {{-- Header --}}
                <div class="tr-header">
                    <div class="tr-brand">شركة جواس</div>
                    <div class="tr-subtitle">سند كشف حساب عميل</div>
                </div>

                {{-- Metadata --}}
                <div class="tr-section">
                    <div class="tr-row">
                        <span class="tr-label">تاريخ الإصدار:</span>
                        <span class="tr-val" x-text="$store.ui.statementShareModal.issued_at_label"></span>
                    </div>
                    <div class="tr-row">
                        <span class="tr-label">الفترة:</span>
                        <span class="tr-val" x-text="$store.ui.statementSharePeriodLabel"></span>
                    </div>
                    <div class="tr-row">
                        <span class="tr-label">الموزع:</span>
                        <span class="tr-val" x-text="$store.ui.statementShareModal.distributor_name"></span>
                    </div>
                    <div class="tr-customer-block">
                        <div class="tr-row">
                            <span class="tr-label">العميل:</span>
                            <span class="tr-val" x-text="$store.ui.statementShareModal.customer_name"></span>
                        </div>
                        <div
                            x-show="$store.ui.statementShareModal.customer_meta"
                            class="tr-customer-sub"
                            x-text="$store.ui.statementShareModal.customer_meta"
                        ></div>
                    </div>
                </div>

                {{-- Per-Currency Financial Summary (NEVER sums mixed currencies) --}}
                <div class="tr-section">
                    <div style="font-size: 11px; font-weight: 800; margin-bottom: 6px; text-align: right;">الملخص المالي حسب العملة</div>

                    <template x-for="sum in $store.ui.statementShareView.summaries" :key="'stsum-' + sum.currency_code">
                        <div class="tr-sub-box" style="margin-bottom: 6px; padding: 6px 8px;">
                            <div style="font-size: 10px; font-weight: 800; margin-bottom: 4px; border-bottom: 1px solid #d1d5db; padding-bottom: 3px;" x-text="'حساب ' + sum.currency_code + ' (' + sum.symbol + ')'"></div>
                            <div class="tr-row">
                                <span>إجمالي المبيعات (عليه):</span>
                                <span class="tr-val"><span x-text="$store.ui.formatMoney(sum.sales_debit)"></span> <span x-text="sum.symbol"></span></span>
                            </div>
                            <div class="tr-row">
                                <span>إجمالي التحصيلات (له):</span>
                                <span class="tr-val"><span x-text="$store.ui.formatMoney(sum.payments_credit)"></span> <span x-text="sum.symbol"></span></span>
                            </div>
                            <div x-show="Number(sum.returns_credit) > 0.009" class="tr-row">
                                <span>إجمالي المرتجعات (خصم مديونية):</span>
                                <span class="tr-val"><span x-text="$store.ui.formatMoney(sum.returns_credit)"></span> <span x-text="sum.symbol"></span></span>
                            </div>
                            <div class="tr-grand-row" style="margin-top: 4px; padding-top: 4px;">
                                <span>الرصيد الحالي:</span>
                                <span x-text="$store.ui.balance.text(sum.current_balance, sum.currency_code)"></span>
                            </div>
                        </div>
                    </template>

                    <div
                        x-show="$store.ui.statementShareView.summaries.length === 0"
                        style="font-size: 11px; text-align: center; padding: 6px 0;"
                    >لا توجد أرصدة أو حركات للعرض</div>
                </div>

                {{-- Movements Table (Up to 40 Recent Rows) --}}
                <div class="tr-section">
                    <div class="tr-items-head">
                        <span>التاريخ / الحركة</span>
                        <span>المبلغ</span>
                    </div>

                    <div
                        x-show="$store.ui.statementShareView.rows.length === 0"
                        style="font-size: 11px; text-align: center; padding: 8px 0;"
                    >لا توجد حركات مسجلة ضمن الفترة المحددة</div>

                    <template x-for="(row, rIdx) in $store.ui.statementShareView.previewRows" :key="'strow-' + (row.key || rIdx)">
                        <div class="tr-item">
                            <div class="tr-item-top">
                                <span x-text="row.label"></span>
                                <span class="shrink-0" x-text="row.amount_text"></span>
                            </div>
                            <div class="tr-item-breakdown" style="display: flex; justify-content: space-between; gap: 6px;">
                                <span x-text="row.date_label"></span>
                                <span x-show="row.sublabel" x-text="row.sublabel"></span>
                            </div>
                        </div>
                    </template>

                    <div
                        x-show="$store.ui.statementShareView.extraCount > 0"
                        style="text-align: center; font-size: 10px; font-weight: 700; padding-top: 6px;"
                        x-text="'+ ' + $store.ui.statementShareView.extraCount + ' حركة إضافية'"
                    ></div>
                </div>

                {{-- Official Footer --}}
                <div class="tr-footer">
                    <div>شكراً لتعاملكم مع شركة جواس — كشف حساب للمراجعة والمطابقة</div>
                </div>
            </div>
        </div>

        {{-- 4 Mobile-Friendly Action Buttons (Hidden during @media print) --}}
        <div class="no-print p-3 border-t border-light-outline-variant dark:border-dark-outline bg-light-surface-container dark:bg-dark-surface-container space-y-2 shrink-0">
            <button
                type="button"
                @click="$store.ui.shareStatementImage()"
                :disabled="$store.ui.statementShareModal.busy"
                class="jawas-tap w-full h-11 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-extrabold shadow-sm flex items-center justify-center gap-2 transition disabled:opacity-60"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                </svg>
                <span x-text="$store.ui.statementShareModal.busy ? 'جاري تجهيز الصورة...' : 'مشاركة (واتساب / بلوتوث)'">مشاركة (واتساب / بلوتوث)</span>
            </button>

            <div class="grid grid-cols-3 gap-1.5">
                <button
                    type="button"
                    @click="$store.ui.downloadStatementImage()"
                    :disabled="$store.ui.statementShareModal.busy"
                    class="jawas-tap h-10 px-2 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface text-[11px] font-extrabold flex items-center justify-center gap-1 transition disabled:opacity-60"
                >
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3" />
                    </svg>
                    <span>حفظ بالجوال</span>
                </button>

                <button
                    type="button"
                    @click="$store.ui.shareStatementTextWhatsApp()"
                    class="jawas-tap h-10 px-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-extrabold flex items-center justify-center gap-1 transition"
                >
                    <span>واتساب (نص)</span>
                </button>

                <button
                    type="button"
                    @click="$store.ui.printStatementPaper()"
                    class="jawas-tap h-10 px-2 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface text-[11px] font-extrabold flex items-center justify-center gap-1 transition"
                >
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                    </svg>
                    <span>طباعة / PDF</span>
                </button>
            </div>
        </div>
    </div>
</div>
