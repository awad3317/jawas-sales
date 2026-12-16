@extends('distributor.layouts.app')

@section('title', 'استلام بضاعة (عهدة جديدة) — شركة جواس')

@section('content')
<div
    x-data="custodyScreen(@js([
        'paperInvoice' => $paperInvoice,
        'items' => $items,
    ]))"
    @keydown.escape.window="closeCustodyMenu(); if (photoModalOpen) { closeCustodyPhoto(); } if (detailModalOpen) { closeCustodyDetails(); }"
    class="flex-1 flex flex-col min-h-screen"
>
    {{-- Top Bar + Segmented Tabs (New Custody vs Custody History) --}}
    <header class="jawas-safe-header sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 pt-3.5 pb-3 shadow-md space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-3 min-w-0">
                <a
                    href="{{ route('distributor.home') }}"
                    class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center shrink-0 transition"
                    aria-label="رجوع"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7" />
                    </svg>
                </a>
                <div class="min-w-0">
                    <h1 class="text-base font-extrabold leading-tight truncate">استلام بضاعة (عهدة جديدة)</h1>
                    <p class="text-[11px] text-emerald-100/85 mt-0.5 truncate">مطابقة الفاتورة الورقية بالكرتون والوحدة الصغرى</p>
                </div>
            </div>

            <button
                type="button"
                x-cloak
                x-show="$store.ui.outboxTotalCount > 0"
                @click="$store.ui.handleOutboxBadgeTap()"
                class="px-2.5 py-1 rounded-xl text-[11px] font-extrabold shrink-0 tabular-nums transition"
                :class="$store.ui.outboxFailedCount > 0 ? 'bg-danger text-white' : 'bg-warning text-on-warning'"
            >
                بانتظار المزامنة: <span x-text="$store.ui.outboxTotalCount">0</span>
            </button>
        </div>

        <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-black/20">
            <button
                type="button"
                @click="activeTab = 'receive'"
                :class="activeTab === 'receive'
                    ? 'bg-white text-brand-header shadow-sm'
                    : 'text-emerald-100 hover:bg-white/10'"
                class="h-9 rounded-lg text-xs font-extrabold transition"
            >
                استلام عهدة جديدة
            </button>
            <button
                type="button"
                @click="activeTab = 'history'; loadHistory(true);"
                :class="activeTab === 'history'
                    ? 'bg-white text-brand-header shadow-sm'
                    : 'text-emerald-100 hover:bg-white/10'"
                class="h-9 rounded-lg text-xs font-extrabold transition"
            >
                سجل العهد (<span class="tabular-nums" x-text="combinedCustodiesHistory.length">0</span>)
            </button>
        </div>
    </header>

    {{-- TAB 1: Receive New Custody --}}
    <main x-show="activeTab === 'receive'" class="flex-1 px-4 pt-4 pb-44 space-y-4">
        {{-- Closed / Missing Settlement Cycle Guard Banner --}}
        <div
            x-cloak
            x-show="$store.ui.bootstrapLoaded && !$store.ui.hasOpenCycle"
            class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-3 text-xs font-extrabold text-light-danger-text dark:text-dark-danger-text"
        >
            تنبيه: لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن استلام عهدة جديدة (متصل أو أوفلاين) قبل فتح دورة من الإدارة.
        </div>

        {{-- API / Validation Error Alert --}}
        <div
            x-cloak
            x-show="errorMessage !== ''"
            class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-3 text-xs font-extrabold text-light-danger-text dark:text-dark-danger-text"
            x-text="errorMessage"
        ></div>

        {{-- Submission Confirmation Card --}}
        <template x-if="lastSubmittedCustody">
            <div
                class="rounded-2xl border p-3.5 space-y-2"
                :class="lastSubmittedCustody.pending_sync
                    ? 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning text-light-warning-text dark:text-dark-warning-text'
                    : (lastSubmittedCustody.is_matched
                        ? 'bg-light-success-bg dark:bg-dark-success-bg border-success text-light-success-text dark:text-dark-success-text'
                        : 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning text-light-warning-text dark:text-dark-warning-text')"
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="text-xs font-extrabold">
                        <span x-show="lastSubmittedCustody.pending_sync">
                            ⏳ تم حفظ العهدة #<span x-text="lastSubmittedCustody.paper_invoice_number"></span> محلياً (بانتظار المزامنة)
                        </span>
                        <span x-show="!lastSubmittedCustody.pending_sync && lastSubmittedCustody.is_matched">
                            ✓ تم اعتماد العهدة #<span x-text="lastSubmittedCustody.paper_invoice_number"></span> — مطابقة للفاتورة الورقية
                        </span>
                        <span x-show="!lastSubmittedCustody.pending_sync && !lastSubmittedCustody.is_matched">
                            ⚠ تم اعتماد العهدة #<span x-text="lastSubmittedCustody.paper_invoice_number"></span> — تم تسجيل فارق للمراجعة
                        </span>
                    </div>
                    <button
                        type="button"
                        @click="activeTab = 'history'"
                        class="text-[11px] font-extrabold underline shrink-0"
                    >
                        عرض السجل
                    </button>
                </div>
                <div class="text-[11px] font-bold tabular-nums">
                    إجمالي الورقية: <span x-text="formatMoney(lastSubmittedCustody.paper_invoice_total)"></span> <span x-text="$store.ui.currencySymbol(lastSubmittedCustody.currency_code || 'SAR')"></span> •
                    المحسوب: <span x-text="formatMoney(lastSubmittedCustody.calculated_total)"></span> <span x-text="$store.ui.currencySymbol(lastSubmittedCustody.currency_code || 'SAR')"></span>
                </div>
            </div>
        </template>

        {{-- Paper Invoice Card --}}
        <section class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-4 shadow-2xs space-y-3.5">
            {{-- Custody Currency Pill Switcher (SAR default | YER | USD) --}}
            <div>
                <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                    عملة فاتورة العهدة
                </label>
                <div
                    class="grid gap-1.5 p-1 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline"
                    :style="'grid-template-columns: repeat(' + Math.max(1, custodyCurrencies.length) + ', minmax(0, 1fr))'"
                >
                    <template x-for="curr in custodyCurrencies" :key="curr.code">
                        <button
                            type="button"
                            @click="selectCustodyCurrency(curr.code)"
                            :disabled="submitting"
                            :class="custodyDisplayCurrencyCode === curr.code
                                ? 'bg-primary text-on-primary shadow-2xs'
                                : 'text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-high/50 dark:hover:bg-dark-surface-container-high/40'"
                            class="jawas-tap h-9 px-2 rounded-lg text-xs font-extrabold transition truncate"
                            x-text="curr.label"
                        ></button>
                    </template>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        رقم الفاتورة الورقية
                    </label>
                    <input
                        type="text"
                        x-model="invoiceNumber"
                        :disabled="submitting"
                        placeholder="مثال: INV-5001"
                        class="w-full h-11 px-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        إجمالي الفاتورة الورقية (<span x-text="custodyDisplayCurrencySymbol">ر.س</span>)
                    </label>
                    <input
                        type="number"
                        inputmode="decimal"
                        min="0"
                        step="any"
                        x-model="paperTotal"
                        :disabled="submitting"
                        placeholder="0"
                        class="w-full h-11 px-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                    >
                </div>
            </div>

            {{-- Dashed Camera Upload Box with Live Thumbnail Preview --}}
            <label class="block cursor-pointer">
                <input
                    type="file"
                    accept="image/*"
                    capture="environment"
                    @change="handlePhotoUpload($event)"
                    :disabled="submitting || compressingPhoto"
                    class="sr-only"
                >
                <div class="rounded-xl border-2 border-dashed border-primary/50 dark:border-dark-success-text/40 bg-light-success-bg/50 dark:bg-dark-success-bg/30 p-3.5 text-center hover:border-primary transition">
                    <template x-if="compressingPhoto">
                        <div class="flex flex-col items-center gap-1.5 py-2">
                            <div class="w-8 h-8 rounded-full border-2 border-primary/30 border-t-primary animate-spin"></div>
                            <div class="text-xs font-extrabold text-primary dark:text-dark-success-text">
                                جاري تحسين وضغط صورة الفاتورة...
                            </div>
                        </div>
                    </template>

                    <template x-if="!compressingPhoto && !photoPreview">
                        <div class="flex flex-col items-center gap-1.5 py-1">
                            <div class="w-10 h-10 rounded-full bg-primary/15 text-primary dark:text-dark-success-text flex items-center justify-center">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z" />
                                    <circle cx="12" cy="13" r="4" />
                                </svg>
                            </div>
                            <div class="text-xs font-extrabold text-primary dark:text-dark-success-text">
                                تصوير الفاتورة الورقية (إجباري)
                            </div>
                            <div class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                اضغط لفتح الكاميرا وإرفاق صورة واضحة للفاتورة
                            </div>
                        </div>
                    </template>

                    <template x-if="!compressingPhoto && photoPreview">
                        <div class="flex items-center gap-3 text-right">
                            <img
                                :src="photoPreview"
                                alt="معاينة الفاتورة الورقية"
                                class="w-16 h-16 rounded-lg object-cover border border-primary/40 shrink-0"
                            >
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-extrabold text-light-success-text dark:text-dark-success-text">
                                    <span>✓ تم إرفاق الصورة</span>
                                    <template x-if="photoSizeLabel">
                                        <span class="tabular-nums"> (<span x-text="photoSizeLabel"></span>)</span>
                                    </template>
                                </div>
                                <div class="text-[11px] font-bold text-primary dark:text-dark-success-text mt-1">
                                    اضغط لإعادة التصوير
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </label>
        </section>

        {{-- Mixed-Unit Quantity List (Cartons + Small Units without auto-conversion) --}}
        <section class="space-y-2">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                    كميات الأصناف المستلمة
                </h2>
                <span class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    أدخل الكميات كما في الفاتورة الورقية
                </span>
            </div>

            {{-- Sticky Search + Quick Filter Toolbar --}}
            <div
                x-ref="custodyToolbar"
                :style="'top: ' + toolbarStickyTop + 'px'"
                class="jawas-custody-toolbar sticky z-20 -mx-4 px-4 py-2.5 bg-light-surface dark:bg-dark-surface border-y border-light-outline-variant dark:border-dark-outline shadow-xs space-y-2"
            >
                <div class="relative">
                    <svg
                        class="w-4 h-4 text-light-on-surface-variant dark:text-dark-on-surface-variant absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.2"
                    >
                        <circle cx="11" cy="11" r="7" />
                        <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                    </svg>
                    <input
                        x-ref="custodySearchInput"
                        type="search"
                        inputmode="search"
                        enterkeyhint="search"
                        x-model="productSearch"
                        @input.debounce.120ms="resetVisibleLimit()"
                        placeholder="ابحث باسم الصنف أو الرمز..."
                        class="jawas-custody-search-input w-full h-10 rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline dark:border-dark-outline pr-9 pl-9 text-xs font-bold text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/70 focus:outline-none focus:border-primary"
                    >
                    <button
                        type="button"
                        x-cloak
                        x-show="String(productSearch || '').trim().length > 0"
                        @click="clearSearch()"
                        aria-label="مسح البحث"
                        class="jawas-custody-clear-btn absolute left-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-lg bg-light-surface-variant dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface flex items-center justify-center text-sm font-extrabold"
                    >
                        ×
                    </button>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <button
                        type="button"
                        @click="qtyFilter = 'all'; resetVisibleLimit()"
                        class="jawas-tap px-3 py-1 rounded-full text-xs font-extrabold border transition tabular-nums"
                        :class="qtyFilter === 'all'
                            ? 'bg-primary text-on-primary border-primary shadow-2xs'
                            : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface dark:text-dark-on-surface border-light-outline dark:border-dark-outline'"
                    >
                        الكل (<span x-text="currencyLines.length">0</span>)
                    </button>
                    <button
                        type="button"
                        @click="qtyFilter = 'entered'; resetVisibleLimit()"
                        class="jawas-tap px-3 py-1 rounded-full text-xs font-extrabold border transition tabular-nums"
                        :class="qtyFilter === 'entered'
                            ? 'bg-primary text-on-primary border-primary shadow-2xs'
                            : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface dark:text-dark-on-surface border-light-outline dark:border-dark-outline'"
                    >
                        المُدخَلة فقط (<span x-text="enteredCount">0</span>)
                    </button>
                    <button
                        type="button"
                        x-cloak
                        x-show="enteredCount > 0 || String(invoiceNumber || '').trim() !== '' || hasPaperTotal"
                        @click="confirmResetCustodyForm()"
                        :disabled="submitting"
                        class="mr-auto px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text border border-danger/30 hover:opacity-90 transition disabled:opacity-50"
                    >
                        مسح المسودة
                    </button>
                </div>

                {{-- Optional Category Chips (shown only when 2+ distinct categories exist) --}}
                <div
                    x-cloak
                    x-show="custodyCategories.length >= 2"
                    class="flex items-center gap-1.5 overflow-x-auto pb-0.5 no-scrollbar"
                >
                    <button
                        type="button"
                        @click="selectedCategoryId = 'all'; resetVisibleLimit()"
                        class="shrink-0 px-2.5 py-1 rounded-lg text-[11px] font-bold border transition"
                        :class="selectedCategoryId === 'all'
                            ? 'bg-emerald-600 text-white border-emerald-600'
                            : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline dark:border-dark-outline'"
                    >
                        جميع التصنيفات
                    </button>
                    <template x-for="cat in custodyCategories" :key="cat.id">
                        <button
                            type="button"
                            @click="selectedCategoryId = cat.id; resetVisibleLimit()"
                            class="shrink-0 px-2.5 py-1 rounded-lg text-[11px] font-bold border transition"
                            :class="selectedCategoryId === cat.id
                                ? 'bg-emerald-600 text-white border-emerald-600'
                                : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline dark:border-dark-outline'"
                            x-text="cat.name"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Empty State: No Entered Items Yet --}}
            <div
                x-cloak
                x-show="qtyFilter === 'entered' && enteredCount === 0"
                class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-5 text-center space-y-2.5"
            >
                <div class="text-xs font-extrabold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    لم يتم إدخال كميات بعد
                </div>
                <button
                    type="button"
                    @click="qtyFilter = 'all'; selectedCategoryId = 'all'"
                    class="jawas-tap px-3.5 py-1.5 rounded-xl bg-primary text-on-primary text-xs font-extrabold shadow-2xs"
                >
                    عرض جميع الأصناف
                </button>
            </div>

            {{-- Empty State: No Search Matches --}}
            <div
                x-cloak
                x-show="!(qtyFilter === 'entered' && enteredCount === 0) && filteredLines.length === 0"
                class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-5 text-center space-y-2.5"
            >
                <div class="text-xs font-extrabold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    لا توجد أصناف مطابقة
                </div>
                <button
                    type="button"
                    @click="clearSearch(); selectedCategoryId = 'all'"
                    class="jawas-tap px-3.5 py-1.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface"
                >
                    مسح البحث
                </button>
            </div>

            {{-- Compact High-Density Mixed-Unit Product Rows (Capped at visibleLimit = 20 initially) --}}
            <div class="space-y-2">
                <template x-for="line in displayedLines" :key="line.product_id">
                    <div
                        class="jawas-custody-row rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline px-3 py-2.5 shadow-2xs space-y-1.5"
                        :class="{ 'jawas-custody-row-active': isLineActive(line) }"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="text-[13px] font-extrabold text-light-on-surface dark:text-dark-on-surface leading-snug truncate" x-text="line.name"></span>
                                <span class="px-1.5 py-0.5 rounded bg-light-surface-container-high dark:bg-dark-surface-container-high text-[10px] font-extrabold shrink-0" x-text="line.currency_symbol"></span>
                            </div>
                            <span
                                class="px-2 py-0.5 rounded-lg text-[11px] font-extrabold tabular-nums shrink-0 transition"
                                :class="lineTotal(line) > 0
                                    ? 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text'
                                    : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-variant dark:text-dark-on-surface-variant'"
                            >
                                <span x-text="formatMoney(lineTotal(line))">0</span> <span x-text="line.currency_symbol"></span>
                            </span>
                        </div>

                        <div class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums leading-tight truncate">
                            <span x-text="formatMoney(line.carton_price)"></span> <span x-text="line.currency_symbol"></span>/<span x-text="line.large_unit_name"></span>
                            <template x-if="!Boolean(line.is_carton_only) && Number(line.units_per_carton) > 1">
                                <span>
                                    •
                                    <span x-text="formatMoney(line.small_unit_price)"></span> <span x-text="line.currency_symbol"></span>/<span x-text="line.small_unit_name"></span>
                                </span>
                            </template>
                            <span x-show="Boolean(line.is_carton_only) || Number(line.units_per_carton) === 1" class="text-primary dark:text-dark-success-text font-bold"> • <span x-text="line.large_unit_name"></span> فقط</span>
                        </div>

                        {{-- Quantity Inputs: Large Unit (always shown) + Small Unit (hidden when carton-only) --}}
                        <div class="grid gap-2 pt-0.5" :class="(Boolean(line.is_carton_only) || Number(line.units_per_carton) === 1) ? 'grid-cols-1' : 'grid-cols-2'">
                            <label class="jawas-custody-qty-box h-10 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline px-2.5 flex items-center justify-between gap-1.5">
                                <span class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant shrink-0" x-text="line.large_unit_name">
                                    كرتون
                                </span>
                                <input
                                    type="number"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    min="0"
                                    step="1"
                                    enterkeyhint="next"
                                    :enterkeyhint="(Boolean(line.is_carton_only) || Number(line.units_per_carton) === 1) ? 'done' : 'next'"
                                    x-model="line.cartons_qty"
                                    @focus="$event.target.select()"
                                    @input="sanitizeLineQty(line, 'cartons_qty', false)"
                                    @blur="sanitizeLineQty(line, 'cartons_qty', true)"
                                    @keydown.enter.prevent="(Boolean(line.is_carton_only) || Number(line.units_per_carton) === 1) ? handleSmallUnitEnter($event) : focusSmallUnitInput(line.product_id)"
                                    :disabled="submitting"
                                    class="w-16 h-8 bg-transparent text-center text-sm font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface focus:outline-none"
                                >
                            </label>

                            <label
                                x-show="!Boolean(line.is_carton_only) && Number(line.units_per_carton) > 1"
                                class="jawas-custody-qty-box h-10 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline px-2.5 flex items-center justify-between gap-1.5"
                            >
                                <span class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant shrink-0" x-text="line.small_unit_name">
                                    باكت
                                </span>
                                <input
                                    :id="'custody-small-unit-' + line.product_id"
                                    type="number"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    min="0"
                                    step="1"
                                    enterkeyhint="done"
                                    x-model="line.small_units_qty"
                                    @focus="$event.target.select()"
                                    @input="sanitizeLineQty(line, 'small_units_qty', false)"
                                    @blur="sanitizeLineQty(line, 'small_units_qty', true)"
                                    @keydown.enter.prevent="handleSmallUnitEnter($event)"
                                    :disabled="submitting"
                                    class="w-16 h-8 bg-transparent text-center text-sm font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface focus:outline-none"
                                >
                            </label>
                        </div>
                    </div>
                </template>

                <button
                    type="button"
                    x-cloak
                    x-show="hasMoreLines"
                    @click="loadMoreLines()"
                    class="jawas-tap w-full h-10 rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline text-xs font-extrabold text-primary dark:text-dark-success-text hover:opacity-90 transition tabular-nums"
                >
                    عرض المزيد (+20) • المتبقي (<span x-text="filteredLines.length - displayedLines.length">0</span>)
                </button>
            </div>
        </section>

        {{-- Live Real-Time Comparison Box --}}
        <section
            x-show="selectedLines.length > 0 || hasPaperTotal"
            class="rounded-2xl border p-3.5 space-y-1.5"
            :class="isMatched
                ? 'bg-light-success-bg dark:bg-dark-success-bg border-success text-light-success-text dark:text-dark-success-text'
                : 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning text-light-warning-text dark:text-dark-warning-text'"
        >
            <div class="text-xs font-extrabold">
                <span x-show="isMatched">✓ مطابق للفاتورة الورقية</span>
                <span x-show="!isMatched">
                    يوجد فارق بمقدار <span class="tabular-nums" x-text="formatMoney(absDifference)"></span> <span x-text="custodyDisplayCurrencySymbol"></span> — سيتم تسجيل ملاحظة للمراجعة
                </span>
            </div>
            <div class="text-[11px] font-semibold tabular-nums flex flex-wrap gap-x-2">
                <span>مجموع الأصناف: <strong x-text="formatMoney(itemsTotal) + ' ' + custodyDisplayCurrencySymbol"></strong></span>
                <template x-if="custodyTotalsByCurrency.length > 1">
                    <span x-text="'(' + custodyTotalsByCurrency.map(function(t){ return formatMoney(t.total) + ' ' + t.symbol; }).join(' + ') + ')'"></span>
                </template>
                <span>• إجمالي الورقية: <strong x-text="formatMoney(paperTotalNumber) + ' ' + custodyDisplayCurrencySymbol"></strong></span>
            </div>
        </section>
    </main>

    {{-- TAB 2: Custody History (Offline Outbox + Live GET /api/v1/distributor/custodies) --}}
    <main x-cloak x-show="activeTab === 'history'" class="flex-1 px-4 py-4 space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                سجل العهد المستلمة
            </h2>
            <button
                type="button"
                @click="$store.ui.refreshData(true).then(() => loadHistory(true))"
                :disabled="loadingHistory || $store.ui.syncing"
                class="text-xs font-extrabold text-primary dark:text-dark-success-text hover:underline disabled:opacity-60"
            >
                <span x-show="!loadingHistory && !$store.ui.syncing">تحديث السجل</span>
                <span x-show="loadingHistory || $store.ui.syncing">جاري التحميل...</span>
            </button>
        </div>

        <div
            x-show="!loadingHistory && combinedCustodiesHistory.length === 0"
            class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
        >
            لا توجد عهد مستلمة حتى الآن.
        </div>

        <div class="space-y-2.5 pb-6">
            <template x-for="custody in combinedCustodiesHistory" :key="custody.id">
                <div
                    @click="openCustodyDetails(custody)"
                    class="relative rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border px-4 py-3.5 shadow-2xs flex items-center justify-between gap-3 cursor-pointer active:bg-light-surface dark:active:bg-dark-surface transition-colors"
                    :class="[
                        custody.pending_sync
                            ? 'border-warning'
                            : (custody.sync_failed ? 'border-danger' : 'border-light-outline-variant dark:border-dark-outline'),
                        openCustodyMenuId === custody.id ? 'z-30' : ''
                    ]"
                >
                    {{-- Right side (RTL): Paper Invoice Number --}}
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-xl bg-light-success-bg dark:bg-dark-success-bg text-primary dark:text-dark-success-text flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h4m5-10V6a2 2 0 00-2-2H6a2 2 0 00-2 2v14l3-2 3 2 3-2 3 2 2-1.333V6z" />
                            </svg>
                        </span>
                        <span class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface truncate tabular-nums">
                            فاتورة ورقية #<span x-text="custody.paper_invoice_number"></span>
                        </span>
                    </div>

                    {{-- Left side (RTL): Total in Native Currency + 3-Dots Dropdown Menu --}}
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="text-sm font-extrabold text-primary dark:text-dark-success-text tabular-nums" dir="rtl">
                            <span x-text="formatMoney(custody.calculated_total != null ? custody.calculated_total : custody.paper_invoice_total)"></span>
                            <span x-text="$store.ui.currencySymbol(custody.currency_code || 'SAR')"></span>
                        </span>

                        <div class="relative" @click.stop>
                            <button
                                type="button"
                                @click="toggleCustodyMenu(custody.id)"
                                aria-label="خيارات العهدة"
                                :aria-expanded="openCustodyMenuId === custody.id"
                                class="w-9 h-9 rounded-full hover:bg-slate-100 dark:hover:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center transition"
                            >
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                                    <circle cx="12" cy="5.5" r="1.65" />
                                    <circle cx="12" cy="12" r="1.65" />
                                    <circle cx="12" cy="18.5" r="1.65" />
                                </svg>
                            </button>

                            <div
                                x-cloak
                                x-show="openCustodyMenuId === custody.id"
                                x-transition.opacity.duration.150ms
                                @click.outside="if (openCustodyMenuId === custody.id) { closeCustodyMenu(); }"
                                class="absolute left-0 top-10 z-30 w-52 rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline shadow-xl py-1.5"
                            >
                                <button
                                    type="button"
                                    @click="openCustodyPhoto(custody)"
                                    :disabled="!custodyHasPhoto(custody)"
                                    class="w-full px-3.5 py-2.5 text-right text-xs font-extrabold flex items-center justify-between gap-2 transition"
                                    :class="custodyHasPhoto(custody)
                                        ? 'text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface dark:hover:bg-dark-surface'
                                        : 'text-light-on-surface-variant dark:text-dark-on-surface-variant opacity-55 cursor-not-allowed'"
                                >
                                    <span class="flex items-center gap-2 min-w-0">
                                        <svg class="w-4 h-4 text-primary dark:text-dark-success-text shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="5" width="18" height="14" rx="2" />
                                            <circle cx="8.5" cy="10" r="1.5" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 15l-5-5L5 19" />
                                        </svg>
                                        <span>عرض صورة السند</span>
                                    </span>
                                    <span x-show="!custodyHasPhoto(custody)" class="text-[10px] font-bold shrink-0">(لا توجد صورة)</span>
                                </button>

                                <div class="my-1 border-t border-light-outline-variant dark:border-dark-outline"></div>

                                <button
                                    type="button"
                                    @click="openCustodyDetails(custody)"
                                    class="w-full px-3.5 py-2.5 text-right text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface dark:hover:bg-dark-surface flex items-center gap-2 transition"
                                >
                                    <svg class="w-4 h-4 text-primary dark:text-dark-success-text shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 6h6m-6 4h4" />
                                    </svg>
                                    <span>عرض التفاصيل</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </main>

    {{-- MODAL 1: Receipt Photo Viewer ("عرض صورة السند") --}}
    <div
        x-cloak
        x-show="photoModalOpen"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        aria-modal="true"
        role="dialog"
    >
        <div
            x-show="photoModalOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="closeCustodyPhoto()"
            class="fixed inset-0 bg-black/70 jawas-sheet-backdrop"
        ></div>

        <div
            x-show="photoModalOpen"
            x-transition:enter="transition ease-out duration-200 transform"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150 transform"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative z-10 w-full max-w-[400px] rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline shadow-2xl overflow-hidden"
        >
            <div class="bg-brand-header text-on-brand-header px-4 py-3 flex items-center justify-between gap-2">
                <h3 class="text-sm font-extrabold truncate tabular-nums">
                    صورة سند فاتورة #<span x-text="photoModalCustody ? photoModalCustody.paper_invoice_number : ''"></span>
                </h3>
                <button
                    type="button"
                    @click="closeCustodyPhoto()"
                    class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-base font-extrabold transition shrink-0"
                    aria-label="إغلاق"
                >
                    ×
                </button>
            </div>

            <div class="p-4 bg-light-surface dark:bg-dark-surface flex flex-col items-center justify-center min-h-[240px]">
                <div x-show="photoModalLoading" class="flex flex-col items-center gap-2.5 py-10">
                    <div class="w-9 h-9 rounded-full border-3 border-primary/25 border-t-primary animate-spin"></div>
                    <div class="text-xs font-extrabold text-primary dark:text-dark-success-text">
                        جاري تحميل صورة السند...
                    </div>
                </div>

                <div
                    x-show="!photoModalLoading && photoModalError !== ''"
                    class="w-full rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger/30 px-4 py-6 text-center space-y-2"
                >
                    <div class="text-xs font-extrabold text-light-danger-text dark:text-dark-danger-text leading-relaxed" x-text="photoModalError"></div>
                </div>

                <template x-if="!photoModalLoading && photoModalError === '' && photoModalSrc">
                    <img
                        :src="photoModalSrc"
                        :alt="'صورة سند فاتورة #' + (photoModalCustody ? photoModalCustody.paper_invoice_number : '')"
                        class="max-h-[75vh] w-auto mx-auto rounded-xl object-contain shadow-sm"
                    >
                </template>
            </div>
        </div>
    </div>

    {{-- MODAL 2: Custody Details Modal ("عرض التفاصيل") --}}
    <div
        x-cloak
        x-show="detailModalOpen"
        class="fixed inset-0 z-50 flex items-end justify-center"
        aria-modal="true"
        role="dialog"
    >
        <div
            x-show="detailModalOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="closeCustodyDetails()"
            class="fixed inset-0 bg-black/50 jawas-sheet-backdrop"
        ></div>

        <div
            x-show="detailModalOpen"
            x-transition:enter="transition ease-out duration-250 transform"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            class="jawas-sheet-panel relative z-10 w-full max-w-[430px] max-h-[90vh] flex flex-col bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container rounded-t-2xl shadow-2xl border-t border-light-outline-variant dark:border-dark-outline overflow-hidden"
        >
            {{-- Emerald Tinted Header --}}
            <div class="bg-brand-header text-on-brand-header px-5 pt-3 pb-4 space-y-2.5 shrink-0">
                <div class="jawas-drag-handle opacity-60"></div>
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-extrabold leading-tight tabular-nums">
                                تفاصيل العهدة #<span x-text="detailModalCustody ? detailModalCustody.paper_invoice_number : ''"></span>
                            </h3>
                            <span
                                class="px-2 py-0.5 rounded-md bg-white/15 text-white text-[11px] font-extrabold"
                                x-text="detailModalCustody ? $store.ui.currencySymbol(detailModalCustody.currency_code || 'SAR') : 'ر.س'"
                            ></span>
                        </div>
                        <p class="text-[11px] text-emerald-100/90 font-semibold tabular-nums" x-text="detailModalCustody ? formatDateLabel(detailModalCustody.device_created_at) : ''"></p>
                    </div>

                    <button
                        type="button"
                        @click="closeCustodyDetails()"
                        class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-base font-extrabold transition shrink-0"
                        aria-label="إغلاق"
                    >
                        ×
                    </button>
                </div>

                <div class="flex items-center gap-1.5 flex-wrap">
                    <span
                        x-show="detailModalCustody && detailModalCustody.is_matched"
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-white text-brand-header text-[11px] font-extrabold"
                    >
                        ✓ مطابق للفاتورة الورقية
                    </span>
                    <span
                        x-show="detailModalCustody && !detailModalCustody.is_matched"
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-amber-300 text-slate-900 text-[11px] font-extrabold tabular-nums"
                    >
                        فارق: <span class="mx-1" x-text="formatMoney(custodyVarianceAbs(detailModalCustody))"></span>
                        <span x-text="detailModalCustody ? $store.ui.currencySymbol(detailModalCustody.currency_code || 'SAR') : ''"></span>
                    </span>
                    <span
                        x-show="detailModalCustody && detailModalCustody.pending_sync"
                        class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-300 text-slate-900 text-[10.5px] font-extrabold"
                    >
                        بانتظار المزامنة
                    </span>
                    <span
                        x-show="detailModalCustody && detailModalCustody.sync_failed"
                        class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10.5px] font-extrabold"
                    >
                        فشلت المزامنة
                    </span>
                </div>
            </div>

            {{-- Body: Sync Error + Compact Totals Strip + Scrollable Items List --}}
            <div class="p-4 space-y-4 overflow-y-auto flex-1">
                <div
                    x-show="detailModalCustody && detailModalCustody.sync_error"
                    class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3 py-2 text-xs font-bold text-light-danger-text dark:text-dark-danger-text"
                    x-text="detailModalCustody ? detailModalCustody.sync_error : ''"
                ></div>

                <div class="grid grid-cols-2 gap-2.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline p-3 text-xs tabular-nums">
                    <div>
                        <span class="text-light-on-surface-variant dark:text-dark-on-surface-variant font-semibold">إجمالي الفاتورة الورقية</span>
                        <div class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface mt-0.5">
                            <span x-text="detailModalCustody ? formatMoney(detailModalCustody.paper_invoice_total) : '0'"></span>
                            <span x-text="detailModalCustody ? $store.ui.currencySymbol(detailModalCustody.currency_code || 'SAR') : ''"></span>
                        </div>
                    </div>
                    <div>
                        <span class="text-light-on-surface-variant dark:text-dark-on-surface-variant font-semibold">إجمالي الأصناف</span>
                        <div class="text-sm font-extrabold text-primary dark:text-dark-success-text mt-0.5">
                            <span x-text="detailModalCustody ? formatMoney(detailModalCustody.calculated_total) : '0'"></span>
                            <span x-text="detailModalCustody ? $store.ui.currencySymbol(detailModalCustody.currency_code || 'SAR') : ''"></span>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between px-0.5">
                        <h4 class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface">
                            المنتجات والبضاعة المستلمة
                        </h4>
                        <span class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums">
                            <span x-text="(detailModalCustody && detailModalCustody.items) ? detailModalCustody.items.length : 0">0</span> صنف
                        </span>
                    </div>

                    <div class="max-h-[50vh] overflow-y-auto rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline divide-y divide-light-outline-variant dark:divide-dark-outline">
                        <template x-for="item in ((detailModalCustody && detailModalCustody.items) ? detailModalCustody.items : [])" :key="item.id">
                            <div class="px-3 py-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="font-extrabold text-light-on-surface dark:text-dark-on-surface truncate" x-text="item.product_name || ('صنف #' + item.product_id)"></div>
                                    <span class="inline-flex px-2 py-0.5 rounded-md bg-light-surface-container-high dark:bg-dark-surface-container-high font-bold text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" x-text="formatCustodyItemUnits(item)"></span>
                                </div>
                                <div class="font-extrabold text-primary dark:text-dark-success-text shrink-0 tabular-nums">
                                    <span x-text="formatMoney(item.line_total)"></span>
                                    <span x-text="$store.ui.currencySymbol(item.currency_code || (detailModalCustody ? detailModalCustody.currency_code : 'SAR') || 'SAR')"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Quick Footer Action --}}
            <div class="px-4 py-3 bg-light-surface-container dark:bg-dark-surface-container border-t border-light-outline-variant dark:border-dark-outline flex items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    x-show="custodyHasPhoto(detailModalCustody)"
                    @click="switchToPhotoFromDetails()"
                    class="jawas-tap flex-1 h-10 rounded-xl bg-light-success-bg dark:bg-dark-success-bg text-primary dark:text-dark-success-text border border-primary/30 text-xs font-extrabold flex items-center justify-center gap-1.5 transition"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="5" width="18" height="14" rx="2" />
                        <circle cx="8.5" cy="10" r="1.5" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 15l-5-5L5 19" />
                    </svg>
                    <span>عرض صورة السند</span>
                </button>
                <button
                    type="button"
                    @click="closeCustodyDetails()"
                    class="jawas-tap h-10 px-5 rounded-xl bg-primary text-on-primary text-xs font-extrabold transition"
                    :class="custodyHasPhoto(detailModalCustody) ? '' : 'flex-1'"
                >
                    إغلاق
                </button>
            </div>
        </div>
    </div>

    {{-- Sticky Bottom Reconciliation & Submit Bar (Receive Tab) --}}
    <footer
        x-show="activeTab === 'receive'"
        class="jawas-safe-footer fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-light-surface-container dark:bg-dark-surface-container border-t border-light-outline dark:border-dark-outline px-4 py-3 shadow-2xl space-y-2.5"
    >
        <div class="flex items-center justify-between gap-2 tabular-nums">
            <button
                type="button"
                @click="toggleEnteredReview()"
                :disabled="enteredCount === 0"
                title="اضغط لمراجعة الأصناف المُدخَلة فقط"
                class="text-right text-xs space-y-0.5 transition disabled:opacity-90"
                :class="enteredCount > 0 ? 'cursor-pointer active:opacity-80' : 'cursor-default'"
            >
                <div class="text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    مجموع الأصناف:
                    <strong class="text-light-on-surface dark:text-dark-on-surface font-extrabold" x-text="formatMoney(itemsTotal) + ' ' + custodyDisplayCurrencySymbol">0</strong>
                </div>
                <div class="text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    الفاتورة الورقية:
                    <strong class="text-light-on-surface dark:text-dark-on-surface font-extrabold" x-text="formatMoney(paperTotalNumber) + ' ' + custodyDisplayCurrencySymbol">0</strong>
                </div>
            </button>

            <button
                type="button"
                @click="toggleEnteredReview()"
                :disabled="enteredCount === 0"
                title="اضغط لمراجعة الأصناف المُدخَلة فقط"
                class="shrink-0 transition disabled:opacity-90"
                :class="enteredCount > 0 ? 'cursor-pointer active:scale-95' : 'cursor-default'"
            >
                <span
                    x-show="isMatched"
                    class="inline-flex items-center px-3 py-1.5 rounded-xl bg-light-success-bg dark:bg-dark-success-bg border border-success text-light-success-text dark:text-dark-success-text text-xs font-extrabold"
                    :class="qtyFilter === 'entered' ? 'ring-2 ring-emerald-500/40' : ''"
                >
                    مطابق للفاتورة الورقية
                </span>
                <span
                    x-cloak
                    x-show="!isMatched"
                    class="inline-flex items-center px-3 py-1.5 rounded-xl bg-light-warning-bg dark:bg-dark-warning-bg border border-warning text-light-warning-text dark:text-dark-warning-text text-xs font-extrabold"
                    :class="qtyFilter === 'entered' ? 'ring-2 ring-amber-500/40' : ''"
                >
                    فارق: <span class="mx-1" dir="ltr" x-text="formatMoney(absDifference)"></span> <span x-text="custodyDisplayCurrencySymbol"></span>
                </span>
            </button>
        </div>

        <button
            type="button"
            @click="submitCustody()"
            :disabled="submitting || ($store.ui.bootstrapLoaded && !$store.ui.hasOpenCycle)"
            class="jawas-tap w-full h-11 rounded-xl bg-primary text-on-primary text-sm font-extrabold shadow-sm hover:opacity-95 transition disabled:opacity-60"
        >
            <span x-show="!submitting">اعتماد وقفل العهدة</span>
            <span x-cloak x-show="submitting">جاري رفع واعتماد العهدة...</span>
        </button>
    </footer>
</div>
@endsection
