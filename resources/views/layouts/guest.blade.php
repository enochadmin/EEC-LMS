@props(['title' => null, 'variant' => 'centered'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'EEC LMS') }}</title>

        <style>[x-cloak] { display: none !important; }</style>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        @if ($variant === 'split')
            {{ $slot }}
        @else
            <div class="relative min-h-screen flex flex-col sm:justify-center items-center px-4 py-8 sm:pt-0 bg-gradient-to-br from-brand-50 via-brand-25 to-white overflow-hidden">
                {{-- Subtle EEC teal ambient glow --}}
                <div class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-brand-200/40 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-24 -right-24 h-80 w-80 rounded-full bg-brand-300/30 blur-3xl"></div>

                <div class="relative z-10">
                    <a href="/" class="inline-flex items-center gap-3 group">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-700 to-brand-500 text-white shadow-theme-md transition-transform duration-200 group-hover:scale-105">
                            <x-application-logo class="w-9 h-9" />
                        </span>
                    </a>
                </div>

                <div class="relative z-10 w-full sm:max-w-md mt-6 px-6 py-6 bg-white/95 backdrop-blur-sm border border-brand-100 shadow-theme-lg overflow-hidden rounded-2xl">
                    {{ $slot }}
                </div>
            </div>
        @endif
    </body>
</html>
