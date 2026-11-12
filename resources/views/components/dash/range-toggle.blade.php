@props(['chart'])

<div x-data="{ range: 12 }" class="inline-flex w-fit items-center gap-0.5 self-start rounded-lg bg-gray-100 p-0.5">
    <button type="button"
            @click="range = 6; window['range_{{ $chart }}'](6)"
            :class="range === 6 ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-500 hover:text-gray-900'"
            class="rounded-md px-3 py-2 text-theme-sm font-medium transition">
        {{ __('6M') }}
    </button>
    <button type="button"
            @click="range = 12; window['range_{{ $chart }}'](12)"
            :class="range === 12 ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-500 hover:text-gray-900'"
            class="rounded-md px-3 py-2 text-theme-sm font-medium transition">
        {{ __('12M') }}
    </button>
</div>