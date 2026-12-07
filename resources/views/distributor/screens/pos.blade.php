@extends('distributor.layouts.app')

@section('title', 'فاتورة بيع جديدة — شركة جواس')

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
    <header class="bg-brand-header text-on-brand-header px-4 py-3 shadow-sm space-y-2.5">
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
                <h1 class="text-base font-extrabold truncate">فاتورة بيع جديدة</h1>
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
                class="flex-1 min-w-0 h-10 px-3 rounded-xl bg-white/15 border border-white/20 text-sm font-bold text-white focus:outline-none focus:bg-white/20"
            >
                <template x-for="store in stores" :key="store.id">
                    <option :value="String(store.id)" x-text="storeOptionLabel(store)" class="text-slate-900 bg-white"></option>
                </template>
            </select>

            <button
                type="button"
                @click="$store.ui.openAddStore()"
                class="h-10 px-3.5 rounded-xl bg-warning text-on-warning text-xs font-extrabold shrink-0 hover:brightness-105 transition"
            >
                + جديد
            </button>
        </div>

        {{-- Selected Customer Details (Region • Address • 9-Digit Local Phone) --}}
        <div
            x-cloak
            x-show="selectedStore"
            class="flex items-center justify-between gap-2 text-[11px] text-emerald-100/90 px-0.5"
        >
            <div class="min-w-0 truncate">
                <span x-text="selectedStoreMetaLabel"></span>
                <span x-show="selectedStoreMetaLabel && selectedStorePhoneLocal"> • </span>
                <span x-show="selectedStorePhoneLocal" dir="ltr" class="font-bold tabular-nums" x-text="selectedStorePhoneLocal"></span>
            </div>

            <span
                x-show="selectedStore && Number(selectedStore.current_balance || selectedStore.balance || 0) > 0"
                class="px-2 py-0.5 rounded-md bg-danger/90 text-white text-[10px] font-extrabold tabular-nums shrink-0"
            >
                عليه <span x-text="formatMoney(selectedStore ? (selectedStore.current_balance || selectedStore.balance || 0) : 0)"></span> ر.ي
            </span>
        </div>
    </header>

    {{-- Sticky Search & Smart Quick Tabs Bar --}}
    <div class="sticky top-0 z-30 bg-light-surface/95 dark:bg-dark-surface/95 backdrop-blur-xs border-b border-light-outline-variant dark:border-dark-outline px-4 pt-2.5 pb-2.5 space-y-2 shadow-2xs">
        {{-- Search Input with One-Tap Clear (×) Button --}}
        <div class="relative w-full">
            <input
                type="text"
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
            {{-- 1. In-Van Stock Only Toggle (Default ON) --}}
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

            {{-- 2. Cart Filter: 🛒 السلة (N) --}}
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

            {{-- 3. Top Frequent Products: ★ الأكثر مبيعاً --}}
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

            {{-- 4. All Categories --}}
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

            {{-- 5. Dynamic Category Pills --}}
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

    {{-- Phase 3 Notice + High-Speed Compact Accordion Product List --}}
    <main class="flex-1 px-3.5 pt-2.5 pb-48 space-y-2">
        <div class="rounded-xl bg-light-warning-bg dark:bg-dark-warning-bg border border-warning px-3 py-2 text-[11px] font-extrabold text-light-warning-text dark:text-dark-warning-text">
            قيد التجهيز — سيتم ربط الفواتير والسندات في المرحلة القادمة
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

        {{-- Compact Accordion Rows (7–8 items per mobile viewport when collapsed) --}}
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
                            •
                            <span class="font-bold text-light-on-surface dark:text-dark-on-surface" x-text="formatMoney(product.small_unit_price)"></span>
                            /<span x-text="product.small_unit_name"></span>
                            <span x-show="product.sku" class="opacity-70"> • <span dir="ltr" x-text="product.sku"></span></span>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <div class="flex flex-col items-end gap-1 tabular-nums">
                            {{-- Remaining Van Stock Pill --}}
                            <span
                                class="px-2 py-0.5 rounded-md text-[10px] font-bold"
                                :class="Number(product.available_base_units) > 0
                                    ? 'bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high'
                                    : 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text'"
                                x-text="product.stock_badge"
                            ></span>

                            {{-- Green Selected Quantity Summary Badge (e.g. 1 كرتون + 3 باكت) --}}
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
                    {{-- Two Independent Numeric Steppers: Large Unit (Cartons) + Small Unit --}}
                    <div class="grid grid-cols-2 gap-2.5 tabular-nums">
                        {{-- Large Unit Stepper --}}
                        <div class="rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-2 space-y-1.5">
                            <div class="flex items-center justify-between gap-1 text-[11px]">
                                <span class="font-extrabold text-light-on-surface dark:text-dark-on-surface truncate" x-text="product.large_unit_name">كرتون</span>
                                <span class="font-bold text-primary dark:text-dark-success-text shrink-0">
                                    <span x-text="formatMoney(effectiveCartonPrice(product))"></span> ر.ي
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-1">
                                <button
                                    type="button"
                                    @click="incrementCarton(product)"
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
                                    class="w-full min-w-0 h-9 bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline rounded-lg text-center text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary"
                                >

                                <button
                                    type="button"
                                    @click="decrementCarton(product)"
                                    class="w-9 h-9 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-extrabold text-lg flex items-center justify-center active:scale-95 transition shrink-0"
                                    aria-label="إنقاص الكراتين"
                                >
                                    −
                                </button>
                            </div>
                        </div>

                        {{-- Small Unit Stepper --}}
                        <div class="rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-2 space-y-1.5">
                            <div class="flex items-center justify-between gap-1 text-[11px]">
                                <span class="font-extrabold text-light-on-surface dark:text-dark-on-surface truncate" x-text="product.small_unit_name">باكت</span>
                                <span class="font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant shrink-0">
                                    <span x-text="formatMoney(product.small_unit_price)"></span> ر.ي
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-1">
                                <button
                                    type="button"
                                    @click="incrementSmall(product)"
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
                                    class="w-full min-w-0 h-9 bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline rounded-lg text-center text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary"
                                >

                                <button
                                    type="button"
                                    @click="decrementSmall(product)"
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

                    {{-- Clearance Discount Checkbox (Shown ONLY when active clearance discount exists; strictly applies to cartons) --}}
                    <template x-if="product.has_clearance">
                        <button
                            type="button"
                            @click="toggleClearance(product)"
                            :class="product.use_clearance && cartonsQty(product) > 0
                                ? 'bg-warning/25 border-warning ring-1 ring-warning text-light-warning-text dark:text-dark-warning-text'
                                : 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning/70 text-light-warning-text dark:text-dark-warning-text'"
                            class="w-full px-3 py-2 rounded-xl border text-xs font-extrabold flex items-center justify-between gap-2 transition"
                        >
                            <span class="flex items-center gap-1.5 text-right min-w-0">
                                <span>⚡</span>
                                <span class="truncate" x-text="product.clearance_label || ('تطبيق سعر التصفية (' + formatMoney(product.clearance_price) + ' ر.ي)')"></span>
                            </span>
                            <span class="flex items-center gap-1.5 shrink-0">
                                <span x-show="cartonsQty(product) === 0" class="text-[10px] font-bold opacity-80">(للكراتين فقط)</span>
                                <span
                                    class="w-4 h-4 rounded border border-current flex items-center justify-center text-[10px]"
                                    x-text="(product.use_clearance && cartonsQty(product) > 0) ? '✓' : ''"
                                ></span>
                            </span>
                        </button>
                    </template>

                    {{-- Combined Line Subtotal + Quick Clear --}}
                    <div class="flex items-center justify-between pt-0.5 text-xs tabular-nums">
                        <div class="text-light-on-surface-variant dark:text-dark-on-surface-variant font-bold">
                            <span>السعة: 1 <span x-text="product.large_unit_name"></span> = <span x-text="product.units_per_carton"></span> <span x-text="product.small_unit_name"></span></span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                x-show="isProductSelected(product)"
                                @click="clearProductSelection(product)"
                                class="text-[11px] font-bold text-light-danger-text dark:text-dark-danger-text hover:underline"
                            >
                                مسح
                            </button>
                            <div class="font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                المجموع:
                                <span class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="formatMoney(lineTotal(product))">0</span>
                                ر.ي
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </main>

    {{-- Compact Sticky Bottom Checkout Panel --}}
    <footer class="fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-light-surface-container dark:bg-dark-surface-container border-t border-light-outline dark:border-dark-outline px-3.5 py-2.5 shadow-2xl space-y-2 tabular-nums">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-baseline gap-1.5">
                <span class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">الإجمالي:</span>
                <span class="text-lg font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="formatMoney(cartTotal)">0</span>
                <span class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">ر.ي</span>
                <span
                    x-show="selectedItemsCount > 0"
                    class="text-[11px] font-bold text-light-success-text dark:text-dark-success-text mr-1"
                >
                    (<span x-text="selectedItemsCount">0</span> أصناف)
                </span>
            </div>

            <div class="inline-flex rounded-xl p-0.5 bg-light-surface-container-high dark:bg-dark-surface-container-high border border-light-outline-variant dark:border-dark-outline">
                <button
                    type="button"
                    @click="setPaymentMode('cash')"
                    :class="paymentMode === 'cash'
                        ? 'bg-success text-on-success shadow-2xs'
                        : 'text-light-on-surface-variant dark:text-dark-on-surface-variant'"
                    class="px-3 py-1 rounded-lg text-xs font-extrabold transition"
                >
                    كاش
                </button>
                <button
                    type="button"
                    @click="setPaymentMode('credit')"
                    :class="paymentMode === 'credit'
                        ? 'bg-danger text-white shadow-2xs'
                        : 'text-light-on-surface-variant dark:text-dark-on-surface-variant'"
                    class="px-3 py-1 rounded-lg text-xs font-extrabold transition"
                >
                    آجل
                </button>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <div class="flex items-center gap-1.5 flex-1 bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline rounded-xl px-2.5 h-9">
                <label class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant shrink-0">
                    المدفوع الآن:
                </label>
                <input
                    type="number"
                    inputmode="numeric"
                    min="0"
                    x-model="paidAmount"
                    @input="onPaidInput()"
                    class="w-full bg-transparent text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none"
                >
            </div>

            <div class="px-2.5 h-9 rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger/30 text-light-danger-text dark:text-dark-danger-text text-[11px] font-extrabold flex items-center shrink-0">
                المتبقي آجل: <span class="mr-1" x-text="formatMoney(remainingCredit)">0</span> ر.ي
            </div>
        </div>

        <button
            type="button"
            @click="submitInvoice()"
            class="w-full h-10 rounded-xl bg-primary text-on-primary text-sm font-extrabold shadow-sm hover:opacity-95 active:scale-[0.99] transition flex items-center justify-center gap-2"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
            </svg>
            <span>حفظ وطباعة الفاتورة</span>
        </button>
    </footer>
</div>
@endsection
