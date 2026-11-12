@props(['title', 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3 px-5 pt-5 sm:flex-row sm:items-start sm:justify-between sm:px-6 sm:pt-6']) }}>
    <div class="min-w-0">
        <h2 class="text-lg font-semibold text-gray-800">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-1 text-theme-sm text-gray-500">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>