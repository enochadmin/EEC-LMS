@props(['paginator'])

@if ($paginator->hasPages())
    @php
        // Keep the other cards' page numbers in the link so paging one list
        // does not silently reset the others.
        $paginator->appends(request()->query());
    @endphp

    <div {{ $attributes->merge(['class' => 'flex items-center justify-between gap-4 border-t border-gray-100 px-5 py-3 sm:px-6']) }}>
        <p class="text-theme-xs text-gray-500">
            {{ trans_choice(':count result|:count results', $paginator->total(), ['count' => $paginator->total()]) }}
            · {{ __('page :page of :last', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}
        </p>

        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="cursor-not-allowed rounded-lg border border-gray-200 px-3 py-1.5 text-theme-xs font-medium text-gray-400">{{ __('Previous') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="rounded-lg border border-gray-300 px-3 py-1.5 text-theme-xs font-medium text-gray-700 transition hover:bg-gray-50">{{ __('Previous') }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="rounded-lg border border-gray-300 px-3 py-1.5 text-theme-xs font-medium text-gray-700 transition hover:bg-gray-50">{{ __('Next') }}</a>
            @else
                <span class="cursor-not-allowed rounded-lg border border-gray-200 px-3 py-1.5 text-theme-xs font-medium text-gray-400">{{ __('Next') }}</span>
            @endif
        </div>
    </div>
@endif