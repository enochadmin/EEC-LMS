@props([
    'label',
    'value',
    'footnote' => null,
    'href' => null,
    'trend' => null,
    'badge' => null,
    'badgeTone' => 'success',
])

@php
    // A metric either reports movement (a trend pill with an arrow) or a
    // verdict (a badge such as "On target"). Both use the same pill shape so
    // every dashboard reads the same.
    $direction = $trend['direction'] ?? 'flat';
    $trendTone = match ($direction) {
        'up' => 'bg-success-50 text-success-600',
        'down' => 'bg-error-50 text-error-600',
        default => 'bg-gray-100 text-gray-600',
    };

    $badgeToneClass = match ($badgeTone) {
        'warning' => 'bg-warning-50 text-warning-600',
        'error' => 'bg-error-50 text-error-600',
        'neutral' => 'bg-gray-100 text-gray-600',
        default => 'bg-success-50 text-success-600',
    };

    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'block rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs transition md:p-6' . ($href ? ' hover:-translate-y-0.5 hover:shadow-theme-sm' : '')]) }}
>
    <div class="flex items-start justify-between gap-3">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-800">
            {{ $icon ?? '' }}
        </div>

        @if ($trend)
            <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-0.5 text-theme-sm font-medium {{ $trendTone }}">
                @if ($direction === 'down')
                    <svg class="h-3 w-3 fill-current" viewBox="0 0 12 12" aria-hidden="true"><path d="M5.31 10.38a.75.75 0 001.13 0l3-3a.75.75 0 10-1.06-1.06L6.62 8.07V1.88a.75.75 0 00-1.5 0v6.19L3.4 6.35A.75.75 0 002.35 7.4l2.96 2.98z" /></svg>
                @elseif ($direction === 'up')
                    <svg class="h-3 w-3 fill-current" viewBox="0 0 12 12" aria-hidden="true"><path d="M6.69 1.62a.75.75 0 00-1.13 0l-3 3a.75.75 0 001.06 1.06L5.38 3.93v6.2a.75.75 0 001.5 0V3.93l1.72 1.72a.75.75 0 001.06-1.06l-2.97-2.97z" /></svg>
                @endif
                {{ $trend['label'] }}
            </span>
        @elseif ($badge)
            <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-theme-sm font-medium {{ $badgeToneClass }}">
                {{ $badge }}
            </span>
        @endif
    </div>

    <div class="mt-5 min-w-0">
        <p class="text-theme-sm text-gray-500">{{ $label }}</p>
        <p class="mt-1 text-3xl font-bold tracking-tight text-gray-800">{{ $value }}</p>
    </div>

    @if ($footnote)
        <p class="mt-2 text-theme-xs text-gray-500">{{ $footnote }}</p>
    @endif
</{{ $tag }}>