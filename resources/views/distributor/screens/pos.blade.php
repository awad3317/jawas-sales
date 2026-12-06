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
    {{-- Top Bar --}}
    <header class="sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 py-3 shadow-md space-y-2.5">
        <div class="flex items-center gap-3">
            <a
                href="{{ route('distributor.home') }}"
                class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center shrink-0 transition"
                aria-label="رجوع"
            >
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7" />
                </svg>
            </a>
            <h1 class="text-base font-extrabold">فاتورة بيع جديدة</h1>
        </div>

        {{-- Store Dropdown + "+ جديد" Button --}}
        <div class="flex items-center gap-2">
            <select
                x-model="selectedStoreId"
                class="flex-1 h-10 px-3 rounded-xl bg-white/15 border border-white/20 text-sm font-bold text-white focus:outline-none focus:bg-white/20"
            >
                <template x-for="store in stores" :key="store.id">
                    <option :value="store.id" x-text="store.name" class="text-slate-900 bg-white"></option>
                </template>
            </select>

            <button
                type="button"
                @click="$store.ui.addStoreOpen = true"
                class="h-10 px-3.5 rounded-xl bg-warning text-on-warning text-xs font-extrabold shrink-0 hover:brightness-105 transition"
            >
                + جديد
            </button>
        </div>
    </header>

    {{-- Search + Category Chips --}}
    <div class="px-4 pt-3 pb-2 space-y-2.5 bg-light-surface dark:bg-dark-surface">
        <div class="relative">
            <input
                type="search"
                x-model="searchQuery"
                placeholder="ابحث عن صنف (بسكويت، عصير، شوكولاتة)..."
                class="w-full h-10 pr-9 pl-3.5 rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/75 dark:placeholder:text-dark-on-surface-variant/75 focus:outline-none focus:border-primary"
            >
            <svg class="w-4 h-4 absolute right-3 top-3 text-light-on-surface-variant dark:text-dark-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="7" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 20l-3.5-3.5" />
            </svg>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            @foreach ($categories as $category)
                <button
                    type="button"
                    @click="activeCategory = @js($category)"
                    :class="activeCategory === @js($category)
                        ? 'bg-primary text-on-primary border-primary'
                        : 'bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border-light-outline-variant dark:border-dark-outline'"
                    class="px-3.5 py-1.5 rounded-full border text-xs font-bold whitespace-nowrap transition shrink-0"
                >
                    {{ $category }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Product Cards (Scrollable above compact sticky bottom checkout panel) --}}
    <main class="flex-1 px-4 pt-1 pb-48 space-y-3">
        <template x-for="product in filteredProducts" :key="product.id">
            <div class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 shadow-2xs space-y-3">
                {{-- Title + Remaining Stock Badge --}}
                <div class="flex items-start justify-between gap-2">
                    <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="product.name"></h2>
                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high shrink-0"
                        x-text="product.stock_badge"
                    ></span>
                </div>

                {{-- Unit Toggle: Carton vs Packet --}}
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="setUnit(product, 'carton')"
                        :class="product.unit === 'carton'
                            ? 'bg-primary/12 dark:bg-primary/25 border-primary text-primary dark:text-dark-success-text font-extrabold'
                            : 'bg-light-surface dark:bg-dark-surface border-light-outline-variant dark:border-dark-outline text-light-on-surface-variant dark:text-dark-on-surface-variant font-semibold'"
                        class="h-9 px-2.5 rounded-xl border text-xs transition flex items-center justify-center"
                    >
                        <span>كرتون — <span x-text="formatMoney(product.carton_price)"></span> ر.ي</span>
                    </button>

                    <button
                        type="button"
                        @click="setUnit(product, 'packet')"
                        :class="product.unit === 'packet'
                            ? 'bg-primary/12 dark:bg-primary/25 border-primary text-primary dark:text-dark-success-text font-extrabold'
                            : 'bg-light-surface dark:bg-dark-surface border-light-outline-variant dark:border-dark-outline text-light-on-surface-variant dark:text-dark-on-surface-variant font-semibold'"
                        class="h-9 px-2.5 rounded-xl border text-xs transition flex items-center justify-center"
                    >
                        <span>باكت — <span x-text="formatMoney(product.packet_price)"></span> ر.ي</span>
                    </button>
                </div>

                {{-- Clearance Toggle (when available) --}}
                <template x-if="product.has_clearance">
                    <button
                        type="button"
                        @click="toggleClearance(product)"
                        :class="product.use_clearance
                            ? 'bg-warning/25 border-warning ring-1 ring-warning text-light-warning-text dark:text-dark-warning-text'
                            : 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning/70 text-light-warning-text dark:text-dark-warning-text'"
                        class="w-full px-3 py-2 rounded-xl border text-xs font-extrabold flex items-center justify-between gap-2 transition"
                    >
                        <span class="flex items-center gap-1.5 text-right">
                            <span>⚡</span>
                            <span x-text="product.clearance_label"></span>
                        </span>
                        <span
                            class="w-4 h-4 rounded border border-current flex items-center justify-center text-[10px]"
                            x-text="product.use_clearance ? '✓' : ''"
                        ></span>
                    </button>
                </template>

                {{-- Quantity Stepper + Line Subtotal --}}
                <div class="flex items-center justify-between pt-0.5">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="increment(product)"
                            class="w-9 h-9 rounded-xl bg-primary text-on-primary font-extrabold text-lg flex items-center justify-center active:scale-95 transition"
                            aria-label="زيادة الكمية"
                        >
                            +
                        </button>
                        <span
                            class="min-w-[36px] text-center text-base font-extrabold text-light-on-surface dark:text-dark-on-surface"
                            x-text="product.qty"
                        ></span>
                        <button
                            type="button"
                            @click="decrement(product)"
                            class="w-9 h-9 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface font-extrabold text-lg flex items-center justify-center active:scale-95 transition"
                            aria-label="إنقاص الكمية"
                        >
                            −
                        </button>
                    </div>

                    <div class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        المجموع:
                        <span class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="formatMoney(product.qty * unitPrice(product))"></span>
                        ر.ي
                    </div>
                </div>
            </div>
        </template>
    </main>

    {{-- Compact Sticky Bottom Checkout Panel (Optimized for 390px viewports) --}}
    <footer class="fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-light-surface-container dark:bg-dark-surface-container border-t border-light-outline dark:border-dark-outline px-3.5 py-2.5 shadow-2xl space-y-2">
        {{-- Row 1 & Row 2 Compact: Live Total + [ كاش | آجل ] Toggle --}}
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-baseline gap-1.5">
                <span class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">الإجمالي:</span>
                <span class="text-lg font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="formatMoney(cartTotal)">5,800</span>
                <span class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">ر.ي</span>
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

        {{-- Row 3: Partial Payment Input + Live Remaining Credit Badge --}}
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

        {{-- CTA Button --}}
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
