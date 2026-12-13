{{-- Screen 3: Add New Grocery Store Bottom Sheet Modal (Wired to POST /api/v1/distributor/customers + Offline Outbox) --}}
<div
    x-cloak
    x-show="$store.ui.addStoreOpen"
    class="fixed inset-0 z-50 flex items-end justify-center"
    aria-modal="true"
    role="dialog"
>
    {{-- Scrim --}}
    <div
        x-show="$store.ui.addStoreOpen"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="$store.ui.addStoreOpen = false"
        class="fixed inset-0 bg-black/50 jawas-sheet-backdrop"
    ></div>

    {{-- Bottom Sheet --}}
    <div
        x-show="$store.ui.addStoreOpen"
        x-transition:enter="transition ease-out duration-250 transform"
        x-transition:enter-start="translate-y-full"
        x-transition:enter-end="translate-y-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="translate-y-0"
        x-transition:leave-end="translate-y-full"
        class="jawas-sheet-panel relative z-10 w-full max-w-[430px] max-h-[90vh] overflow-y-auto bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container rounded-t-2xl shadow-2xl border-t border-light-outline-variant dark:border-dark-outline px-5 pt-2 pb-6"
    >
        {{-- Drag Handle --}}
        <div class="jawas-drag-handle"></div>

        {{-- Sheet Header --}}
        <div class="flex items-start justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-light-success-bg dark:bg-dark-success-bg text-primary dark:text-dark-success-text flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" />
                        <circle cx="8.5" cy="7" r="4" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 8v6M23 11h-6" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-light-on-surface dark:text-dark-on-surface">إضافة بقالة جديدة</h3>
                    <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                        حفظ فوري (متصل أو بدون إنترنت مع حماية عدم التكرار)
                    </p>
                </div>
            </div>

            <button
                type="button"
                @click="$store.ui.addStoreOpen = false"
                class="w-8 h-8 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center hover:opacity-80 transition"
                aria-label="إغلاق"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Inline Validation Error Alert (Single Error Display — No Duplicate Top Toast) --}}
        <div
            x-cloak
            x-show="$store.ui.newStore.errorMessage !== ''"
            class="mb-3 rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-2.5 text-xs font-bold text-light-danger-text dark:text-dark-danger-text"
            x-text="$store.ui.newStore.errorMessage"
        ></div>

        {{-- Soft Duplicate Warning (Non-blocking) --}}
        <div
            x-cloak
            x-show="$store.ui.duplicateCustomerWarning !== ''"
            class="mb-3 rounded-xl bg-light-warning-bg dark:bg-dark-warning-bg border border-warning px-3.5 py-2.5 text-xs font-bold text-light-warning-text dark:text-dark-warning-text"
            x-text="$store.ui.duplicateCustomerWarning"
        ></div>

        {{-- Form Inputs --}}
        <form @submit.prevent="$store.ui.submitNewStore()" class="space-y-3.5">
            {{-- 1. اسم البقالة / العميل --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    اسم البقالة / العميل
                </label>
                <input
                    type="text"
                    x-model="$store.ui.newStore.name"
                    :disabled="$store.ui.newStore.submitting"
                    placeholder="أدخل اسم البقالة"
                    class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/70 dark:placeholder:text-dark-on-surface-variant/70 focus:outline-none focus:border-primary disabled:opacity-60"
                >
            </div>

            {{-- 2. رقم الهاتف / واتساب (9 أرقام محلية فقط + بادئة +967 ثابتة) --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    رقم الهاتف / واتساب (9 أرقام — اختياري)
                </label>
                <div
                    dir="ltr"
                    class="flex items-center w-full h-11 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline overflow-hidden focus-within:border-primary"
                >
                    <span class="h-full px-3 bg-light-surface-container-high dark:bg-dark-surface-container-high border-r border-light-outline-variant dark:border-dark-outline flex items-center justify-center text-xs font-extrabold tabular-nums text-light-on-surface-variant dark:text-dark-on-surface-variant select-none shrink-0">
                        +967
                    </span>
                    <input
                        type="tel"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="9"
                        dir="ltr"
                        x-model="$store.ui.newStore.phone_local"
                        @input="$store.ui.onNewStorePhoneInput($event)"
                        :disabled="$store.ui.newStore.submitting"
                        placeholder="77XXXXXXX"
                        class="flex-1 min-w-0 h-full px-3.5 bg-transparent text-sm text-left font-bold tabular-nums tracking-wide text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/60 dark:placeholder:text-dark-on-surface-variant/60 focus:outline-none disabled:opacity-60"
                    >
                </div>
            </div>

            {{-- 3. المنطقة / خط السير (Live Regions from Bootstrap) --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    المنطقة / خط السير
                </label>
                <select
                    x-model="$store.ui.newStore.region_id"
                    :disabled="$store.ui.newStore.submitting || $store.ui.activeAddStoreRegions.length === 0"
                    class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-medium text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                >
                    <option value="">اختر المنطقة</option>
                    <template x-for="reg in $store.ui.activeAddStoreRegions" :key="reg.id">
                        <option :value="String(reg.id)" x-text="reg.name" :selected="String($store.ui.newStore.region_id) === String(reg.id)"></option>
                    </template>
                </select>
                <p
                    x-cloak
                    x-show="$store.ui.activeAddStoreRegions.length === 0"
                    class="mt-1.5 text-[11px] font-bold text-light-warning-text dark:text-dark-warning-text leading-relaxed"
                >
                    لم يتم تعيين خط سير لحسابك بعد — تواصل مع الإدارة لتعيين منطقتك ثم اضغط تحديث.
                </p>
            </div>

            {{-- 4. وصف المكان / المعلم القريب --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    وصف المكان / المعلم القريب (اختياري)
                </label>
                <input
                    type="text"
                    maxlength="255"
                    x-model="$store.ui.newStore.address"
                    :disabled="$store.ui.newStore.submitting"
                    placeholder="مثال: شارع الستين، بجانب مسجد..."
                    class="w-full h-11 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/70 dark:placeholder:text-dark-on-surface-variant/70 focus:outline-none focus:border-primary disabled:opacity-60"
                >
            </div>

            {{-- Footer Buttons: Primary | Secondary --}}
            <div class="jawas-modal-actions">
                <button
                    type="submit"
                    :disabled="$store.ui.newStore.submitting"
                    class="jawas-modal-btn-primary bg-primary text-on-primary text-sm shadow-sm hover:opacity-95 active:scale-[0.99] transition disabled:opacity-60"
                >
                    <span x-show="!$store.ui.newStore.submitting">+ إضافة بقالة</span>
                    <span x-cloak x-show="$store.ui.newStore.submitting">جاري الحفظ...</span>
                </button>
                <button
                    type="button"
                    @click="$store.ui.addStoreOpen = false"
                    :disabled="$store.ui.newStore.submitting"
                    class="jawas-modal-btn-secondary bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high text-sm hover:opacity-90 transition disabled:opacity-60"
                >
                    إلغاء
                </button>
            </div>
        </form>
    </div>
</div>
