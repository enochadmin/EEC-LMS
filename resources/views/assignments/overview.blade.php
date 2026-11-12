@php
    $pct = fn ($value) => rtrim(rtrim(number_format((float) $value, 1), '0'), '.');
    $stateStyles = [
        'completed' => ['bg-success-50 text-success-600', __('Completed')],
        'in_progress' => ['bg-brand-50 text-brand-700', __('In progress')],
        'not_started' => ['bg-gray-100 text-gray-600', __('Not started')],
        'overdue' => ['bg-error-50 text-error-600', __('Overdue')],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Assigned learners') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto w-full max-w-[1600px] space-y-4 px-4 sm:px-6 md:space-y-6 lg:px-8">

            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-600">{{ __('Assignment') }}</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-800">{{ __('Who is in which course') }}</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ __('Every learner enrolled in the courses you manage, grouped by course with their progress.') }}
                    </p>
                </div>

                <a href="{{ route('modules.index') }}"
                   class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                    {{ __('Manage courses') }}
                </a>
            </div>

            @if(session('status'))
                <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-theme-sm text-success-700">{{ session('status') }}</div>
            @endif
            @if(session('error'))
                <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-theme-sm text-error-700">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
                <x-dash.metric :label="__('Courses with learners')" :value="number_format($summary['courses'])" :footnote="__('Courses you manage')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5S19.8 5.5 21 6.25v13C19.8 18.5 18.2 18 16.5 18s-3.3.5-4.5 1.25" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric :label="__('Learners')" :value="number_format($summary['learners'])" :footnote="__(':count enrolments in total', ['count' => number_format($summary['enrolments'])])">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M17 20h5v-1a4 4 0 00-3-3.87M9 20H4v-1a4 4 0 013-3.87m6-4.13a3 3 0 100-6 3 3 0 000 6z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric :label="__('Completed')" :value="number_format($summary['completed'])" :footnote="__('Learners who finished a course')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12.75l2.25 2.25L15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric
                    :label="__('Overdue')"
                    :value="number_format($summary['overdue'])"
                    :badge="$summary['overdue'] > 0 ? __('Needs chasing') : __('On track')"
                    :badge-tone="$summary['overdue'] > 0 ? 'error' : 'success'"
                    :footnote="__('Past their due date')"
                >
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h16.9a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>
            </div>

            <form method="GET" action="{{ route('assignments.overview') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative w-full sm:max-w-md">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
                        </svg>
                    </span>
                    <input type="search" name="q" value="{{ $search }}"
                           placeholder="{{ __('Search a course, learner or email…') }}"
                           class="w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-10 pr-3 text-theme-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20" />
                </div>
                <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700">{{ __('Search') }}</button>
                @if($search !== '')
                    <a href="{{ route('assignments.overview') }}" class="text-theme-sm font-medium text-gray-500 hover:text-gray-800">{{ __('Clear') }}</a>
                @endif
                <span class="ml-auto text-theme-sm text-gray-500">{{ __('Average progress :value%', ['value' => $pct($summary['average'])]) }}</span>
            </form>

            @forelse($courses as $course)
                @php $module = $course['module']; $stats = $course['stats']; @endphp

                <x-dash.card class="overflow-hidden">
                    <div class="flex flex-col gap-4 px-5 pt-5 sm:flex-row sm:items-start sm:justify-between sm:px-6 sm:pt-6">
                        <div class="min-w-0">
                            <h2 class="truncate text-lg font-semibold text-gray-800">{{ $module->title }}</h2>
                            <p class="mt-1 text-theme-sm text-gray-500">
                                {{ $module->category->name ?? __('Uncategorised') }}
                                · {{ trans_choice(':count learner assigned|:count learners assigned', $stats['total'], ['count' => $stats['total']]) }}
                                · {{ __('average :value%', ['value' => $pct($stats['average'])]) }}
                            </p>

                            <div class="mt-3 flex flex-wrap items-center gap-2 text-theme-xs">
                                <span class="inline-flex items-center gap-1 rounded-full bg-success-50 px-2 py-0.5 font-medium text-success-600">
                                    {{ __(':count completed', ['count' => $stats['completed']]) }}
                                </span>
                                <span class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 font-medium text-brand-700">
                                    {{ __(':count in progress', ['count' => $stats['in_progress']]) }}
                                </span>
                                <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-0.5 font-medium text-gray-600">
                                    {{ __(':count not started', ['count' => $stats['not_started']]) }}
                                </span>
                                @if($stats['overdue'] > 0)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-error-50 px-2 py-0.5 font-medium text-error-600">
                                        {{ __(':count overdue', ['count' => $stats['overdue']]) }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <a href="{{ route('modules.evaluations', $module) }}"
                               class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                                {{ __('Evaluations') }}
                            </a>
                            <a href="{{ route('modules.assign.index', $module) }}"
                               class="rounded-lg bg-brand-600 px-3 py-2 text-theme-sm font-medium text-white transition hover:bg-brand-700">
                                {{ __('Assign learners') }}
                            </a>
                        </div>
                    </div>

                    <div class="custom-scrollbar mt-4 max-w-full overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="border-t border-gray-100">
                                    <th class="px-5 py-3 text-left sm:px-6"><span class="font-medium text-theme-xs text-gray-500">{{ __('Learner') }}</span></th>
                                    <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Progress') }}</span></th>
                                    <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Assigned by') }}</span></th>
                                    <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Due') }}</span></th>
                                    <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Last active') }}</span></th>
                                    <th class="px-5 py-3 text-right sm:px-6"><span class="font-medium text-theme-xs text-gray-500">{{ __('Status') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($course['learners'] as $row)
                                    @php $state = $stateStyles[$row['state']] ?? $stateStyles['not_started']; @endphp
                                    <tr class="border-t border-gray-100 transition hover:bg-gray-50">
                                        <td class="px-5 py-3 sm:px-6">
                                            <div class="flex items-center gap-3">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-theme-xs font-semibold text-brand-700">
                                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($row['user']->name ?? '?', 0, 2)) }}
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate text-theme-sm font-medium text-gray-800">{{ $row['user']->name ?? __('Removed user') }}</p>
                                                    <p class="truncate text-theme-xs text-gray-500">{{ $row['user']->department?->name ?? $row['user']->email }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3">
                                            <div class="flex items-center gap-3">
                                                <div class="h-2 w-full max-w-[110px] rounded-sm bg-gray-100">
                                                    <div class="h-full rounded-sm {{ $row['percentage'] >= 100 ? 'bg-success-500' : 'bg-brand-500' }}" style="width: {{ max(2, min(100, $row['percentage'])) }}%"></div>
                                                </div>
                                                <span class="text-theme-sm font-medium text-gray-800">{{ $pct($row['percentage']) }}%</span>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-theme-sm text-gray-500">{{ $row['assignment']->assigner?->name ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-theme-sm text-gray-500">
                                            {{ $row['assignment']->due_date?->format('j M Y') ?? __('No date') }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3 text-theme-sm text-gray-500">
                                            {{ $row['last_accessed_at']?->diffForHumans() ?? __('Never') }}
                                        </td>
                                        <td class="px-5 py-3 text-right sm:px-6">
                                            <a href="{{ route('modules.user-evaluation', [$module, $row['user']]) }}"
                                               class="inline-flex rounded-full px-2.5 py-1 text-theme-xs font-medium {{ $state[0] }}">{{ $state[1] }}</a>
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
                        <p class="text-theme-sm font-semibold text-gray-800">{{ $search !== '' ? __('No matches') : __('No learners assigned yet') }}</p>
                        <p class="mt-1 text-theme-sm text-gray-500">
                            {{ $search !== '' ? __('Try another course, learner or email.') : __('Open a course from Modules and assign learners to see them grouped here.') }}
                        </p>
                        <a href="{{ route('modules.index') }}" class="mt-4 inline-block text-theme-sm font-medium text-brand-600 hover:text-brand-700">{{ __('Go to courses') }}</a>
                    </div>
                </x-dash.card>
            @endforelse
        </div>
    </div>
</x-app-layout>
