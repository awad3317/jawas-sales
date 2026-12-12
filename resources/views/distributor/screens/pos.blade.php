@extends('distributor.layouts.app')

@section('title', 'فاتورة مبيعات جديدة — شركة جواس')

@section('content')
<div
    x-data="posScreen(@js([
        'stores' => $stores,
        'activeStoreId' => $activeStoreId,
        'categories' => $categories,
        'products' => $products,
    ]))"
    class="flex-1 flex flex-col min-h-screen"
>
    {{-- Top Bar: Customer Selection --}}
    <header class="jawas-safe-header bg-brand-header text-on-brand-header px-4 py-3 shadow-sm space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <a
                    href="{{ route('distributor.home') }}"
                    class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center shrink-0 transition"
                    aria-label="رجوع"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7" />
                    </svg>
                </a>
                <h1 class="text-base font-extrabold truncate">فاتورة مبيعات جديدة</h1>
            </div>

            <button
                type="button"
                x-cloak
                x-show="$store.ui.outboxTotalCount > 0"
                @click="$store.ui.handleOutboxBadgeTap()"
                class="px-2.5 py-1 rounded-xl text-[11px] font-extrabold shrink-0 tabular-nums"
                :class="$store.ui.outboxFailedCount > 0 ? 'bg-danger text-white' : 'bg-warning text-on-warning'"
            >
                بانتظار المزامنة: <span x-text="$store.ui.outboxTotalCount">0</span>
            </button>
        </div>

        {{-- Live Store Dropdown + "+ جديد" Button --}}
        <div class="flex items-center gap-2">
            <select
                x-model="selectedStoreId"
                :disabled="submitting"
                class="flex-1 min-w-0 h-10 px-3 rounded-xl bg-white/15 border border-white/20 text-sm font-bold text-white focus:outline-none focus:bg-white/20 disabled:opacity-60"
            >
                <template x-for="store in stores" :key="store.id">
                    <option :value="String(store.id)" x-text="storeOptionLabel(store)" class="text-slate-900 bg-white"></option>
                </template>
            </select>

            <button
                type="button"
                @click="$store.ui.openAddStore()"
                :disabled="submitting"
                class="h-10 px-3.5 rounded-xl bg-warning text-on-warning text-xs font-extrabold shrink-0 hover:brightness-105 transition disabled:opacity-60"
            >
                + جديد
            </button>
        </div>

        {{-- Selected Customer Details (Region • Address • 9-Digit Local Phone) --}}
        <div
            x-cloak
            x-show="selectedStore"
            class="flex items-center justify-between gap-2 text-[11px] text-emerald-100/95 px-0.5"
        >
            <div class="min-w-0 flex items-center gap-1 truncate">
                <svg class="w-3.5 h-3.5 shrink-0 text-emerald-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z" />
                    <circle cx="12" cy="11" r="2.2" />
                </svg>
                <span class="truncate">
                    <span x-text="selectedStoreMetaLabel"></span>
                    <span x-show="selectedStoreMetaLabel && selectedStorePhoneLocal"> • </span>
                    <span x-show="selectedStorePhoneLocal" dir="ltr" class="font-bold tabular-nums" x-text="selectedStorePhoneLocal"></span>
                </span>
            </div>

            <div class="flex items-center gap-1.5 shrink-0 tabular-nums">
                <span
                    x-show="selectedStore"
                    class="px-2 py-0.5 rounded-md text-[10px] font-extrabold"
                    :class="$store.ui.balance.badgeClass(selectedStore ? (selectedStore.current_balance != null ? selectedStore.current_balance : (selectedStore.balance || 0)) : 0)"
                    x-text="$store.ui.balance.textForCurrency(selectedStore ? (selectedStore.current_balance != null ? selectedStore.current_balance : (selectedStore.balance || 0)) : 0, 'SAR')"
                ></span>
                <span
                    x-cloak
                    x-show="selectedStore && Math.abs(Number(selectedStore.balance_yer) || 0) > 0.009"
                    class="px-2 py-0.5 rounded-md text-[10px] font-extrabold"
                    :class="$store.ui.balance.badgeClass(selectedStore ? selectedStore.balance_yer : 0)"
                    x-text="$store.ui.balance.textForCurrency(selectedStore ? selectedStore.balance_yer : 0, 'YER')"
                ></span>
            </div>
        </div>

        {{-- Invoice Currency Switcher: Saudi Riyal (SAR) | Yemeni Riyal (YER) --}}
        <div class="flex items-center justify-between gap-2 pt-0.5">
            <span class="text-[11px] font-bold text-emerald-100/95">عملة الفاتورة:</span>
            <div class="inline-flex rounded-xl p-0.5 bg-black/20 border border-white/15 shrink-0">
                <button
                    type="button"
                    @click="setInvoiceCurrency('SAR')"
                    :disabled="submitting"
                    :class="invoiceCurrencyCode === 'SAR'
                        ? 'bg-white text-emerald-900 shadow-2xs'
                        : 'text-emerald-100 hover:text-white'"
                    class="px-3 py-1 rounded-lg text-[11px] font-extrabold transition"
                >
                    سعودي (ر.س)
                </button>
                <button
                    type="button"
                    @click="setInvoiceCurrency('YER')"
                    :disabled="submitting"
                    :class="invoiceCurrencyCode === 'YER'
                        ? 'bg-white text-emerald-900 shadow-2xs'
                        : 'text-emerald-100 hover:text-white'"
                    class="px-3 py-1 rounded-lg text-[11px] font-extrabold transition"
                >
                    يمني (ر.ي)
                </button>
            </div>
        </div>
    </header>

    {{-- Sticky Search & Smart Quick Tabs Bar --}}
    <div class="sticky top-0 z-30 bg-light-surface/95 dark:bg-dark-surface/95 backdrop-blur-xs border-b border-light-outline-variant dark:border-dark-outline px-4 pt-2.5 pb-2.5 space-y-2 shadow-2xs">
        {{-- Search Input with One-Tap Clear (×) Button --}}
        <div class="relative w-full">
            <input
                type="search"
                inputmode="search"
                enterkeyhint="search"
                x-model="searchQuery"
                placeholder="ابحث باسم الصنف أو الرمز (SKU)..."
                class="w-full h-10 pr-9 pl-9 rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/75 dark:placeholder:text-dark-on-surface-variant/75 focus:outline-none focus:border-primary"
            >
            <svg class="w-4 h-4 absolute right-3 top-1/2 -translate-y-1/2 text-light-on-surface-variant dark:text-dark-on-surface-variant pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="7" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5" />
            </svg>
            <button
                type="button"
                x-cloak
                x-show="searchQuery !== ''"
                @click="clearSearch()"
                class="absolute left-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant text-sm font-extrabold flex items-center justify-center hover:opacity-80 transition"
                aria-label="مسح البحث"
            >
                ×
            </button>
        </div>

        {{-- Smart Quick Tabs: In-Van Toggle, Cart (N), Top Sellers, All + Dynamic Categories --}}
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            <button
                type="button"
                @click="inVanOnly = !inVanOnly"
                :class="inVanOnly
                    ? 'bg-brand-header text-on-brand-header border-brand-header'
                    : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                class="px-3 py-1.5 rounded-full border text-xs font-extrabold whitespace-nowrap transition shrink-0 flex items-center gap-1"
            >
                <span x-text="inVanOnly ? '✓ في السيارة' : 'في السيارة'">✓ في السيارة</span>
            </button>

            <button
                type="button"
                @click="selectQuickTab(quickTab === 'cart' ? 'all' : 'cart')"
                :class="quickTab === 'cart'
                    ? 'bg-success text-on-success border-success'
                    : (selectedItemsCount > 0
                        ? 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text border-success/60'
                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline')"
                class="px-3 py-1.5 rounded-full border text-xs font-extrabold whitespace-nowrap transition shrink-0 tabular-nums"
            >
                🛒 السلة (<span x-text="selectedItemsCount">0</span>)
            </button>

            <button
                type="button"
                @click="selectQuickTab(quickTab === 'top' ? 'all' : 'top')"
                :class="quickTab === 'top'
                    ? 'bg-warning text-on-warning border-warning'
                    : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                class="px-3 py-1.5 rounded-full border text-xs font-extrabold whitespace-nowrap transition shrink-0"
            >
                ★ الأكثر مبيعاً
            </button>

            <button
                type="button"
                @click="selectCategory('all')"
                :class="(quickTab === 'all' && activeCategoryId === 'all')
                    ? 'bg-primary text-on-primary border-primary'
                    : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                class="px-3 py-1.5 rounded-full border text-xs font-bold whitespace-nowrap transition shrink-0"
            >
                الكل
            </button>

            <template x-for="cat in categoryPills" :key="cat.id">
                <button
                    type="button"
                    @click="selectCategory(cat.id)"
                    :class="(quickTab === 'all' && String(activeCategoryId) === String(cat.id))
                        ? 'bg-primary text-on-primary border-primary'
                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                    class="px-3 py-1.5 rounded-full border text-xs font-bold whitespace-nowrap transition shrink-0"
                    x-text="cat.name"
                ></button>
            </template>
        </div>
    </div>

    {{-- High-Speed Compact Accordion Product List --}}
    <main class="flex-1 px-3.5 pt-2.5 pb-60 space-y-2">
        {{-- Closed / Missing Settlement Cycle Guard Banner --}}
        <div
            x-cloak
            x-show="$store.ui.bootstrapLoaded && !$store.ui.hasOpenCycle"
            class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-2.5 text-xs font-extrabold text-light-danger-text dark:text-dark-danger-text"
        >
            تنبيه: لا توجد دورة تصفية مفتوحة حالياً — تم إيقاف إصدار فواتير المبيعات حتى فتح دورة جديدة مع الإدارة.
        </div>

        {{-- Empty State --}}
        <div
            x-cloak
            x-show="filteredProducts.length === 0"
            class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-5 text-center space-y-2.5"
        >
            <p class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                <span x-show="quickTab === 'cart'">السلة فارغة حالياً — اضغط على أي صنف لإضافة كراتين أو وحدات صغرى.</span>
                <span x-show="quickTab !== 'cart'">لا توجد أصناف مطابقة للفلتر الحالي.</span>
            </p>
            <button
                type="button"
                x-show="inVanOnly && quickTab !== 'cart'"
                @click="inVanOnly = false"
                class="px-3.5 py-1.5 rounded-xl bg-primary text-on-primary text-xs font-extrabold"
            >
                عرض جميع الأصناف (شاملاً غير المتوفر في السيارة)
            </button>
        </div>

        {{-- Compact Accordion Rows --}}
        <template x-for="product in filteredProducts" :key="product.id">
            <div
                class="rounded-xl bg-light-surface-container dark:bg-dark-surface-container border transition overflow-hidden"
                :class="exceedsVanStock(product)
                    ? 'border-danger ring-1 ring-danger/40'
                    : (isProductSelected(product)
                        ? 'border-success/80 shadow-2xs'
                        : 'border-light-outline-variant dark:border-dark-outline')"
            >
                {{-- Collapsed Compact Header Row --}}
                <button
                    type="button"
                    @click="toggleAccordion(product.id)"
                    class="w-full px-3 py-2.5 text-right flex items-center justify-between gap-2 hover:bg-light-surface-container-high/40 dark:hover:bg-dark-surface-container-high/30 transition"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5">
                            <h2 class="text-xs sm:text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface truncate" x-text="product.name"></h2>
                            <span
                                x-show="product.has_clearance"
                                class="px-1.5 py-0.5 rounded bg-warning/20 text-light-warning-text dark:text-dark-warning-text text-[10px] font-extrabold shrink-0"
                            >
                                ⚡ تصفية
                            </span>
                        </div>
                        <div class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5 tabular-nums truncate">
                            <span class="font-bold text-light-on-surface dark:text-dark-on-surface" x-text="formatMoney(effectiveCartonPrice(product))"></span>
                            /<span x-text="product.large_unit_name"></span>
                            <template x-if="!isCartonOnlyProduct(product)">
                                <span>
                                    •
                                    <span class="font-bold text-light-on-surface dark:text-dark-on-surface" x-text="formatMoney(product.small_unit_price)"></span>
                                    /<span x-text="product.small_unit_name"></span>
                                </span>
                            </template>
                            <span x-show="isCartonOnlyProduct(product)" class="text-primary dark:text-dark-success-text font-bold"> • <span x-text="product.large_unit_name"></span> فقط</span>
                            <span x-show="product.sku" class="opacity-70"> • <span dir="ltr" x-text="product.sku"></span></span>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <div class="flex flex-col items-end gap-1 tabular-nums">
                            <span
                                class="px-2 py-0.5 rounded-md text-[10px] font-bold"
                                :class="Number(product.available_base_units) > 0
                                    ? 'bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high'
                                    : 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text'"
                                x-text="product.stock_badge"
                            ></span>

                            <span
                                x-show="isProductSelected(product)"
                                class="px-2 py-0.5 rounded-md bg-light-success-bg dark:bg-dark-success-bg border border-success/50 text-light-success-text dark:text-dark-success-text text-[10px] font-extrabold"
                                x-text="selectionSummaryBadge(product)"
                            ></span>
                        </div>

                        <svg
                            class="w-4 h-4 text-light-on-surface-variant dark:text-dark-on-surface-variant transition-transform duration-150 shrink-0"
                            :class="expandedProductId === product.id ? 'rotate-180' : ''"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.2"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>

                {{-- Expanded Accordion Body: Dual Steppers + Carton Clearance Toggle + Line Summary --}}
                <div
                    x-cloak
                    x-show="expandedProductId === product.id"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    class="px-3 pb-3 pt-2 border-t border-light-outline-variant/70 dark:border-dark-outline/70 bg-light-surface/60 dark:bg-dark-surface/40 space-y-2.5"
                >
                    <div class="grid gap-2.5 tabular-nums" :class="isCartonOnlyProduct(product) ? 'grid-cols-1' : 'grid-cols-2'">
                        {{-- Large Unit Stepper --}}
                        <div class="rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-2 space-y-1.5">
                            <div class="flex items-center justify-between gap-1 text-[11px]">
                                <span class="font-extrabold text-light-on-surface dark:text-dark-on-surface truncate" x-text="product.large_unit_name">كرتون</span>
                                <span class="font-bold text-primary dark:text-dark-success-text shrink-0">
                                    <span x-text="formatMoney(effectiveCartonPrice(product))"></span> <span x-text="invoiceCurrencySymbol">ر.س</span>
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-1">
                                <button
                                    type="button"
                                    @click="incrementCarton(product)"
                                    :disabled="submitting"
                                    :class="canIncrementCarton(product)
                                        ? 'bg-primary text-on-primary active:scale-95'
                                        : 'bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant/50 dark:text-dark-on-surface-variant/50'"
                                    class="w-9 h-9 rounded-lg font-extrabold text-lg flex items-center justify-center transition shrink-0"
                                    aria-label="زيادة الكراتين"
                                >
                                    +
                                </button>

                                <input
                                    type="number"
                                    inputmode="numeric"
                                    min="0"
                                    step="1"
                                    x-model="product.cartons_qty"
                                    @input="onCartonInput(product)"
                                    :disabled="submitting"
                                    class="w-full min-w-0 h-9 bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline rounded-lg text-center text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary"
                                >

                                <button
                                    type="button"
                                    @click="decrementCarton(product)"
                                    :disabled="submitting"
                                    class="w-9 h-9 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-extrabold text-lg flex items-center justify-center active:scale-95 transition shrink-0"
                                    aria-label="إنقاص الكراتين"
                                >
                                    −
                                </button>
                            </div>
                        </div>

                        {{-- Small Unit Stepper (hidden when carton-only) --}}
                        <div
                            x-show="!isCartonOnlyProduct(product)"
                            class="rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-2 space-y-1.5"
                        >
                            <div class="flex items-center justify-between gap-1 text-[11px]">
                                <span class="font-extrabold text-light-on-surface dark:text-dark-on-surface truncate" x-text="product.small_unit_name">باكت</span>
                                <span class="font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant shrink-0">
                                    <span x-text="formatMoney(effectiveSmallUnitPrice(product))"></span> <span x-text="invoiceCurrencySymbol">ر.س</span>
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-1">
                                <button
                                    type="button"
                                    @click="incrementSmall(product)"
                                    :disabled="submitting"
                                    :class="canIncrementSmall(product)
                                        ? 'bg-primary text-on-primary active:scale-95'
                                        : 'bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant/50 dark:text-dark-on-surface-variant/50'"
                                    class="w-9 h-9 rounded-lg font-extrabold text-lg flex items-center justify-center transition shrink-0"
                                    aria-label="زيادة الوحدة الصغرى"
                                >
                                    +
                                </button>

                                <input
                                    type="number"
                                    inputmode="numeric"
                                    min="0"
                                    step="1"
                                    x-model="product.small_units_qty"
                                    @input="onSmallInput(product)"
                                    :disabled="submitting"
                                    class="w-full min-w-0 h-9 bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline rounded-lg text-center text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary"
                                >

                                <button
                                    type="button"
                                    @click="decrementSmall(product)"
                                    :disabled="submitting"
                                    class="w-9 h-9 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-extrabold text-lg flex items-center justify-center active:scale-95 transition shrink-0"
                                    aria-label="إنقاص الوحدة الصغرى"
                                >
                                    −
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Visual Stock Validation Warning --}}
                    <div
                        x-show="exceedsVanStock(product)"
                        class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-2.5 py-1.5 text-[11px] font-extrabold text-light-danger-text dark:text-dark-danger-text"
                    >
                        ⚠ الكمية المدخلة تتجاوز مخزون السيارة المتاح (<span x-text="product.stock_badge"></span>)
                    </div>

                    {{-- Clearance Discount Checkbox (Major Units Only) --}}
                    <template x-if="product.has_clearance">
                        <div class="space-y-1.5">
                            <button
                                type="button"
                                @click="toggleClearance(product)"
                                :disabled="submitting"
                                :class="product.use_clearance && cartonsQty(product) > 0
                                    ? 'bg-warning/25 border-warning ring-1 ring-warning text-light-warning-text dark:text-dark-warning-text'
                                    : 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning/70 text-light-warning-text dark:text-dark-warning-text'"
                                class="w-full px-3 py-2 rounded-xl border text-xs font-extrabold flex items-center justify-between gap-2 transition"
                            >
                                <span class="flex items-center gap-1.5 text-right min-w-0">
                                    <span>⚡</span>
                                    <span class="truncate" x-text="'تطبيق سعر التصفية (' + formatMoney(effectiveClearanceDisplayPrice(product)) + ' ' + invoiceCurrencySymbol + ' / ' + product.large_unit_name + (product.clearance_remaining_cartons != null ? (' • متبقي ' + product.clearance_remaining_cartons) : '') + ')'"></span>
                                </span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <span x-show="cartonsQty(product) === 0" class="text-[10px] font-bold opacity-80" x-text="'(لـ ' + product.large_unit_name + ' فقط)'"></span>
                                    <span
                                        class="w-4 h-4 rounded border border-current flex items-center justify-center text-[10px]"
                                        x-text="(product.use_clearance && cartonsQty(product) > 0) ? '✓' : ''"
                                    ></span>
                                </span>
                            </button>
                            <div
                                x-show="exceedsClearanceCap(product)"
                                class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-2.5 py-1.5 text-[11px] font-extrabold text-light-danger-text dark:text-dark-danger-text"
                                x-text="'⚠ الحد المتاح بسعر التصفية هو ' + product.clearance_remaining_cartons + ' ' + product.large_unit_name + ' فقط.'"
                            ></div>
                        </div>
                    </template>

                    <div class="flex items-center justify-between pt-0.5 text-xs tabular-nums">
                        <div class="text-light-on-surface-variant dark:text-dark-on-surface-variant font-bold">
                            <span x-show="!isCartonOnlyProduct(product)">السعة: 1 <span x-text="product.large_unit_name"></span> = <span x-text="product.units_per_carton"></span> <span x-text="product.small_unit_name"></span></span>
                            <span x-show="isCartonOnlyProduct(product)">البيع بالوحدة الكبرى فقط (<span x-text="product.large_unit_name"></span>)</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                x-show="isProductSelected(product)"
                                @click="clearProductSelection(product)"
                                :disabled="submitting"
                                class="text-[11px] font-bold text-light-danger-text dark:text-dark-danger-text hover:underline"
                            >
                                مسح
                            </button>
                            <div class="font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                المجموع:
                                <span class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="formatMoney(lineTotal(product))">0</span>
                                <span x-text="invoiceCurrencySymbol">ر.س</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </main>

    {{-- Live Multi-Currency Sticky Bottom Checkout Panel --}}
    <footer class="jawas-safe-footer fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-light-surface-container dark:bg-dark-surface-container border-t border-light-outline dark:border-dark-outline px-3.5 py-2.5 shadow-2xl space-y-2 tabular-nums">
        {{-- Row 1: Net Cart Total + 3-Way Payment Mode (كاش / جزئي / آجل) --}}
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">الإجمالي:</span>
                    <span class="text-lg font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="formatMoney(cartTotal)">0</span>
                    <span class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="invoiceCurrencySymbol">ر.س</span>
                    <span
                        x-show="selectedItemsCount > 0"
                        class="text-[11px] font-bold text-light-success-text dark:text-dark-success-text"
                    >
                        (<span x-text="selectedItemsCount">0</span>)
                    </span>
                    <button
                        type="button"
                        x-cloak
                        x-show="selectedItemsCount > 0"
                        @click="confirmResetCart()"
                        :disabled="submitting"
                        class="mr-1 px-2 py-0.5 rounded-md bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text text-[10px] font-extrabold hover:opacity-90 transition disabled:opacity-50"
                    >
                        إفراغ السلة
                    </button>
                </div>
                <div
                    x-cloak
                    x-show="cartDiscountTotal > 0"
                    class="text-[10px] font-extrabold text-light-warning-text dark:text-dark-warning-text"
                >
                    وفرت بالتصفية: <span x-text="formatMoney(cartDiscountTotal)">0</span> <span x-text="invoiceCurrencySymbol">ر.س</span>
                </div>
            </div>

            <div class="inline-flex rounded-xl p-0.5 bg-light-surface-container-high dark:bg-dark-surface-container-high border border-light-outline-variant dark:border-dark-outline shrink-0">
                <button
                    type="button"
                    @click="setPaymentMode('cash')"
                    :disabled="submitting"
                    :class="paymentMode === 'cash'
                        ? 'bg-success text-on-success shadow-2xs'
                        : 'text-light-on-surface-variant dark:text-dark-on-surface-variant'"
                    class="px-2.5 py-1 rounded-lg text-xs font-extrabold transition"
                >
                    كاش
                </button>
                <button
                    type="button"
                    @click="setPaymentMode('partial')"
                    :disabled="submitting"
                    :class="paymentMode === 'partial'
                        ? 'bg-warning text-on-warning shadow-2xs'
                        : 'text-light-on-surface-variant dark:text-dark-on-surface-variant'"
                    class="px-2.5 py-1 rounded-lg text-xs font-extrabold transition"
                >
                    جزئي
                </button>
                <button
                    type="button"
                    @click="setPaymentMode('credit')"
                    :disabled="submitting"
                    :class="paymentMode === 'credit'
                        ? 'bg-danger text-white shadow-2xs'
                        : 'text-light-on-surface-variant dark:text-dark-on-surface-variant'"
                    class="px-2.5 py-1 rounded-lg text-xs font-extrabold transition"
                >
                    آجل
                </button>
            </div>
        </div>

        {{-- Row 2: Currency Selector + Paid Amount Input + Remaining Credit --}}
        <div class="flex items-center gap-1.5">
            <select
                x-model="currencyCode"
                @change="setCurrency($event.target.value)"
                :disabled="submitting || paymentMode === 'credit'"
                aria-label="عملة الدفع"
                class="h-9 px-2 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high border border-light-outline dark:border-dark-outline text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary shrink-0 disabled:opacity-50"
            >
                <template x-for="curr in $store.ui.activeCurrencies" :key="curr.code">
                    <option :value="curr.code" x-text="curr.code"></option>
                </template>
            </select>

            <div
                class="flex items-center gap-1.5 flex-1 min-w-0 bg-light-surface dark:bg-dark-surface border rounded-xl px-2.5 h-9"
                :class="exceedsGrandTotal ? 'border-danger' : 'border-light-outline dark:border-dark-outline'"
            >
                <label class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant shrink-0">
                    المدفوع:
                </label>
                <input
                    type="number"
                    inputmode="decimal"
                    min="0"
                    step="any"
                    x-model="paidAmount"
                    @input="onPaidInput()"
                    :disabled="submitting"
                    class="w-full min-w-0 bg-transparent text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none"
                >
            </div>

            <div class="px-2.5 h-9 rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger/30 text-light-danger-text dark:text-dark-danger-text text-[11px] font-extrabold flex items-center shrink-0">
                آجل: <span class="mr-1" x-text="formatMoney(remainingCredit)">0</span> <span class="mr-0.5" x-text="invoiceCurrencySymbol">ر.س</span>
            </div>
        </div>

        <div
            x-cloak
            x-show="invoiceCurrencyCode === 'YER' && remainingCredit > 0"
            class="rounded-xl bg-light-warning-bg dark:bg-dark-warning-bg border border-warning/50 px-2.5 py-1 text-[11px] font-extrabold text-light-warning-text dark:text-dark-warning-text flex items-center justify-between"
        >
            <span>إجمالي الآجل على البقالة:</span>
            <span><span x-text="formatMoney(remainingCredit)">0</span> ر.ي (ثابت باليمني)</span>
        </div>

        {{-- Row 3: Live Multi-Currency Rate & YER Half-Down Rounding Strip / Overpayment Guard --}}
        <div
            x-cloak
            x-show="exceedsGrandTotal || (paymentMode !== 'credit' && selectedPayDiffersFromInvoice && cartTotal > 0)"
            class="rounded-xl px-2.5 py-1.5 text-[11px] font-extrabold flex items-center justify-between gap-2"
            :class="exceedsGrandTotal
                ? 'bg-light-danger-bg dark:bg-dark-danger-bg border border-danger text-light-danger-text dark:text-dark-danger-text'
                : 'bg-light-success-bg dark:bg-dark-success-bg border border-success/50 text-light-success-text dark:text-dark-success-text'"
        >
            <template x-if="exceedsGrandTotal">
                <span>⚠ المبلغ المدفوع (<span x-text="formatMoney(paidBaseAmount)"></span> <span x-text="invoiceCurrencySymbol">ر.س</span>) يتجاوز إجمالي الفاتورة.</span>
            </template>
            <template x-if="!exceedsGrandTotal && paymentMode !== 'credit' && selectedPayDiffersFromInvoice && cartTotal > 0">
                <div class="w-full space-y-0.5">
                    <div class="flex items-center justify-between gap-2">
                        <span x-text="effectiveRateRelationLabel"></span>
                        <span>
                            <template x-if="invoiceCurrencyCode === 'SAR' && currencyCode === 'YER' && paymentMode === 'cash'">
                                <span>
                                    الدقيق: <span x-text="formatMoney(yerSettlementInfo.exact_yer)">0</span> ر.ي
                                    ← المطلوب (تقريب 100): <strong x-text="formatMoney(yerSettlementInfo.payable_yer)">0</strong> ر.ي
                                </span>
                            </template>
                            <template x-if="!(invoiceCurrencyCode === 'SAR' && currencyCode === 'YER' && paymentMode === 'cash')">
                                <span>المعادل: <strong x-text="formatMoney(paidBaseAmount)">0</strong> <span x-text="invoiceCurrencySymbol">ر.س</span></span>
                            </template>
                        </span>
                    </div>
                    <div
                        x-show="invoiceCurrencyCode === 'SAR' && currencyCode === 'YER' && paymentMode === 'cash' && Math.abs(yerSettlementInfo.rounding_diff_yer) >= 0.01"
                        class="text-[10px] opacity-90 flex items-center justify-between"
                    >
                        <span>تسوية التقريب للوصول لـ 100 ر.ي:</span>
                        <span dir="ltr" x-text="(yerSettlementInfo.rounding_diff_yer > 0 ? '+' : '') + formatMoney(yerSettlementInfo.rounding_diff_yer) + ' ر.ي'"></span>
                    </div>
                </div>
            </template>
        </div>

        {{-- Row 4: Submit & Print Thermal Receipt Button --}}
        <button
            type="button"
            @click="submitInvoice()"
            :disabled="submitting || selectedItemsCount === 0 || hasAnyStockOverflow || exceedsGrandTotal || ($store.ui.bootstrapLoaded && !$store.ui.hasOpenCycle)"
            class="jawas-tap w-full h-10 rounded-xl bg-primary text-on-primary text-sm font-extrabold shadow-sm hover:opacity-95 transition flex items-center justify-center gap-2 disabled:opacity-55"
        >
            <svg x-show="!submitting" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
            </svg>
            <span x-show="!submitting">حفظ وطباعة فاتورة المبيعات</span>
            <span x-cloak x-show="submitting">جاري حفظ وإصدار فاتورة المبيعات...</span>
        </button>
    </footer>
</div>
@endsection
