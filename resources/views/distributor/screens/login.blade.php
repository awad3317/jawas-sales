@extends('distributor.layouts.app')

@section('title', 'تسجيل الدخول — شركة جواس')
@section('is_guest', '1')

@section('content')
<div
    x-data="loginScreen(@js([
        'homeUrl' => route('distributor.home'),
    ]))"
    class="flex-1 flex flex-col justify-between min-h-screen bg-light-surface dark:bg-dark-surface"
>
    {{-- Top Brand Hero --}}
    <div class="bg-brand-header text-on-brand-header rounded-b-3xl px-6 pt-10 pb-8 shadow-lg text-center relative">
        <button
            type="button"
            @click="$store.ui.toggleTheme()"
            class="absolute top-4 left-4 w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition"
            title="تبديل المظهر"
        >
            <svg x-show="!$store.ui.isDark" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
            </svg>
            <svg x-cloak x-show="$store.ui.isDark" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="4" />
                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
            </svg>
        </button>

        <div class="w-16 h-16 rounded-2xl bg-white text-brand-header flex items-center justify-center mx-auto mb-3.5 shadow-md">
            <svg class="w-9 h-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5L4.5 4h15L21 9.5M3 9.5a2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 003 0M5 12v8h14v-8M9 20v-5h6v5" />
            </svg>
        </div>

        <h1 class="text-xl font-extrabold">شركة جواس</h1>
        <p class="text-xs text-emerald-100/90 mt-1">نظام الموزعين والعهدة والمبيعات الميدانية</p>
    </div>

    {{-- Login Card --}}
    <main class="flex-1 w-full px-4 -mt-4">
        <div class="w-full overflow-hidden rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-5 sm:p-6 shadow-md space-y-4">
            <div>
                <h2 class="text-base font-extrabold text-light-on-surface dark:text-dark-on-surface">
                    تسجيل دخول الموزع
                </h2>
                <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                    أدخل رقم الهاتف وكلمة المرور لمزامنة بيانات خط السير والعهدة
                </p>
            </div>

            {{-- API Error Banner --}}
            <div
                x-cloak
                x-show="errorMessage !== ''"
                class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-2.5 text-xs font-bold text-light-danger-text dark:text-dark-danger-text"
                x-text="errorMessage"
            ></div>

            <form @submit.prevent="submitLogin()" class="space-y-4">
                {{-- Phone --}}
                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        رقم الهاتف
                    </label>
                    <input
                        type="tel"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        dir="ltr"
                        x-model="phone"
                        :disabled="loading"
                        placeholder="967770000002"
                        autocomplete="username"
                        class="block w-full min-w-0 h-12 px-4 py-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-bold text-left tabular-nums text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-variant/60 focus:outline-none focus:border-primary disabled:opacity-60"
                    >
                </div>

                {{-- Password --}}
                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        كلمة المرور
                    </label>
                    <div class="relative w-full">
                        <input
                            :type="showPassword ? 'text' : 'password'"
                            dir="ltr"
                            x-model="password"
                            :disabled="loading"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            class="block w-full min-w-0 h-12 py-3 pl-4 pr-16 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-bold text-left text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                        >
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور'"
                            class="absolute right-3 top-1/2 -translate-y-1/2 h-8 min-w-[3rem] px-2 rounded-lg text-xs font-bold text-primary dark:text-dark-success-text hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition"
                            x-text="showPassword ? 'إخفاء' : 'إظهار'"
                        >إظهار</button>
                    </div>
                </div>

                {{-- Device ID Indicator --}}
                <div class="flex items-center justify-between gap-2 min-w-0 px-3 py-2 rounded-xl bg-light-surface-container-high/70 dark:bg-dark-surface-container-high/50 text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    <span class="shrink-0">معرف الجهاز المرتبط:</span>
                    <span dir="ltr" class="font-bold tabular-nums truncate" x-text="deviceId"></span>
                </div>

                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full h-12 rounded-xl bg-primary text-on-primary text-sm font-extrabold shadow-md hover:opacity-95 active:scale-[0.99] transition disabled:opacity-60 flex items-center justify-center gap-2"
                >
                    <span x-show="!loading">تسجيل الدخول وتحميل البيانات</span>
                    <span x-cloak x-show="loading">جاري التحقق ومزامنة البيانات...</span>
                </button>
            </form>
        </div>
    </main>

    <footer class="p-4 text-center text-xs font-medium text-light-on-surface-variant dark:text-dark-on-surface-variant">
        شركة جواس • v1.0.0 PWA
    </footer>
</div>
@endsection
