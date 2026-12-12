{{-- Global Multi-Currency Payment Collection Bottom Sheet Modal ("سند قبض جديد — له") --}}
<div
    x-cloak
    x-show="$store.ui.paymentModalOpen"
    class="fixed inset-0 z-50 flex items-end justify-center"
    aria-modal="true"
    role="dialog"
>
    {{-- Scrim --}}
    <div
        x-show="$store.ui.paymentModalOpen"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="$store.ui.paymentModalOpen = false"
        class="fixed inset-0 bg-black/50 jawas-sheet-backdrop"
    ></div>

    {{-- Bottom Sheet --}}
    <div
        x-show="$store.ui.paymentModalOpen"
        x-transition:enter="transition ease-out duration-250 transform"
        x-transition:enter-start="translate-y-full"
        x-transition:enter-end="translate-y-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="translate-y-0"
        x-transition:leave-end="translate-y-full"
        class="jawas-sheet-panel relative z-10 w-full max-w-[430px] max-h-[92vh] overflow-y-auto bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container rounded-t-2xl shadow-2xl border-t border-light-outline-variant dark:border-dark-outline px-5 pt-2 pb-6"
    >
        {{-- Drag Handle --}}
        <div class="jawas-drag-handle"></div>

        {{-- Header --}}
        <div class="flex items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-light-on-surface dark:text-dark-on-surface">
                        سند قبض جديد — له
                    </h3>
                    <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                        تحصيل دفعة نقدية أو عملات مع ترحيل فوري لكشف الحساب
                    </p>
                </div>
            </div>

            <button
                type="button"
                @click="$store.ui.paymentModalOpen = false"
                class="w-8 h-8 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center hover:opacity-80 transition"
                aria-label="إغلاق"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Closed / Missing Settlement Cycle Guard Banner --}}
        <div
            x-cloak
            x-show="$store.ui.bootstrapLoaded && !$store.ui.hasOpenCycle"
            class="mb-3 rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-2.5 text-xs font-extrabold text-light-danger-text dark:text-dark-danger-text"
        >
            تنبيه: لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن تحصيل سندات قبض حتى فتح دورة جديدة.
        </div>

        {{-- Inline Validation Error Banner (Single Error Display) --}}
        <div
            x-cloak
            x-show="$store.ui.paymentForm.errorMessage !== ''"
            class="mb-3 rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-2.5 text-xs font-bold text-light-danger-text dark:text-dark-danger-text"
            x-text="$store.ui.paymentForm.errorMessage"
        ></div>

        <form @submit.prevent="$store.ui.submitPaymentForm()" class="space-y-3.5 tabular-nums">
            {{-- 1. البقالة / العميل --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    البقالة / العميل
                </label>
                <select
                    x-model="$store.ui.paymentForm.customer_id"
                    @change="$store.ui.syncPaymentDefaultTarget()"
                    :disabled="$store.ui.paymentForm.submitting"
                    class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-bold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                >
                    <option value="">اختر البقالة / العميل</option>
                    <template x-for="cust in $store.ui.sortedMergedCustomers" :key="cust.id">
                        <option
                            :value="String(cust.id)"
                            x-text="cust.name + ' (' + $store.ui.balance.text(cust.current_balance) + (Number(cust.balance_yer || 0) !== 0 ? ' | ' + $store.ui.balance.textForCurrency(cust.balance_yer, 'YER') : '') + ')'"
                        ></option>
                    </template>
                </select>

                {{-- Selected Customer Current Debt Pill --}}
                <div
                    x-show="$store.ui.selectedPaymentCustomer"
                    class="mt-1.5 space-y-1 px-2.5 py-1.5 rounded-lg bg-light-surface-container-high/70 dark:bg-dark-surface-container-high/50 text-xs"
                >
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">الرصيد السعودي:</span>
                        <span
                            class="font-extrabold tabular-nums"
                            :class="$store.ui.balance.textClass($store.ui.selectedPaymentCustomer ? $store.ui.selectedPaymentCustomer.current_balance : 0)"
                            x-text="$store.ui.balance.text($store.ui.selectedPaymentCustomer ? $store.ui.selectedPaymentCustomer.current_balance : 0)"
                        >خالص 0 ر.س</span>
                    </div>
                    <div
                        x-show="$store.ui.selectedPaymentCustomer && Number($store.ui.selectedPaymentCustomer.balance_yer || 0) !== 0"
                        class="flex items-center justify-between"
                    >
                        <span class="font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">الرصيد اليمني:</span>
                        <span
                            class="font-extrabold tabular-nums"
                            :class="$store.ui.balance.textClass($store.ui.selectedPaymentCustomer ? ($store.ui.selectedPaymentCustomer.balance_yer || 0) : 0)"
                            x-text="$store.ui.balance.textForCurrency($store.ui.selectedPaymentCustomer ? ($store.ui.selectedPaymentCustomer.balance_yer || 0) : 0, 'YER')"
                        >خالص 0 ر.ي</span>
                    </div>
                </div>

                {{-- Target Account Selector (SAR vs YER) --}}
                <div class="mt-2">
                    <label class="block text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant mb-1.5">
                        الحساب المستهدف للسداد
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="$store.ui.paymentForm.target_currency_code = 'SAR'"
                            :disabled="$store.ui.paymentForm.submitting"
                            :class="$store.ui.paymentForm.target_currency_code === 'SAR'
                                ? 'bg-primary text-white border-primary shadow-sm'
                                : 'bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface border-light-outline dark:border-dark-outline'"
                            class="h-10 rounded-xl border text-xs font-extrabold transition"
                        >
                            حساب السعودي (ر.س)
                        </button>
                        <button
                            type="button"
                            @click="$store.ui.paymentForm.target_currency_code = 'YER'"
                            :disabled="$store.ui.paymentForm.submitting"
                            :class="$store.ui.paymentForm.target_currency_code === 'YER'
                                ? 'bg-amber-600 text-white border-amber-600 shadow-sm'
                                : 'bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface border-light-outline dark:border-dark-outline'"
                            class="h-10 rounded-xl border text-xs font-extrabold transition"
                        >
                            حساب اليمني (ر.ي)
                        </button>
                    </div>
                </div>
            </div>

            {{-- 2. عملة السند (YER / SAR / USD) --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    عملة التحصيل
                </label>
                <div class="grid grid-cols-3 gap-2">
                    <template x-for="curr in $store.ui.activeCurrencies" :key="curr.code">
                        <button
                            type="button"
                            @click="$store.ui.paymentForm.currency_code = curr.code"
                            :disabled="$store.ui.paymentForm.submitting"
                            :class="$store.ui.paymentForm.currency_code === curr.code
                                ? 'bg-primary text-on-primary border-primary shadow-2xs'
                                : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline dark:border-dark-outline'"
                            class="h-10 rounded-xl border text-xs font-extrabold flex flex-col items-center justify-center leading-tight transition"
                        >
                            <span x-text="curr.code"></span>
                            <span
                                x-show="!curr.is_base"
                                class="text-[10px] opacity-85 tabular-nums"
                                x-text="curr.code === 'YER' ? ($store.ui.formatExchangeRate(curr.exchange_rate) + ' ر.ي/س') : ($store.ui.formatExchangeRate(curr.exchange_rate) + ' ر.س')"
                            ></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- 3. المبلغ المستلم --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high">
                        المبلغ المستلم (<span x-text="$store.ui.paymentForm.currency_code">YER</span>)
                    </label>
                    <button
                        type="button"
                        x-show="$store.ui.selectedPaymentCustomer && Number($store.ui.paymentForm.target_currency_code === 'YER' ? ($store.ui.selectedPaymentCustomer.balance_yer || 0) : ($store.ui.selectedPaymentCustomer.current_balance || 0)) > 0"
                        @click="$store.ui.fillFullPaymentBalance()"
                        class="text-[11px] font-extrabold text-primary dark:text-dark-success-text hover:underline"
                    >
                        سداد كامل الرصيد
                    </button>
                </div>
                <input
                    type="number"
                    inputmode="decimal"
                    min="0.01"
                    step="any"
                    x-model="$store.ui.paymentForm.amount"
                    :disabled="$store.ui.paymentForm.submitting"
                    placeholder="0"
                    class="w-full h-12 px-4 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-lg font-extrabold text-light-success-text dark:text-dark-success-text focus:outline-none focus:border-primary disabled:opacity-60"
                >

                {{-- Live Target Account Conversion Box (Conditional: hidden when collection currency matches target currency) --}}
                <div
                    x-show="$store.ui.paymentFormShowConversionBox"
                    class="mt-2 rounded-xl bg-light-success-bg dark:bg-dark-success-bg border border-success/50 px-3 py-2 text-xs text-light-success-text dark:text-dark-success-text space-y-0.5"
                >
                    <div class="flex items-center justify-between">
                        <span>سعر الصرف المعتمد:</span>
                        <span dir="ltr" class="jawas-bidi-ltr font-extrabold" x-text="$store.ui.paymentFormRateRelationLabel"></span>
                    </div>
                    <div class="flex items-center justify-between font-extrabold">
                        <span x-text="$store.ui.paymentForm.target_currency_code === 'YER' ? 'المعادل المخصوم من حساب اليمني:' : 'المعادل المخصوم من حساب السعودي:'"></span>
                        <span><span x-text="$store.ui.formatMoney($store.ui.paymentFormTargetAmount)">0</span> <span x-text="$store.ui.paymentFormTargetCurrencySymbol">ر.س</span></span>
                    </div>
                </div>
            </div>

            {{-- 4. ملاحظة (اختياري) --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    ملاحظة / بيان السند (اختياري)
                </label>
                <input
                    type="text"
                    maxlength="255"
                    x-model="$store.ui.paymentForm.notes"
                    :disabled="$store.ui.paymentForm.submitting"
                    placeholder="مثال: تحصيل نقدي من الحساب..."
                    class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/70 dark:placeholder:text-dark-on-surface-variant/70 focus:outline-none focus:border-primary disabled:opacity-60"
                >
            </div>

            <div class="jawas-modal-actions">
                <button
                    type="submit"
                    :disabled="$store.ui.paymentForm.submitting || ($store.ui.bootstrapLoaded && !$store.ui.hasOpenCycle)"
                    class="jawas-modal-btn-primary bg-primary text-on-primary text-sm shadow-sm hover:opacity-95 active:scale-[0.99] transition disabled:opacity-60"
                >
                    <svg x-show="!$store.ui.paymentForm.submitting" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                    </svg>
                    <span x-show="!$store.ui.paymentForm.submitting">حفظ وطباعة سند قبض</span>
                    <span x-cloak x-show="$store.ui.paymentForm.submitting">جاري حفظ السند...</span>
                </button>

                <button
                    type="button"
                    @click="$store.ui.paymentModalOpen = false"
                    :disabled="$store.ui.paymentForm.submitting"
                    class="jawas-modal-btn-secondary bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high text-sm hover:opacity-90 transition disabled:opacity-60"
                >
                    إلغاء
                </button>
            </div>
        </form>
    </div>
</div>
