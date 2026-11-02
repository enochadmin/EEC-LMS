@props([
    'documents',
    'title' => null,
])

@php
    $items = collect($documents)->filter(fn ($document) => filled($document->url()))->values();
@endphp

@if ($items->isNotEmpty())
    <div class="space-y-3">
        <div class="flex items-baseline justify-between gap-3">
            <h3 class="text-lg font-semibold text-gray-900">{{ $title ?? __('Documents') }}</h3>
            <span class="text-xs text-gray-500">{{ trans_choice(':count file|:count files', $items->count(), ['count' => $items->count()]) }}</span>
        </div>

        <ul class="space-y-2">
            @foreach ($items as $index => $document)
                <li class="border border-gray-200 rounded-md bg-gray-50">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="flex items-center justify-center w-8 h-8 rounded-md bg-white border border-gray-200 text-xs font-bold text-red-600 shrink-0">
                                {{ strtoupper($document->extension() ?: 'DOC') }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900 truncate">{{ $document->displayTitle() }}</p>
                                <p class="text-xs text-gray-500">
                                    {{ __('Document :number', ['number' => $index + 1]) }}
                                    @if ($document->humanSize())
                                        &bull; {{ $document->humanSize() }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ $document->url() }}" target="_blank"
                               class="inline-flex items-center px-3 py-1.5 bg-indigo-600 text-white text-xs font-medium rounded-md hover:bg-indigo-500">
                                {{ $document->isPdf() ? __('View PDF') : __('Open') }}
                            </a>
                            <a href="{{ $document->url() }}" download
                               class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-300 text-gray-700 text-xs font-medium rounded-md hover:bg-gray-50">
                                {{ __('Download') }}
                            </a>
                        </div>
                    </div>

                    @if ($document->isPdf())
                        <details class="border-t border-gray-200 px-3 py-2">
                            <summary class="cursor-pointer text-xs text-indigo-600 hover:text-indigo-800">
                                {{ __('Preview this document here') }}
                            </summary>
                            <iframe src="{{ $document->url() }}"
                                    class="mt-3 w-full h-[560px] rounded-md border border-gray-200 bg-white"
                                    title="{{ $document->displayTitle() }}"></iframe>
                        </details>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
