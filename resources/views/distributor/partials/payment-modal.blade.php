{{-- Payment Bottom Sheet Modal ("له — تسجيل دفعة نقدية") --}}
<div
    x-cloak
    x-data="paymentModal(@js(['storeId' => $store['id'] ?? 1]))"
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
        class="fixed inset-0 bg-black/50"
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
        class="relative z-10 w-full max-w-[430px] bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container rounded-t-xl shadow-2xl border-t border-light-outline-variant dark:border-dark-outline px-5 pt-3 pb-6"
    >
        {{-- Drag Handle --}}
        <div class="w-11 h-1.5 rounded-full bg-light-outline dark:bg-dark-outline mx-auto mb-4"></div>

        {{-- Header --}}
        <div class="flex items-center justify-between gap-3 mb-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-light-on-surface dark:text-dark-on-surface">له — تسجيل دفعة نقدية</h3>
                    <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                        {{ $store['name'] ?? 'بقالة الأمل' }}
                    </p>
                </div>
            </div>

            <button
                type="button"
                @click="$store.ui.paymentModalOpen = false"
                class="w-8 h-8 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center"
                aria-label="إغلاق"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form @submit.prevent="submitPayment()" class="space-y-4">
            {{-- المبلغ المستلم (ر.ي) --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    المبلغ المستلم (ر.ي)
                </label>
                <input
                    type="number"
                    inputmode="numeric"
                    min="1"
                    step="any"
                    x-model="amount"
                    placeholder="0"
                    class="w-full h-12 px-4 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-lg font-extrabold text-light-success-text dark:text-dark-success-text focus:outline-none focus:border-primary"
                >
            </div>

            {{-- ملاحظة (اختياري) --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    ملاحظة (اختياري)
                </label>
                <input
                    type="text"
                    x-model="note"
                    placeholder="مثال: تحصيل نقدي من الحساب..."
                    class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/70 dark:placeholder:text-dark-on-surface-variant/70 focus:outline-none focus:border-primary"
                >
            </div>

            <button
                type="submit"
                class="w-full h-12 rounded-xl bg-primary text-on-primary text-sm font-bold shadow-sm hover:opacity-95 active:scale-[0.99] transition flex items-center justify-center gap-2"
            >
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                </svg>
                <span>حفظ وطباعة سند قبض</span>
            </button>
        </form>
    </div>
</div>
