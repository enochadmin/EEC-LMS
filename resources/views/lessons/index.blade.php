@php
    $pct = fn ($value) => rtrim(rtrim(number_format((float) $value, 1), '0'), '.');
    $statusStyles = [
        'published' => 'bg-success-50 text-success-600',
        'draft' => 'bg-gray-100 text-gray-600',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Lessons') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto w-full max-w-[1600px] space-y-4 px-4 sm:px-6 md:space-y-6 lg:px-8">

            {{-- Heading ---------------------------------------------------- --}}
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-600">{{ __('Course content') }}</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-800">{{ __('Lessons by course') }}</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ __('Every lesson grouped under the course it belongs to, in teaching order.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('modules.index') }}"
                       class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                        {{ __('Manage courses') }}
                    </a>
                    @can('manage lessons')
                        <a href="{{ route('lessons.create') }}"
                           class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            {{ __('New lesson') }}
                        </a>
                    @endcan
                </div>
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-theme-sm text-success-700">{{ session('status') }}</div>
            @endif

            {{-- Totals ----------------------------------------------------- --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
                <x-dash.metric :label="__('Courses')" :value="number_format($stats['courses'])" :footnote="__('Courses with at least one lesson')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5S19.8 5.5 21 6.25v13C19.8 18.5 18.2 18 16.5 18s-3.3.5-4.5 1.25" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric :label="__('Lessons')" :value="number_format($stats['lessons'])" :footnote="__(':editable you can edit', ['editable' => number_format($stats['editable'])])">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.6a1 1 0 01.7.3l5.4 5.4a1 1 0 01.3.7V19a2 2 0 01-2 2z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric :label="__('Learning time')" :value="number_format($stats['minutes']) . ' ' . __('min')" :footnote="__('Sum of the estimated lesson lengths')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric :label="__('Quizzes')" :value="number_format($stats['quizzes'])" :footnote="__('Attached to these lessons')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M8.2 9a3.8 3.8 0 117.6 0c0 2.5-3.8 2.9-3.8 5.2M12 17.5h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>
            </div>

            {{-- Search ----------------------------------------------------- --}}
            <form method="GET" action="{{ route('lessons.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative w-full sm:max-w-md">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
                        </svg>
                    </span>
                    <input type="search" name="search" value="{{ $search }}"
                           placeholder="{{ __('Search lessons or courses…') }}"
                           class="w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-10 pr-3 text-theme-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20" />
                </div>
                <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700">
                    {{ __('Search') }}
                </button>
                @if($search !== '')
                    <a href="{{ route('lessons.index') }}" class="text-theme-sm font-medium text-gray-500 hover:text-gray-800">{{ __('Clear') }}</a>
                @endif
            </form>
            {{-- Grouped courses -------------------------------------------- --}}
            @forelse($courses as $course)
                @php
                    $module = $course['module'];
                    $moduleStatus = $statusStyles[$module->status] ?? 'bg-gray-100 text-gray-600';
                @endphp

                <x-dash.card class="overflow-hidden">
                    <div class="flex flex-col gap-4 px-5 pt-5 sm:flex-row sm:items-start sm:justify-between sm:px-6 sm:pt-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="truncate text-lg font-semibold text-gray-800">{{ $module->title }}</h2>
                                <span class="inline-flex rounded-full px-2 py-0.5 text-theme-xs font-medium {{ $moduleStatus }}">{{ ucfirst($module->status) }}</span>
                            </div>
                            <p class="mt-1 text-theme-sm text-gray-500">
                                {{ $module->category->name ?? __('Uncategorised') }}
                                · {{ trans_choice(':count lesson|:count lessons', $course['lessons']->count(), ['count' => $course['lessons']->count()]) }}
                                · {{ __(':minutes min', ['minutes' => number_format($course['minutes'])]) }}
                                @if($course['quizzes'] > 0)
                                    · {{ trans_choice(':count quiz|:count quizzes', $course['quizzes'], ['count' => $course['quizzes']]) }}
                                @endif
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            @if($course['editable'] < $course['lessons']->count())
                                <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 text-theme-xs font-medium text-gray-600">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                    {{ __(':count read-only', ['count' => $course['lessons']->count() - $course['editable']]) }}
                                </span>
                            @endif

                            <a href="{{ route('modules.show', $module) }}"
                               class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                                {{ __('Open course') }}
                            </a>

                            @can('manage lessons')
                                <a href="{{ route('lessons.create', ['module_id' => $module->id]) }}"
                                   class="rounded-lg bg-brand-600 px-3 py-2 text-theme-sm font-medium text-white transition hover:bg-brand-700">
                                    {{ __('Add lesson') }}
                                </a>
                            @endcan
                        </div>
                    </div>

                    <div class="custom-scrollbar mt-4 max-w-full overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="border-t border-gray-100">
                                    <th class="w-14 px-5 py-3 text-left sm:px-6"><span class="font-medium text-theme-xs text-gray-500">{{ __('#') }}</span></th>
                                    <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Lesson') }}</span></th>
                                    <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Quizzes') }}</span></th>
                                    <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Length') }}</span></th>
                                    <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Author') }}</span></th>
                                    <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Updated') }}</span></th>
                                    <th class="px-5 py-3 text-right sm:px-6"><span class="font-medium text-theme-xs text-gray-500">{{ __('Actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($course['lessons'] as $lesson)
                                    @php $canEdit = $lesson->canBeEditedBy(auth()->user()); @endphp
                                    <tr class="border-t border-gray-100 transition hover:bg-gray-50">
                                        <td class="px-5 py-3 sm:px-6">
                                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-gray-100 text-theme-xs font-semibold text-gray-700">
                                                {{ $lesson->order }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-3">
                                            <a href="{{ route('modules.lessons.show', [$module, $lesson]) }}" class="block min-w-0">
                                                <p class="truncate text-theme-sm font-medium text-gray-800">{{ $lesson->title }}</p>
                                                <span class="text-theme-xs text-gray-500">
                                                    {{ \Illuminate\Support\Str::limit(strip_tags((string) $lesson->content) ?: __('No text content'), 70) }}
                                                </span>
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3">
                                            @if($lesson->quizzes_count > 0)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-theme-xs font-medium text-brand-700">
                                                    {{ $lesson->quizzes_count }}
                                                </span>
                                            @else
                                                <span class="text-theme-xs text-gray-400">—</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-theme-sm text-gray-500">
                                            {{ $lesson->estimated_minutes ? $lesson->estimated_minutes . ' min' : '—' }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-theme-sm text-gray-500">
                                            {{ $lesson->creator?->name ?? $module->creator?->name ?? __('Unknown') }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-theme-sm text-gray-500">
                                            {{ $lesson->updated_at?->format('j M Y') }}
                                        </td>
                                        <td class="px-5 py-3 text-right sm:px-6">
                                            <div class="flex items-center justify-end gap-2">
                                                <a href="{{ route('modules.lessons.show', [$module, $lesson]) }}"
                                                   class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-theme-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                                    {{ __('View') }}
                                                </a>

                                                @if($canEdit)
                                                    <a href="{{ route('lessons.edit', $lesson) }}"
                                                       class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-theme-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                                        {{ __('Edit') }}
                                                    </a>
                                                    <form action="{{ route('lessons.destroy', $lesson) }}" method="POST" class="inline"
                                                          onsubmit="return confirm('{{ __('Delete this lesson?') }}');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="rounded-lg border border-error-200 px-2.5 py-1.5 text-theme-xs font-medium text-error-600 transition hover:bg-error-50">
                                                            {{ __('Delete') }}
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-2.5 py-1.5 text-theme-xs font-medium text-gray-500" title="{{ __('Only the author or an administrator can edit this lesson') }}">
                                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                        </svg>
                                                        {{ __('Read-only') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-dash.card>
            @empty
                <x-dash.card>
                    <div class="px-6 py-16 text-center">
                        <p class="text-theme-sm font-medium text-gray-800">
                            {{ $search !== '' ? __('No lessons match your search') : __('No lessons yet') }}
                        </p>
                        <p class="mt-1 text-theme-sm text-gray-500">
                            {{ $search !== '' ? __('Try another term, or clear the search.') : __('Create a course first, then add lessons to it.') }}
                        </p>
                        @if($search !== '')
                            <a href="{{ route('lessons.index') }}" class="mt-4 inline-block text-theme-sm font-medium text-brand-600 hover:text-brand-700">{{ __('Clear search') }}</a>
                        @endif
                    </div>
                </x-dash.card>
            @endforelse
        </div>
    </div>
</x-app-layout>
