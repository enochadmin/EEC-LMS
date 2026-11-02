@props(['text'])

<span class="group relative inline-flex align-middle">
    <button type="button" aria-label="{{ __('Field information') }}" title="{{ $text }}"
        class="inline-flex h-5 w-5 items-center justify-center rounded-full border border-gray-300 bg-white text-[11px] font-semibold text-gray-500 transition hover:border-indigo-400 hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500">
        ?
    </button>
    <span role="tooltip" class="pointer-events-none absolute left-1/2 top-full z-30 mt-2 hidden w-64 -translate-x-1/2 rounded-lg bg-gray-900 px-3 py-2 text-xs font-normal leading-relaxed text-white shadow-lg group-hover:block group-focus-within:block">
        {{ $text }}
    </span>
</span>
