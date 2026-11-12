@php
    $eecLogoUrl = null;
    try {
        $logoPath = \App\Models\Setting::get(\App\Models\Setting::LOGO_PATH);
        if ($logoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath)) {
            $eecLogoUrl = '/storage/' . ltrim($logoPath, '/');
        }
    } catch (\Throwable $e) {
        $eecLogoUrl = null;
    }

    if (! $eecLogoUrl && \Illuminate\Support\Facades\Storage::disk('public')->exists('branding/eec-logo.jpg')) {
        $eecLogoUrl = '/storage/branding/eec-logo.jpg';
    }
@endphp

<x-guest-layout variant="split" :title="__('Sign in') . ' — ' . config('app.name', 'EEC LMS')">
    <div class="relative min-h-screen flex flex-col justify-between overflow-hidden bg-gradient-to-br from-brand-950 via-brand-900 to-brand-700 px-4 py-8 sm:px-6 lg:px-8">

        {{-- Ambient EEC teal & cyan background glows --}}
        <div class="pointer-events-none absolute -top-32 -left-24 h-96 w-96 rounded-full bg-brand-400/20 blur-3xl"></div>
        <div class="pointer-events-none absolute top-1/3 -right-28 h-[26rem] w-[26rem] rounded-full bg-brand-400/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 left-1/3 h-96 w-96 rounded-full bg-brand-500/20 blur-3xl"></div>

        {{-- Subtle geometric motif echoing the EEC stepped-E circuit logo --}}
        <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.06]" viewBox="0 0 1200 800" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <defs>
                <pattern id="eec-login-grid" width="64" height="64" patternUnits="userSpaceOnUse">
                    <path d="M64 0H0V64" stroke="white" stroke-width="1"/>
                </pattern>
            </defs>
            <rect width="1200" height="800" fill="url(#eec-login-grid)"/>
            <g stroke="#75c4ca" stroke-width="20" stroke-linecap="round" stroke-linejoin="round">
                <path d="M90 190H200V260H120V340H220V410H120V490H200V560H90"/>
                <path d="M10 260H90M10 410H90M10 560H90"/>
                <path d="M980 230H1090V300H1010V380H1110V450H1010V530H1090V600H980"/>
                <path d="M900 300H980M900 450H980M900 600H980"/>
            </g>
        </svg>

        {{-- Top Bar: Back to home --}}
        <header class="relative z-10 mx-auto w-full max-w-md flex items-center justify-between">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-brand-100/90 transition hover:text-white">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                {{ __('Back to home') }}
            </a>
        </header>

        {{-- Centered Login Card --}}
        <main class="relative z-10 my-auto py-8 flex items-center justify-center">
            <div class="w-full max-w-md rounded-2xl border border-white/20 bg-white/95 backdrop-blur-md p-7 sm:p-9 shadow-2xl">
                {{-- EEC & Learning Logos + Heading --}}
                <div class="flex flex-col items-center text-center">
                    <div class="flex items-center justify-center gap-3">
                        @if($eecLogoUrl)
                            <div class="flex h-14 items-center rounded-2xl border border-brand-100 bg-white px-3.5 shadow-theme-xs">
                                <img src="{{ $eecLogoUrl }}" alt="EEC" class="h-9 w-auto object-contain" />
                            </div>
                        @endif
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-700 to-brand-500 text-white shadow-theme-md ring-4 ring-brand-100">
                            <x-application-logo class="h-8 w-8" />
                        </div>
                    </div>
                    <h1 class="mt-4 text-2xl font-bold tracking-tight text-brand-950">
                        {{ __('Sign in to EEC Learning') }}
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ __('Enter your credentials to access your account') }}
                    </p>
                </div>

                {{-- Session Status --}}
                <x-auth-session-status class="mt-5 rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-success-700" :status="session('status')" />

                {{-- Single Sign-On Notice / Error --}}
                @if (session('sso_error'))
                    <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.66 18h16.68a1 1 0 00.87-1.5l-7.5-13a1 1 0 00-1.74 0z"/>
                        </svg>
                        <span>{{ session('sso_error') }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
                    @csrf

                    {{-- Email Address --}}
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">
                            {{ __('Email address') }}
                        </label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </span>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="name@eec.org"
                                class="block w-full rounded-xl border-gray-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-gray-900 placeholder-gray-400 shadow-theme-xs transition duration-150 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20"
                            />
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    {{-- Password with Show / Hide Toggle --}}
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-sm font-medium text-gray-700">
                                {{ __('Password') }}
                            </label>
                            @if (Route::has('password.request'))
                                <a
                                    href="{{ route('password.request') }}"
                                    class="text-xs font-medium text-brand-700 transition hover:text-brand-800 hover:underline focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 rounded"
                                >
                                    {{ __('Forgot password?') }}
                                </a>
                            @endif
                        </div>

                        <div class="mt-1.5">
                            <x-password-input
                                id="password"
                                name="password"
                                :has-leading-icon="true"
                                required
                                autocomplete="current-password"
                                placeholder="{{ __('Enter your password') }}"
                            >
                                <x-slot name="leadingIcon">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                </x-slot>
                            </x-password-input>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    {{-- Remember Me --}}
                    <div class="flex items-center justify-between">
                        <label for="remember_me" class="inline-flex items-center cursor-pointer select-none">
                            <input
                                id="remember_me"
                                type="checkbox"
                                name="remember"
                                class="h-4 w-4 rounded border-gray-300 text-brand-600 shadow-sm focus:ring-brand-500"
                            >
                            <span class="ms-2 text-sm text-gray-600">{{ __('Keep me signed in') }}</span>
                        </label>
                    </div>

                    {{-- Submit Button --}}
                    <button
                        type="submit"
                        class="group inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-brand-700 via-brand-600 to-brand-500 px-5 py-3 text-sm font-semibold text-white shadow-theme-sm transition duration-200 hover:from-brand-800 hover:via-brand-700 hover:to-brand-600 hover:shadow-theme-md focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 active:scale-[0.99]"
                    >
                        <span>{{ __('Sign in') }}</span>
                        <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </button>
                </form>

                {{-- Single Sign-On (SSO) Section --}}
                <div class="mt-7">
                    <div class="relative flex items-center">
                        <div class="flex-grow border-t border-gray-200"></div>
                        <span class="mx-3 shrink-0 text-xs font-medium uppercase tracking-wider text-gray-400">
                            {{ __('Or continue with Single Sign-On') }}
                        </span>
                        <div class="flex-grow border-t border-gray-200"></div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- Microsoft / Corporate SSO --}}
                        <a
                            href="{{ route('sso.redirect', 'microsoft') }}"
                            class="inline-flex items-center justify-center gap-2.5 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition duration-150 hover:border-brand-300 hover:bg-brand-25 hover:text-brand-900 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-1"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 21 21" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <rect x="1" y="1" width="9" height="9" fill="#F25022"/>
                                <rect x="11" y="1" width="9" height="9" fill="#7FBA00"/>
                                <rect x="1" y="11" width="9" height="9" fill="#00A4EF"/>
                                <rect x="11" y="11" width="9" height="9" fill="#FFB900"/>
                            </svg>
                            <span>{{ __('Microsoft SSO') }}</span>
                        </a>

                        {{-- Google Workspace SSO --}}
                        <a
                            href="{{ route('sso.redirect', 'google') }}"
                            class="inline-flex items-center justify-center gap-2.5 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs transition duration-150 hover:border-brand-300 hover:bg-brand-25 hover:text-brand-900 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-1"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                            </svg>
                            <span>{{ __('Google SSO') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </main>

        {{-- Bottom Footer --}}
        <footer class="relative z-10 mx-auto w-full max-w-md flex items-center justify-between border-t border-white/15 pt-4 text-xs text-brand-100/85">
            <span>&copy; {{ date('Y') }} {{ __('EEC Learning Management System') }}</span>
            <span class="inline-flex items-center gap-1.5">
                <svg class="h-3.5 w-3.5 text-brand-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                {{ __('Encrypted Session') }}
            </span>
        </footer>
    </div>
</x-guest-layout>
