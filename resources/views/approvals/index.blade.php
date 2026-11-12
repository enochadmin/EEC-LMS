{{--
    One review screen for all four approval queues (enrolment, module
    completion, lesson completion, retake). Each controller maps its rows into
    the same shape, so the approve/reject/history behaviour is identical
    everywhere.
--}}
@php
    $tabs = [
        'pending' => __('Pending'),
        'approved' => __('Approved'),
        'rejected' => __('Rejected'),
    ];

    $statusStyles = [
        'pending' => ['bg-warning-50 text-warning-700', __('Pending')],
        'approved' => ['bg-success-50 text-success-600', __('Approved')],
        'rejected' => ['bg-error-50 text-error-600', __('Rejected')],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $pageTitle }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto w-full max-w-[1400px] space-y-4 px-4 sm:px-6 md:space-y-6 lg:px-8">

            {{-- Heading ---------------------------------------------------- --}}
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-600">{{ $eyebrow ?? __('Approvals') }}</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-800">{{ $pageTitle }}</h1>
                    <p class="mt-1 text-sm text-gray-500">{{ $pageSubtitle }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-theme-sm font-medium text-gray-600 shadow-theme-xs">
                        <span class="h-2 w-2 rounded-full bg-warning-500"></span>
                        {{ trans_choice(':count waiting|:count waiting', $counts['pending'], ['count' => $counts['pending']]) }}
                    </span>
                    <a href="{{ $allQueuesUrl ?? '#' }}"
                       class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800 {{ empty($allQueuesUrl) ? 'hidden' : '' }}">
                        {{ __('All queues') }}
                    </a>
                </div>
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-theme-sm text-success-700">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-theme-sm text-error-700">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-theme-sm text-error-700">
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- Counts ----------------------------------------------------- --}}
            <div class="grid grid-cols-2 gap-4 md:gap-6 xl:grid-cols-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-theme-sm text-gray-500">{{ __('Waiting') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-800">{{ number_format($counts['pending']) }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-theme-sm text-gray-500">{{ __('Approved') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-800">{{ number_format($counts['approved']) }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-theme-sm text-gray-500">{{ __('Rejected') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-800">{{ number_format($counts['rejected']) }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-theme-sm text-gray-500">{{ __('Decided this week') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-800">{{ number_format($counts['this_week']) }}</p>
                </div>
            </div>

            {{-- Tabs + search ---------------------------------------------- --}}
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs">
                <div class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex gap-1 overflow-x-auto">
                        @foreach($tabs as $key => $label)
                            <a href="{{ route($routeName, array_filter(['status' => $key, 'search' => $search ?: null])) }}"
                               class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-theme-sm font-medium transition
                                      {{ $status === $key ? 'bg-brand-50 text-brand-700' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-800' }}">
                                {{ $label }}
                                <span class="rounded-full px-1.5 py-0.5 text-[11px] font-semibold {{ $status === $key ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $counts[$key] }}
                                </span>
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route($routeName) }}" class="flex items-center gap-2">
                        <input type="hidden" name="status" value="{{ $status }}">
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
                                </svg>
                            </span>
                            <input type="search" name="search" value="{{ $search }}"
                                   placeholder="{{ __('Search learner or course…') }}"
                                   class="w-full rounded-lg border border-gray-300 bg-white py-2 pl-9 pr-3 text-theme-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-64" />
                        </div>
                        <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-theme-sm font-medium text-gray-700 transition hover:bg-gray-50">{{ __('Search') }}</button>
                    </form>
                </div>

                {{-- Rows --------------------------------------------------- --}}
                <div class="divide-y divide-gray-100">
                    @forelse($items as $item)
                        @php $pill = $statusStyles[$item['status']] ?? $statusStyles['pending']; @endphp

                        <div class="px-4 py-4 sm:px-6" x-data="{ rejecting: false, approving: false }">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                {{-- Who + what --}}
                                <div class="flex min-w-0 flex-1 items-start gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-theme-xs font-semibold text-brand-700">
                                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($item['name'], 0, 2)) }}
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="truncate text-theme-sm font-semibold text-gray-800">{{ $item['name'] }}</p>
                                            <span class="inline-flex shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $pill[0] }}">{{ $pill[1] }}</span>
                                            <span class="inline-flex shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600">{{ $item['kind'] }}</span>
                                        </div>

                                        <p class="mt-1 text-theme-sm text-gray-700">
                                            @if(!empty($item['detail_url']))
                                                <a href="{{ $item['detail_url'] }}" class="font-medium text-brand-700 hover:underline">{{ $item['target'] }}</a>
                                            @else
                                                {{ $item['target'] }}
                                            @endif
                                            @if($item['source'])
                                                <span class="text-gray-400">·</span>
                                                <span class="text-gray-500">{{ $item['source'] }}</span>
                                            @endif
                                        </p>

                                        @if($item['detail'])
                                            <p class="mt-1 text-theme-xs text-gray-500">{{ $item['detail'] }}</p>
                                        @endif

                                        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-theme-xs text-gray-500">
                                            @foreach($item['meta'] as $meta)
                                                <span><span class="text-gray-400">{{ $meta['label'] }}:</span> {{ $meta['value'] }}</span>
                                            @endforeach
                                        </div>

                                        @if($item['warning'])
                                            <p class="mt-2 inline-flex items-start gap-1.5 rounded-lg bg-warning-50 px-2.5 py-1.5 text-theme-xs font-medium text-warning-800">
                                                <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h16.9a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                                                </svg>
                                                {{ $item['warning'] }}
                                            </p>
                                        @endif

                                        {{-- History of a decided row --}}
                                        @if($item['status'] !== 'pending')
                                            <div class="mt-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2">
                                                <p class="text-theme-xs text-gray-600">
                                                    <span class="font-medium text-gray-800">{{ $item['status'] === 'approved' ? __('Approved') : __('Rejected') }}</span>
                                                    @if($item['decided_at'])
                                                        {{ __('on :date', ['date' => $item['decided_at']->format('j M Y, H:i')]) }}
                                                    @endif
                                                    @if($item['decided_by'])
                                                        {{ __('by :name', ['name' => $item['decided_by']]) }}
                                                    @endif
                                                </p>
                                                @if($item['reason'])
                                                    <p class="mt-1 text-theme-xs text-gray-600">
                                                        <span class="font-medium text-gray-700">{{ __('Reason:') }}</span> {{ $item['reason'] }}
                                                    </p>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Actions --}}
                                <div class="flex shrink-0 flex-wrap items-start gap-2">
                                    @if(!empty($item['detail_url']))
                                        <a href="{{ $item['detail_url'] }}"
                                           class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-900">
                                            {{ __('Open details') }}
                                        </a>
                                    @endif
                                    @if($item['status'] === 'pending' && $canDecide)
                                        @if($item['approve'])
                                            @if(!empty($item['approve_fields']))
                                                <button type="button" @click="approving = !approving"
                                                        class="rounded-lg bg-brand-600 px-4 py-2 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700">
                                                    {{ __('Approve') }}
                                                </button>
                                            @else
                                                <form action="{{ $item['approve']['url'] }}" method="POST"
                                                      onsubmit="return confirm('{{ __('Approve this request?') }}');">
                                                    @csrf
                                                    @method($item['approve']['method'])
                                                    <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700">
                                                        {{ __('Approve') }}
                                                    </button>
                                                </form>
                                            @endif
                                        @endif

                                        @if($item['reject'])
                                            <button type="button" @click="rejecting = !rejecting"
                                                    class="rounded-lg border border-error-300 bg-white px-4 py-2 text-theme-sm font-medium text-error-600 transition hover:bg-error-50">
                                                {{ __('Reject') }}
                                            </button>
                                        @endif
                                    @elseif($item['status'] === 'pending')
                                        <span class="rounded-lg bg-gray-100 px-3 py-2 text-theme-xs font-medium text-gray-500">{{ __('Read only') }}</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Reject panel --}}
                            @if($item['reject'])
                                <div x-show="rejecting" x-cloak class="mt-3 rounded-xl border border-error-200 bg-error-50/60 p-4">
                                    <form action="{{ $item['reject']['url'] }}" method="POST">
                                        @csrf
                                        @method($item['reject']['method'])
                                        <label for="reject-reason-{{ $loop->index }}" class="block text-theme-xs font-semibold uppercase tracking-[0.12em] text-error-700">
                                            {{ __('Reason for rejection') }}
                                        </label>
                                        <textarea id="reject-reason-{{ $loop->index }}" name="reason" rows="2" required maxlength="1000"
                                                  placeholder="{{ __('Tell the learner what to fix before trying again…') }}"
                                                  class="mt-1.5 w-full rounded-lg border border-error-200 bg-white px-3 py-2 text-theme-sm text-gray-800 focus:border-error-500 focus:outline-none focus:ring-2 focus:ring-error-500/20"></textarea>
                                        <div class="mt-2 flex items-center justify-end gap-2">
                                            <button type="button" @click="rejecting = false"
                                                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm font-medium text-gray-700 transition hover:bg-gray-50">
                                                {{ __('Cancel') }}
                                            </button>
                                            <button type="submit" class="rounded-lg bg-error-600 px-4 py-2 text-theme-sm font-medium text-white transition hover:bg-error-700">
                                                {{ __('Confirm rejection') }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif

                            {{-- Approve panel (only when extra fields are needed) --}}
                            @if($item['approve'] && !empty($item['approve_fields']))
                                <div x-show="approving" x-cloak class="mt-3 rounded-xl border border-brand-200 bg-brand-25 p-4">
                                    <form action="{{ $item['approve']['url'] }}" method="POST">
                                        @csrf
                                        @method($item['approve']['method'])
                                        @foreach($item['approve_fields'] as $field)
                                            <label class="block text-theme-xs font-semibold uppercase tracking-[0.12em] text-brand-700">{{ $field['label'] }}</label>
                                            <input type="{{ $field['type'] ?? 'text' }}" name="{{ $field['name'] }}"
                                                   class="mt-1.5 w-full max-w-xs rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm text-gray-800 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20" />
                                        @endforeach
                                        <div class="mt-2 flex items-center justify-end gap-2">
                                            <button type="button" @click="approving = false"
                                                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm font-medium text-gray-700 transition hover:bg-gray-50">
                                                {{ __('Cancel') }}
                                            </button>
                                            <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2 text-theme-sm font-medium text-white transition hover:bg-brand-700">
                                                {{ __('Confirm approval') }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="px-6 py-16 text-center">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12.75l2.25 2.25L15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <p class="mt-3 text-theme-sm font-semibold text-gray-800">{{ $emptyTitle }}</p>
                            <p class="mt-1 text-theme-sm text-gray-500">{{ $emptyHint }}</p>
                        </div>
                    @endforelse
                </div>

                <x-dash.pager :paginator="$items" />
            </div>
        </div>
    </div>
</x-app-layout>