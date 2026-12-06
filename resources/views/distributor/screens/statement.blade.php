@extends('distributor.layouts.app')

@section('title', $store['name'] . ' — كشف الحساب')

@section('content')
<div
    x-data="statementScreen(@js([
        'store' => $store,
        'statement' => $statement,
    ]))"
    class="flex-1 flex flex-col min-h-screen"
>
    {{-- Top Bar --}}
    <header class="sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 py-3.5 shadow-md">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                {{-- Back Button (arrow_forward for Arabic RTL) --}}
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
                    <h1 class="text-base font-extrabold leading-tight truncate">{{ $store['name'] }}</h1>
                    <p dir="ltr" class="text-xs text-emerald-100/90 text-right font-medium mt-0.5">{{ $store['phone'] }}</p>
                </div>
            </div>

            {{-- Action Icons: Real WhatsApp SVG + Print --}}
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="shareWhatsApp()"
                    class="w-10 h-10 rounded-xl bg-[#25D366]/20 hover:bg-[#25D366]/30 border border-[#25D366]/40 text-white flex items-center justify-center transition"
                    title="إرسال كشف الحساب عبر واتساب"
                    aria-label="واتساب"
                >
                    {{-- Official-style Inline WhatsApp SVG Icon --}}
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M20.52 3.48A11.82 11.82 0 0012.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.6 5.95L0 24l6.33-1.66a11.87 11.87 0 005.73 1.46h.01c6.55 0 11.89-5.34 11.89-11.9 0-3.18-1.24-6.17-3.44-8.42zM12.07 21.8h-.01a9.87 9.87 0 01-5.03-1.38l-.36-.21-3.75.98 1-3.66-.24-.38a9.85 9.85 0 01-1.52-5.25c0-5.45 4.44-9.89 9.91-9.89 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 012.9 7c0 5.46-4.44 9.89-9.9 9.89zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35z" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="printStatement()"
                    class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition"
                    title="طباعة كشف الحساب"
                    aria-label="طباعة"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <main class="flex-1 px-4 pt-4 pb-28 space-y-4">
        {{-- Balance Summary Card --}}
        <section class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline shadow-sm overflow-hidden">
            <div class="p-4 text-center border-b border-light-outline-variant dark:border-dark-outline">
                <div class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    الرصيد الحالي
                </div>
                <div class="text-xl font-extrabold text-light-danger-text dark:text-dark-danger-text mt-1">
                    المتبقي عليه: <span x-text="formatMoney(balance)">{{ number_format($statement['balance']) }}</span> ر.ي
                </div>
            </div>

            <div class="grid grid-cols-2 divide-x divide-x-reverse divide-light-outline-variant dark:divide-dark-outline bg-light-surface-container-high/50 dark:bg-dark-surface-container-high/40">
                <div class="p-3 text-center">
                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        إجمالي المشتريات
                    </div>
                    <div class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface mt-0.5">
                        {{ number_format($statement['total_purchases']) }} ر.ي
                    </div>
                </div>

                <div class="p-3 text-center">
                    <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        إجمالي المدفوعات
                    </div>
                    <div class="text-sm font-extrabold text-light-success-text dark:text-dark-success-text mt-0.5">
                        <span x-text="formatMoney(totalPayments)">{{ number_format($statement['total_payments']) }}</span> ر.ي
                    </div>
                </div>
            </div>
        </section>

        {{-- Immutable Ledger List --}}
        <section class="space-y-2.5">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                    سجل الحركات (محمي)
                </h2>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="4" y="11" width="16" height="10" rx="2" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 11V7a4 4 0 018 0v4" />
                    </svg>
                    <span>غير قابل للتعديل</span>
                </span>
            </div>

            {{-- Newly Recorded Offline Payments --}}
            <template x-for="entry in localEntries" :key="entry.id">
                <div class="rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline border-r-4 border-r-success p-3.5 shadow-2xs flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-light-on-surface dark:text-dark-on-surface" x-text="entry.title"></div>
                        <div class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5" x-text="entry.time"></div>
                    </div>
                    <div class="text-sm font-extrabold text-light-success-text dark:text-dark-success-text shrink-0">
                        <span x-text="formatMoney(entry.amount)"></span> ر.ي
                    </div>
                </div>
            </template>

            {{-- Server-Rendered Ledger Entries --}}
            @foreach ($statement['entries'] as $entry)
                <div class="rounded-xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline {{ $entry['type'] === 'debit' ? 'border-r-4 border-r-danger' : 'border-r-4 border-r-success' }} p-3.5 shadow-2xs flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ $entry['title'] }}
                        </div>
                        <div class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                            {{ $entry['time'] }}
                        </div>
                    </div>
                    <div class="text-sm font-extrabold shrink-0 {{ $entry['type'] === 'debit' ? 'text-light-danger-text dark:text-dark-danger-text' : 'text-light-success-text dark:text-dark-success-text' }}">
                        {{ number_format($entry['amount']) }} ر.ي
                    </div>
                </div>
            @endforeach
        </section>
    </main>

    {{-- Fixed Bottom Bar (2 Equal Buttons) --}}
    <footer class="fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-light-surface-container dark:bg-dark-surface-container border-t border-light-outline-variant dark:border-dark-outline p-3 shadow-2xl">
        <div class="grid grid-cols-2 gap-2.5">
            {{-- Right Button: عليه (فاتورة بيع) --}}
            <a
                href="{{ route('distributor.pos', ['store' => $store['id']]) }}"
                class="h-12 rounded-xl bg-light-danger-text text-white text-sm font-extrabold flex items-center justify-center gap-1.5 shadow-sm hover:opacity-95 active:scale-[0.99] transition"
            >
                <span>عليه (فاتورة بيع)</span>
            </a>

            {{-- Left Button: له (تسجيل دفعة) --}}
            <button
                type="button"
                @click="$store.ui.paymentModalOpen = true"
                class="h-12 rounded-xl bg-primary text-on-primary text-sm font-extrabold flex items-center justify-center gap-1.5 shadow-sm hover:opacity-95 active:scale-[0.99] transition"
            >
                <span>له (تسجيل دفعة)</span>
            </button>
        </div>
    </footer>
</div>

@push('modals')
    @include('distributor.partials.payment-modal', ['store' => $store])
@endpush
@endsection
