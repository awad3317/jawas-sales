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
                    :value="$store.ui.paymentForm.customer_id"
                    @change="$store.ui.selectPaymentCustomer($event.target.value)"
                    :disabled="$store.ui.paymentForm.submitting"
                    class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-bold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                >
                    <option value="">اختر البقالة / العميل</option>
                    <template x-for="cust in $store.ui.sortedMergedCustomers" :key="cust.id">
                        <option
                            :value="String(cust.id)"
                            x-text="cust.name + ' (' + $store.ui.customerCurrencyBadges(cust).map(function(b){ return b.text; }).join(' • ') + ')'"
                        ></option>
                    </template>
                </select>

                {{-- Customer Account Selector Pills (Auto-selected when 1 indebted account, switchable when multiple) --}}
                <div
                    x-show="$store.ui.selectedCustomerAccounts.length > 0"
                    class="mt-2 space-y-1.5"
                >
                    <div class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        الحساب المستهدف بالتحصيل:
                    </div>
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                        <template x-for="acc in $store.ui.selectedCustomerAccounts" :key="'pacc-' + (acc.id || acc.currency_code)">
                            <button
                                type="button"
                                @click="$store.ui.selectPaymentAccount(acc)"
                                :disabled="$store.ui.paymentForm.submitting"
                                class="jawas-tap px-2.5 py-1.5 rounded-xl border text-xs font-extrabold whitespace-nowrap transition shrink-0 flex items-center gap-1.5"
                                :class="$store.ui.paymentFormAccountCurrency === String(acc.currency_code).toUpperCase()
                                    ? 'bg-primary text-on-primary border-primary shadow-2xs'
                                    : 'bg-light-surface dark:bg-dark-surface border-light-outline dark:border-dark-outline text-light-on-surface dark:text-dark-on-surface'"
                            >
                                <span x-text="acc.currency_code === 'SAR' ? 'دفتر السعودي' : (acc.currency_code === 'YER' ? 'دفتر اليمني' : 'دفتر ' + acc.currency_code)"></span>
                                <span
                                    class="px-1.5 py-0.5 rounded text-[10px] font-extrabold"
                                    :class="$store.ui.paymentFormAccountCurrency === String(acc.currency_code).toUpperCase() ? 'bg-white/20 text-white' : $store.ui.balance.badgeClass(acc.current_balance)"
                                    x-text="$store.ui.balance.text(acc.current_balance, acc.currency_code)"
                                ></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- 2. عملة الدفع المستلمة (Paid Currency) --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    عملة التحصيل المستلمة
                </label>
                <div class="grid grid-cols-3 gap-2">
                    <template x-for="curr in $store.ui.activeCurrencies" :key="curr.code">
                        <button
                            type="button"
                            @click="$store.ui.setPaymentPaidCurrency(curr.code)"
                            :disabled="$store.ui.paymentForm.submitting"
                            :class="$store.ui.paymentFormPaidCurrency === curr.code
                                ? 'bg-primary text-on-primary border-primary shadow-2xs'
                                : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline dark:border-dark-outline'"
                            class="h-10 rounded-xl border text-xs font-extrabold flex flex-col items-center justify-center leading-tight transition"
                        >
                            <span x-text="curr.code"></span>
                            <span
                                x-show="!curr.is_base"
                                class="text-[10px] opacity-85"
                                x-text="$store.ui.formatExchangeRate(curr.exchange_rate) + ' ر.ي'"
                            ></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- 3. المبلغ المستلم --}}
            <div>
                <div class="flex items-center justify-between mb-1.5 gap-2">
                    <label class="text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high">
                        المبلغ المستلم (<span x-text="$store.ui.paymentFormPaidCurrency">SAR</span>)
                    </label>
                    <button
                        type="button"
                        x-show="$store.ui.selectedPaymentAccount && Number($store.ui.selectedPaymentAccount.current_balance) > 0.009"
                        @click="$store.ui.fillFullAccountPayment()"
                        class="text-[11px] font-extrabold text-primary dark:text-dark-success-text hover:underline"
                    >
                        سداد كامل الرصيد
                    </button>
                </div>
                <input
                    type="number"
                    inputmode="decimal"
                    dir="ltr"
                    min="0.01"
                    step="any"
                    x-model="$store.ui.paymentForm.amount"
                    :disabled="$store.ui.paymentForm.submitting"
                    placeholder="0"
                    class="jawas-bidi-ltr w-full h-12 px-4 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-lg font-extrabold text-light-success-text dark:text-dark-success-text tabular-nums focus:outline-none focus:border-primary disabled:opacity-60"
                >

                {{-- Full Settlement Checkbox (Only when settling non-YER debt in YER) --}}
                <label
                    x-cloak
                    x-show="$store.ui.paymentFormCanFullSettleInYer"
                    class="mt-2 flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-light-surface-container-high/60 dark:bg-dark-surface-container-high/50 border border-light-outline-variant dark:border-dark-outline text-xs font-bold cursor-pointer"
                >
                    <span>تسوية كاملة للحساب بتقريب 100 ر.ي (<span x-text="$store.ui.formatMoney($store.ui.paymentFormFullYerRoundedAmount)"></span> ر.ي)</span>
                    <input
                        type="checkbox"
                        x-model="$store.ui.paymentForm.is_full_settlement"
                        @change="if($store.ui.paymentForm.is_full_settlement){ $store.ui.paymentForm.amount = $store.ui.paymentFormFullYerRoundedAmount; }"
                        class="w-4 h-4 rounded text-primary"
                    >
                </label>

                {{-- Single Live Cross-Currency Receipt Preview --}}
                <div
                    x-cloak
                    x-show="$store.ui.paymentFormIsCrossCurrency && Number($store.ui.paymentForm.amount) > 0"
                    class="mt-2 rounded-xl bg-light-success-bg dark:bg-dark-success-bg border border-success/50 px-3 py-2 text-xs font-bold text-light-success-text dark:text-dark-success-text"
                    x-text="$store.ui.paymentFormReceiptPreview"
                ></div>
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
