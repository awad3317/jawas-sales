@extends('distributor.layouts.app')

@section('title', 'استلام بضاعة (عهدة جديدة) — شركة جواس')

@section('content')
<div
    x-data="custodyScreen(@js([
        'paperInvoice' => $paperInvoice,
        'items' => $items,
    ]))"
    class="flex-1 flex flex-col min-h-screen"
>
    {{-- Top Bar --}}
    <header class="sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 py-3.5 shadow-md">
        <div class="flex items-center gap-3">
            <a
                href="{{ route('distributor.home') }}"
                class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center shrink-0 transition"
                aria-label="رجوع"
            >
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7" />
                </svg>
            </a>
            <div>
                <h1 class="text-base font-extrabold leading-tight">استلام بضاعة (عهدة جديدة)</h1>
                <p class="text-[11px] text-emerald-100/85 mt-0.5">مطابقة الفاتورة الورقية مع كميات التحميل</p>
            </div>
        </div>
    </header>

    <main class="flex-1 px-4 pt-4 pb-36 space-y-4">
        {{-- Paper Invoice Card --}}
        <section class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-4 shadow-2xs space-y-3.5">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        رقم الفاتورة الورقية
                    </label>
                    <input
                        type="text"
                        x-model="invoiceNumber"
                        :disabled="isLocked"
                        class="w-full h-11 px-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        إجمالي الفاتورة الورقية (ر.ي)
                    </label>
                    <input
                        type="number"
                        inputmode="numeric"
                        x-model="paperTotal"
                        :disabled="isLocked"
                        class="w-full h-11 px-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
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
                    :disabled="isLocked"
                    class="sr-only"
                >
                <div class="rounded-xl border-2 border-dashed border-primary/50 dark:border-dark-success-text/40 bg-light-success-bg/50 dark:bg-dark-success-bg/30 p-3.5 text-center hover:border-primary transition">
                    <template x-if="!photoPreview">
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

                    <template x-if="photoPreview">
                        <div class="flex items-center gap-3 text-right">
                            <img
                                :src="photoPreview"
                                alt="معاينة الفاتورة الورقية"
                                class="w-16 h-16 rounded-lg object-cover border border-primary/40 shrink-0"
                            >
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-extrabold text-light-success-text dark:text-dark-success-text">
                                    ✓ تم إرفاق صورة الفاتورة الورقية
                                </div>
                                <div class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant truncate mt-0.5" x-text="photoName"></div>
                                <div class="text-[11px] font-bold text-primary dark:text-dark-success-text mt-1">
                                    اضغط لإعادة التصوير
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </label>
        </section>

        {{-- Fast Bulk Quantity List --}}
        <section class="space-y-2.5">
            <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface px-1">
                كميات الأصناف المستلمة
            </h2>

            <template x-for="item in items" :key="item.id">
                <div class="rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 shadow-2xs flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="item.name"></div>
                        <div class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                            <span x-text="formatMoney(item.carton_price)"></span> ر.ي / كرتون
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <input
                            type="number"
                            inputmode="numeric"
                            min="0"
                            x-model="item.qty"
                            :disabled="isLocked"
                            class="w-16 h-10 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-center text-base font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                        >
                        <span class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                            كرتون
                        </span>
                    </div>
                </div>
            </template>
        </section>
    </main>

    {{-- Sticky Bottom Reconciliation Bar --}}
    <footer class="fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-light-surface-container dark:bg-dark-surface-container border-t border-light-outline dark:border-dark-outline px-4 py-3 shadow-2xl space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <div class="text-xs space-y-0.5">
                <div class="text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    مجموع الأصناف:
                    <strong class="text-light-on-surface dark:text-dark-on-surface font-extrabold" x-text="formatMoney(itemsTotal) + ' ر.ي'"></strong>
                </div>
                <div class="text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    الفاتورة الورقية:
                    <strong class="text-light-on-surface dark:text-dark-on-surface font-extrabold" x-text="formatMoney(paperTotal) + ' ر.ي'"></strong>
                </div>
            </div>

            <div>
                <span
                    x-show="isMatched"
                    class="inline-flex items-center px-3 py-1.5 rounded-xl bg-light-success-bg dark:bg-dark-success-bg border border-success text-light-success-text dark:text-dark-success-text text-xs font-extrabold"
                >
                    ✓ متطابق
                </span>
                <span
                    x-cloak
                    x-show="!isMatched"
                    class="inline-flex items-center px-3 py-1.5 rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger text-light-danger-text dark:text-dark-danger-text text-xs font-extrabold"
                >
                    فرق: <span class="mx-1" dir="ltr" x-text="formatMoney(difference)"></span> ر.ي
                </span>
            </div>
        </div>

        <button
            type="button"
            @click="lockCustody()"
            :disabled="isLocked"
            class="w-full h-11 rounded-xl bg-primary text-on-primary text-sm font-extrabold shadow-sm hover:opacity-95 active:scale-[0.99] transition disabled:opacity-60"
        >
            <span x-show="!isLocked">اعتماد وقفل العهدة</span>
            <span x-cloak x-show="isLocked">✓ تم اعتماد وقفل العهدة</span>
        </button>
    </footer>
</div>
@endsection
