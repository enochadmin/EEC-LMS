<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EEC - Learning Management System</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased font-sans bg-gray-50 min-h-screen flex flex-col">

    <!-- Main Content -->
    <div class="flex-1 flex flex-col lg:flex-row items-center justify-center lg:justify-between">

        <!-- Left: Text & Buttons -->
        <div class="px-8 lg:px-24 py-20 text-center lg:text-left max-w-3xl lg:max-w-2xl z-10">
            <h1 class="text-5xl lg:text-7xl font-bold text-gray-900 leading-tight">
                Welcome to <br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-brand-500 to-brand-400">
                    EEC Learning
                </span>
            </h1>
            <p class="mt-6 text-xl lg:text-2xl text-gray-700 font-medium">
                Empowering Education Through Excellence & Innovation
            </p>
            <p class="mt-4 text-lg text-gray-600 max-w-2xl">
                A modern Learning Management System designed for institutions, teachers, and students to collaborate, learn, and grow — seamlessly.
            </p>

            <div class="mt-12 flex flex-col sm:flex-row gap-10 justify-center lg:justify-start">
                <a href="{{ route('login') }}"
                   class="inline-flex items-center justify-center px-10 py-5 bg-brand-500 hover:bg-brand-600 text-white font-semibold text-lg rounded-xl shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300">
                       Login      
                </a>

                <a href="#about"
                   class="inline-flex items-center justify-center px-12 py-5 border-2 border-brand-500 text-brand-600 hover:bg-brand-500 hover:text-white font-semibold text-lg rounded-xl transition-all duration-300">
                    Learn More 
                </a>
            </div>
        </div>

        <!-- Right: 3D Animated Official EEC Logo -->
        <div id="eec-hero-stage" class="hidden lg:flex lg:w-1/2 xl:w-3/5 h-screen items-center justify-center relative overflow-hidden bg-gradient-to-br from-brand-50 via-brand-50 to-brand-100/80" style="perspective: 1200px;">
            <style>
                @keyframes eec-idle-orbit {
                    0%, 100% {
                        transform: rotateY(-12deg) rotateX(8deg) translateY(0px);
                    }
                    50% {
                        transform: rotateY(10deg) rotateX(-6deg) translateY(-12px);
                    }
                }
                @keyframes eec-shadow-breathe {
                    0%, 100% {
                        transform: translateX(-50%) scaleX(1) scaleY(1);
                        opacity: 0.34;
                    }
                    50% {
                        transform: translateX(-50%) scaleX(0.92) scaleY(0.9);
                        opacity: 0.22;
                    }
                }
                @keyframes eec-ring-spin {
                    0% { transform: translate(-50%, -50%) rotateX(74deg) rotateZ(0deg); }
                    100% { transform: translate(-50%, -50%) rotateX(74deg) rotateZ(360deg); }
                }
                @keyframes eec-ring-spin-reverse {
                    0% { transform: translate(-50%, -50%) rotateX(68deg) rotateY(-18deg) rotateZ(360deg); }
                    100% { transform: translate(-50%, -50%) rotateX(68deg) rotateY(-18deg) rotateZ(0deg); }
                }
                @keyframes eec-bar-pulse {
                    0%, 100% { transform: translateZ(0px); }
                    50% { transform: translateZ(14px); }
                }
                @keyframes eec-book-float {
                    0%, 100% {
                        transform: translateX(-50%) rotateX(22deg) translateY(0px);
                    }
                    50% {
                        transform: translateX(-50%) rotateX(26deg) translateY(-7px);
                    }
                }
                @keyframes eec-sheen {
                    0%, 15% { transform: translateX(-140%) skewX(-22deg); opacity: 0; }
                    35% { opacity: 0.55; }
                    55%, 100% { transform: translateX(240%) skewX(-22deg); opacity: 0; }
                }

                .eec-3d-scene {
                    position: relative;
                    width: 460px;
                    max-width: 92%;
                    height: 430px;
                    transform-style: preserve-3d;
                    transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
                }
                .eec-3d-idle {
                    width: 100%;
                    height: 100%;
                    position: relative;
                    transform-style: preserve-3d;
                    animation: eec-idle-orbit 7.5s ease-in-out infinite;
                }
                .eec-logo-group {
                    position: absolute;
                    top: 0;
                    left: 0;
                    right: 0;
                    height: 185px;
                    transform-style: preserve-3d;
                }
                .eec-book-group {
                    position: absolute;
                    bottom: 8px;
                    left: 50%;
                    width: 340px;
                    height: 195px;
                    transform-style: preserve-3d;
                    animation: eec-book-float 7.5s ease-in-out -1.8s infinite;
                }
                .eec-extrude-layer {
                    position: absolute;
                    inset: 0;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    backface-visibility: visible;
                    pointer-events: none;
                }
                .eec-front-face {
                    transform: translateZ(18px);
                    filter: drop-shadow(0 12px 24px rgba(5, 45, 49, 0.18));
                }
                .eec-book-front {
                    transform: translateZ(8px);
                    filter: drop-shadow(0 14px 26px rgba(5, 45, 49, 0.2));
                }
                .eec-bar-wave-1 { animation: eec-bar-pulse 4.2s ease-in-out 0.0s infinite; transform-style: preserve-3d; }
                .eec-bar-wave-2 { animation: eec-bar-pulse 4.2s ease-in-out 0.35s infinite; transform-style: preserve-3d; }
                .eec-bar-wave-3 { animation: eec-bar-pulse 4.2s ease-in-out 0.7s infinite; transform-style: preserve-3d; }
                .eec-bar-wave-4 { animation: eec-bar-pulse 4.2s ease-in-out 1.05s infinite; transform-style: preserve-3d; }
                .eec-bar-wave-5 { animation: eec-bar-pulse 4.2s ease-in-out 1.4s infinite; transform-style: preserve-3d; }
                .eec-bar-wave-6 { animation: eec-bar-pulse 4.2s ease-in-out 1.75s infinite; transform-style: preserve-3d; }

                .eec-orbit-ring-1 {
                    position: absolute;
                    left: 50%;
                    top: 50%;
                    width: 570px;
                    height: 570px;
                    border-radius: 9999px;
                    border: 1.5px dashed rgba(13, 151, 161, 0.28);
                    transform-style: preserve-3d;
                    animation: eec-ring-spin 22s linear infinite;
                    pointer-events: none;
                }
                .eec-orbit-ring-2 {
                    position: absolute;
                    left: 50%;
                    top: 50%;
                    width: 480px;
                    height: 480px;
                    border-radius: 9999px;
                    border: 1.5px solid rgba(40, 174, 184, 0.24);
                    transform-style: preserve-3d;
                    animation: eec-ring-spin-reverse 16s linear infinite;
                    pointer-events: none;
                }
                .eec-orbit-node {
                    position: absolute;
                    top: -5px;
                    left: 50%;
                    width: 10px;
                    height: 10px;
                    margin-left: -5px;
                    border-radius: 9999px;
                    background: #28aeb8;
                    box-shadow: 0 0 14px rgba(40, 174, 184, 0.85);
                }
                .eec-floor-shadow {
                    position: absolute;
                    left: 50%;
                    bottom: 10%;
                    width: 360px;
                    height: 44px;
                    border-radius: 9999px;
                    background: radial-gradient(ellipse at center, rgba(5, 45, 49, 0.35) 0%, rgba(8, 85, 92, 0.12) 55%, rgba(8, 85, 92, 0) 75%);
                    filter: blur(8px);
                    animation: eec-shadow-breathe 7.5s ease-in-out infinite;
                    pointer-events: none;
                }
                .eec-sheen-bar {
                    position: absolute;
                    top: 0;
                    left: 0;
                    width: 38%;
                    height: 100%;
                    background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.45) 50%, rgba(255,255,255,0) 100%);
                    animation: eec-sheen 6.5s ease-in-out infinite;
                    pointer-events: none;
                }
            </style>

            <!-- Soft Ambient Glow & Architectural Grid Backdrop -->
            <div class="absolute inset-0 pointer-events-none" style="background: radial-gradient(circle at 50% 48%, rgba(40, 174, 184, 0.16) 0%, rgba(237, 248, 249, 0) 62%);"></div>
            <svg class="absolute inset-0 w-full h-full opacity-[0.18] pointer-events-none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <pattern id="eec-blueprint-grid" width="48" height="48" patternUnits="userSpaceOnUse">
                        <path d="M 48 0 L 0 0 0 48" fill="none" stroke="#0d97a1" stroke-width="0.75"/>
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#eec-blueprint-grid)"/>
            </svg>

            <!-- 3D Orbiting Knowledge Rings -->
            <div class="eec-orbit-ring-1">
                <span class="eec-orbit-node"></span>
            </div>
            <div class="eec-orbit-ring-2">
                <span class="eec-orbit-node" style="background:#084c57; width:8px; height:8px; top:-4px;"></span>
            </div>

            <!-- Ground Cast Shadow -->
            <div class="eec-floor-shadow"></div>

            <!-- 3D Extruded Official EEC Logo & LMS Book Stage -->
            <div id="eec-3d-rig" class="eec-3d-scene">
                <div class="eec-3d-idle">
                    @php
                        // 7 true 3D Z-depth extrusion slices behind the front face
                        $extrudeLayers = [
                            ['z' => -14, 'emblem' => '#04353d', 'text' => '#032329'],
                            ['z' => -10, 'emblem' => '#054852', 'text' => '#042c33'],
                            ['z' => -6,  'emblem' => '#065c68', 'text' => '#05343c'],
                            ['z' => -2,  'emblem' => '#07707e', 'text' => '#063d46'],
                            ['z' => 2,   'emblem' => '#098494', 'text' => '#07434d'],
                            ['z' => 6,   'emblem' => '#0a94a6', 'text' => '#074752'],
                            ['z' => 10,  'emblem' => '#0ba0b5', 'text' => '#084b56'],
                            ['z' => 14,  'emblem' => '#12acc2', 'text' => '#084c57'],
                        ];

                        $bookExtrudeLayers = [
                            ['z' => -12, 'cover' => '#032329', 'pages' => '#0b535e'],
                            ['z' => -8,  'cover' => '#042c33', 'pages' => '#5fa7b1'],
                            ['z' => -4,  'cover' => '#053841', 'pages' => '#9dd0d7'],
                            ['z' => 0,   'cover' => '#06444f', 'pages' => '#b8e3e8'],
                            ['z' => 4,   'cover' => '#084c57', 'pages' => '#d3eef0'],
                        ];
                    @endphp

                    {{-- Floating Official EEC Logo --}}
                    <div class="eec-logo-group">
                        {{-- Solid 3D Extrusion Depth Layers --}}
                        @foreach ($extrudeLayers as $layer)
                            <div class="eec-extrude-layer" style="transform: translateZ({{ $layer['z'] }}px);">
                                <svg class="w-full h-auto" viewBox="0 0 460 180" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    {{-- Official EEC 6-Tier Staggered Emblem --}}
                                    <g fill="{{ $layer['emblem'] }}">
                                        <rect x="64" y="24" width="66" height="20" rx="4.5"/>
                                        <rect x="20" y="46" width="66" height="20" rx="4.5"/>
                                        <rect x="64" y="68" width="66" height="20" rx="4.5"/>
                                        <rect x="20" y="90" width="66" height="20" rx="4.5"/>
                                        <rect x="64" y="112" width="66" height="20" rx="4.5"/>
                                        <rect x="20" y="134" width="66" height="20" rx="4.5"/>
                                        {{-- Central interlocking spine --}}
                                        <rect x="64" y="24" width="22" height="130" rx="4"/>
                                    </g>
                                    {{-- Official EEC Wordmark --}}
                                    <text x="158" y="136" fill="{{ $layer['text'] }}" font-family="'Instrument Sans', 'Figtree', system-ui, sans-serif" font-weight="800" font-size="132" letter-spacing="-4">EEC</text>
                                </svg>
                            </div>
                        @endforeach

                        {{-- Front Lit Face with Animated Floating Emblem Bars & Specular Sheen --}}
                        <div class="eec-extrude-layer eec-front-face overflow-hidden rounded-2xl">
                            <svg class="w-full h-auto" viewBox="0 0 460 180" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="EEC — Ethiopian Engineering Corporation 3D Logo">
                                <defs>
                                    <linearGradient id="eec-cyan-front" x1="20" y1="24" x2="130" y2="154" gradientUnits="userSpaceOnUse">
                                        <stop offset="0%" stop-color="#22c1d6"/>
                                        <stop offset="55%" stop-color="#00a8c6"/>
                                        <stop offset="100%" stop-color="#088a9e"/>
                                    </linearGradient>
                                    <linearGradient id="eec-word-front" x1="160" y1="30" x2="430" y2="145" gradientUnits="userSpaceOnUse">
                                        <stop offset="0%" stop-color="#0b6270"/>
                                        <stop offset="55%" stop-color="#084c57"/>
                                        <stop offset="100%" stop-color="#053841"/>
                                    </linearGradient>
                                </defs>

                                {{-- Central interlocking spine --}}
                                <rect x="64" y="24" width="22" height="130" rx="4" fill="url(#eec-cyan-front)"/>

                                {{-- 6 Staggered Cantilever Bars with subtle Z-wave --}}
                                <g class="eec-bar-wave-1">
                                    <rect x="64" y="24" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/>
                                </g>
                                <g class="eec-bar-wave-2">
                                    <rect x="20" y="46" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/>
                                </g>
                                <g class="eec-bar-wave-3">
                                    <rect x="64" y="68" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/>
                                </g>
                                <g class="eec-bar-wave-4">
                                    <rect x="20" y="90" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/>
                                </g>
                                <g class="eec-bar-wave-5">
                                    <rect x="64" y="112" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/>
                                </g>
                                <g class="eec-bar-wave-6">
                                    <rect x="20" y="134" width="66" height="20" rx="4.5" fill="url(#eec-cyan-front)" stroke="#6fe3f2" stroke-width="0.75" stroke-opacity="0.7"/>
                                </g>

                                {{-- Official EEC Wordmark --}}
                                <text x="158" y="136" fill="url(#eec-word-front)" font-family="'Instrument Sans', 'Figtree', system-ui, sans-serif" font-weight="800" font-size="132" letter-spacing="-4">EEC</text>
                            </svg>
                            <div class="eec-sheen-bar"></div>
                        </div>
                    </div>

                    {{-- 3D Extruded Open LMS Book below the Floating Logo --}}
                    <div class="eec-book-group" aria-hidden="true">
                        @foreach ($bookExtrudeLayers as $bookLayer)
                            <div class="eec-extrude-layer" style="transform: translateZ({{ $bookLayer['z'] }}px);">
                                <svg class="w-full h-auto" viewBox="0 0 360 200" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    {{-- Hardcover & Spine Extrusion --}}
                                    <path d="M 24 40 L 166 44 Q 180 50 194 44 L 336 40 Q 344 40 344 48 L 344 166 Q 344 174 336 174 L 194 176 Q 180 184 166 176 L 24 174 Q 16 174 16 166 L 16 48 Q 16 40 24 40 Z" fill="{{ $bookLayer['cover'] }}"/>
                                    {{-- Page Block Thickness --}}
                                    <path d="M 24 38 C 72 28, 134 30, 178 44 L 182 44 C 226 30, 288 28, 336 38 L 336 164 L 192 168 Q 180 174 168 168 L 24 164 Z" fill="{{ $bookLayer['pages'] }}"/>
                                </svg>
                            </div>
                        @endforeach

                        {{-- Front Lit Face of the Open LMS Book --}}
                        <div class="eec-extrude-layer eec-book-front">
                            <svg class="w-full h-auto" viewBox="0 0 360 200" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="EEC Learning Management System Open Book">
                                <defs>
                                    <linearGradient id="eec-book-cover" x1="16" y1="40" x2="344" y2="178" gradientUnits="userSpaceOnUse">
                                        <stop offset="0%" stop-color="#0b6270"/>
                                        <stop offset="55%" stop-color="#084c57"/>
                                        <stop offset="100%" stop-color="#053841"/>
                                    </linearGradient>
                                    <linearGradient id="eec-book-cyan" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#22c1d6"/>
                                        <stop offset="55%" stop-color="#00a8c6"/>
                                        <stop offset="100%" stop-color="#088a9e"/>
                                    </linearGradient>
                                    <linearGradient id="eec-page-left" x1="28" y1="32" x2="178" y2="160" gradientUnits="userSpaceOnUse">
                                        <stop offset="0%" stop-color="#ffffff"/>
                                        <stop offset="82%" stop-color="#f4fbfb"/>
                                        <stop offset="100%" stop-color="#d3eef0"/>
                                    </linearGradient>
                                    <linearGradient id="eec-page-right" x1="332" y1="32" x2="182" y2="160" gradientUnits="userSpaceOnUse">
                                        <stop offset="0%" stop-color="#ffffff"/>
                                        <stop offset="82%" stop-color="#f4fbfb"/>
                                        <stop offset="100%" stop-color="#d3eef0"/>
                                    </linearGradient>
                                    <linearGradient id="eec-spine-fold" x1="170" y1="0" x2="190" y2="0" gradientUnits="userSpaceOnUse">
                                        <stop offset="0%" stop-color="#084c57" stop-opacity="0"/>
                                        <stop offset="50%" stop-color="#084c57" stop-opacity="0.16"/>
                                        <stop offset="100%" stop-color="#084c57" stop-opacity="0"/>
                                    </linearGradient>
                                </defs>

                                {{-- Hardcover Frame --}}
                                <path d="M 24 40 L 166 44 Q 180 50 194 44 L 336 40 Q 344 40 344 48 L 344 166 Q 344 174 336 174 L 194 176 Q 180 184 166 176 L 24 174 Q 16 174 16 166 L 16 48 Q 16 40 24 40 Z" fill="url(#eec-book-cover)" stroke="#12acc2" stroke-opacity="0.35" stroke-width="1"/>

                                {{-- Bookmark Ribbon --}}
                                <path d="M 174 162 L 186 162 L 186 193 L 180 187 L 174 193 Z" fill="url(#eec-book-cyan)"/>

                                {{-- Stepped Page Edges --}}
                                <path d="M 24 38 C 72 28, 134 30, 178 44 L 182 44 C 226 30, 288 28, 336 38 L 336 164 L 192 168 Q 180 174 168 168 L 24 164 Z" fill="#d3eef0"/>
                                <path d="M 26 37 C 72 27, 134 29, 178 44 L 182 44 C 226 29, 288 27, 334 37 L 334 161 L 192 165 Q 180 170 168 165 L 26 161 Z" fill="#edf8f9"/>

                                {{-- Left & Right Open Pages --}}
                                <path d="M 28 36 C 72 26, 134 28, 179 44 L 179 164 C 134 150, 72 150, 28 158 Z" fill="url(#eec-page-left)"/>
                                <path d="M 332 36 C 288 26, 226 28, 181 44 L 181 164 C 226 150, 288 150, 332 158 Z" fill="url(#eec-page-right)"/>

                                {{-- Center Spine Crease --}}
                                <rect x="170" y="42" width="20" height="122" fill="url(#eec-spine-fold)"/>
                                <line x1="180" y1="44" x2="180" y2="164" stroke="#084c57" stroke-opacity="0.18" stroke-width="1"/>

                                {{-- Left Page: LMS Course Curriculum & Lesson Completion --}}
                                <rect x="46" y="52" width="66" height="8" rx="4" fill="#084c57"/>
                                <rect x="46" y="65" width="40" height="3.5" rx="1.75" fill="#00a8c6" fill-opacity="0.75"/>

                                {{-- Lesson 1 (Completed) --}}
                                <circle cx="53" cy="87" r="6" fill="url(#eec-book-cyan)"/>
                                <path d="M 50.2 87.2 L 52.2 89.2 L 56 85" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                <rect x="65" y="83" width="76" height="4" rx="2" fill="#084c57" fill-opacity="0.28"/>
                                <rect x="65" y="90" width="52" height="3" rx="1.5" fill="#084c57" fill-opacity="0.14"/>

                                {{-- Lesson 2 (Completed) --}}
                                <circle cx="53" cy="110" r="6" fill="url(#eec-book-cyan)"/>
                                <path d="M 50.2 110.2 L 52.2 112.2 L 56 108" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                <rect x="65" y="106" width="84" height="4" rx="2" fill="#084c57" fill-opacity="0.28"/>
                                <rect x="65" y="113" width="60" height="3" rx="1.5" fill="#084c57" fill-opacity="0.14"/>

                                {{-- Lesson 3 (In Progress) --}}
                                <circle cx="53" cy="133" r="5.2" fill="#ffffff" stroke="#00a8c6" stroke-width="1.8"/>
                                <circle cx="53" cy="133" r="2.2" fill="#22c1d6"/>
                                <rect x="65" y="129" width="70" height="4" rx="2" fill="#084c57" fill-opacity="0.24"/>
                                <rect x="65" y="136" width="44" height="3" rx="1.5" fill="#084c57" fill-opacity="0.12"/>

                                {{-- Right Page: LMS Mastery Ring & Stepped Progress --}}
                                <circle cx="256" cy="76" r="20" fill="none" stroke="#d3eef0" stroke-width="5"/>
                                <circle cx="256" cy="76" r="20" fill="none" stroke="url(#eec-book-cyan)" stroke-width="5" stroke-linecap="round" stroke-dasharray="96 126" transform="rotate(-90 256 76)"/>
                                <path d="M 249.5 76.2 L 254 80.5 L 263 71.5" stroke="#084c57" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>

                                {{-- Stepped Module Progress Bars (echoing EEC emblem geometry) --}}
                                <rect x="210" y="112" width="92" height="6" rx="3" fill="#d3eef0" fill-opacity="0.7"/>
                                <rect x="210" y="112" width="76" height="6" rx="3" fill="#22c1d6"/>

                                <rect x="210" y="124" width="92" height="6" rx="3" fill="#d3eef0" fill-opacity="0.7"/>
                                <rect x="210" y="124" width="60" height="6" rx="3" fill="#00a8c6"/>

                                <rect x="210" y="136" width="92" height="6" rx="3" fill="#d3eef0" fill-opacity="0.7"/>
                                <rect x="210" y="136" width="44" height="6" rx="3" fill="#088a9e"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                (() => {
                    const stage = document.getElementById('eec-hero-stage');
                    const rig = document.getElementById('eec-3d-rig');
                    if (!stage || !rig) return;

                    stage.addEventListener('mousemove', (e) => {
                        const rect = stage.getBoundingClientRect();
                        const x = (e.clientX - rect.left) / rect.width - 0.5;
                        const y = (e.clientY - rect.top) / rect.height - 0.5;
                        rig.style.transform = `rotateY(${(x * 26).toFixed(2)}deg) rotateX(${(-y * 20).toFixed(2)}deg) scale(1.03)`;
                    });

                    stage.addEventListener('mouseleave', () => {
                        rig.style.transform = 'rotateY(0deg) rotateX(0deg) scale(1)';
                    });
                })();
            </script>
        </div>
    </div>

    <!-- About Section (Scroll Target) -->
    <section id="about" class="py-20 px-8 bg-white">
        <div class="max-w-4xl mx-auto text-center">
            <h2 class="text-4xl lg:text-5xl font-bold text-gray-900 mb-8">About EEC Learning</h2>
            <p class="text-lg lg:text-xl text-gray-700 leading-relaxed">
                <strong>EEC Learning Management System</strong> is a powerful, intuitive platform built for modern education.
                From course management and student tracking to interactive quizzes and progress analytics — we provide everything institutions need to deliver exceptional learning experiences.
            </p>
            <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-8 text-left">
                <div class="bg-brand-50 p-6 rounded-2xl">
                    <h3 class="text-xl font-semibold text-brand-700">For Teachers</h3>
                    <p class="mt-3 text-gray-700">Create courses, assign tasks, track progress, and engage students seamlessly.</p>
                </div>
                <div class="bg-brand-50 p-6 rounded-2xl">
                    <h3 class="text-xl font-semibold text-brand-700">For Students</h3>
                    <p class="mt-3 text-gray-700">Access lessons, submit assignments, view grades, and learn at your own pace.</p>
                </div>
                <div class="bg-brand-50 p-6 rounded-2xl">
                    <h3 class="text-xl font-semibold text-brand-700">For Admins</h3>
                    <p class="mt-3 text-gray-700">Manage users, generate reports, and ensure smooth operations across the board.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-10 text-center">
        <p class="text-lg">&copy; {{ date('Y') }} EEC Learning Management System. All rights reserved.</p>
        <p class="mt-2 text-gray-400">Built with Laravel & Love</p>
    </footer>

</body>
</html>