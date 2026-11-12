@php
    $pct = fn ($value) => rtrim(rtrim(number_format((float) $value, 1), '0'), '.');
    $toneStyles = [
        'warning' => ['border-warning-200 bg-warning-50 text-warning-800', 'text-warning-600'],
        'tip' => ['border-brand-200 bg-brand-25 text-brand-800', 'text-brand-600'],
        'good' => ['border-success-200 bg-success-50 text-success-800', 'text-success-600'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Quizzes') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto w-full max-w-[1500px] space-y-4 px-4 sm:px-6 md:space-y-6 lg:px-8">

            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-600">{{ __('Assessment') }}</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-800">{{ __('Quizzes by lesson') }}</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ __('Each course, its lessons, and how the quizzes on them are performing.') }}
                    </p>
                </div>

                @can('manage quizzes')
                    <a href="{{ route('quizzes.create') }}"
                       class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        {{ __('New quiz') }}
                    </a>
                @endcan
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-theme-sm text-success-700">{{ session('status') }}</div>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
                <x-dash.metric :label="__('Quizzes')" :value="number_format($stats['quizzes'])" :footnote="__('Across the courses you manage')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M8.2 9a3.8 3.8 0 117.6 0c0 2.5-3.8 2.9-3.8 5.2M12 17.5h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric :label="__('Questions')" :value="number_format($stats['questions'])" :footnote="__('Total questions written')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric :label="__('Attempts')" :value="number_format($stats['attempts'])" :footnote="__('Submitted attempts')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 17l5-5 4 4 8-8M15 8h6v6" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric
                    :label="__('Pass rate')"
                    :value="$pct($stats['pass_rate']) . '%'"
                    :badge="$stats['pass_rate'] >= 75 ? __('Healthy') : __('Needs a look')"
                    :badge-tone="$stats['pass_rate'] >= 75 ? 'success' : 'warning'"
                    :footnote="__('Across every attempt')"
                >
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12.75l2.25 2.25L15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>
            </div>

            <form method="GET" action="{{ route('quizzes.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative w-full sm:max-w-md">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
                        </svg>
                    </span>
                    <input type="search" name="search" value="{{ $search }}"
                           placeholder="{{ __('Search quizzes or courses…') }}"
                           class="w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-10 pr-3 text-theme-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20" />
                </div>
                <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700">{{ __('Search') }}</button>
                @if($search !== '')
                    <a href="{{ route('quizzes.index') }}" class="text-theme-sm font-medium text-gray-500 hover:text-gray-800">{{ __('Clear') }}</a>
                @endif
            </form>
            @forelse($courses as $course)
                @php $module = $course['module']; @endphp

                <x-dash.card class="overflow-hidden">
                    <div class="flex flex-col gap-3 px-5 pt-5 sm:flex-row sm:items-start sm:justify-between sm:px-6 sm:pt-6">
                        <div class="min-w-0">
                            <h2 class="truncate text-lg font-semibold text-gray-800">{{ $module->title ?? __('Course removed') }}</h2>
                            <p class="mt-1 text-theme-sm text-gray-500">
                                {{ $module->category->name ?? __('Uncategorised') }}
                                · {{ trans_choice(':count quiz|:count quizzes', $course['quizzes'], ['count' => $course['quizzes']]) }}
                                · {{ trans_choice(':count question|:count questions', $course['questions'], ['count' => $course['questions']]) }}
                                · {{ trans_choice(':count attempt|:count attempts', $course['attempts'], ['count' => $course['attempts']]) }}
                            </p>
                        </div>

                        @if($module)
                            <a href="{{ route('modules.show', $module) }}"
                               class="shrink-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                                {{ __('Open course') }}
                            </a>
                        @endif
                    </div>

                    @foreach($course['lessons'] as $group)
                        <div class="mt-3 border-t border-gray-100 px-5 pb-1 pt-3 sm:px-6">
                            <div class="flex items-center gap-2">
                                @if($group['lesson'])
                                    <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-md bg-gray-100 px-1.5 text-theme-xs font-semibold text-gray-700">
                                        {{ $group['lesson']->order }}
                                    </span>
                                    <p class="truncate text-theme-sm font-semibold text-gray-700">{{ $group['lesson']->title }}</p>
                                @else
                                    <span class="inline-flex h-6 items-center rounded-md bg-gray-100 px-2 text-theme-xs font-semibold text-gray-600">
                                        {{ __('Course level') }}
                                    </span>
                                    <p class="text-theme-sm font-semibold text-gray-700">{{ __('Not attached to a lesson') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="divide-y divide-gray-100">
                            @foreach($group['rows'] as $row)
                                @php
                                    $quiz = $row['quiz'];
                                    $advice = $row['advice'];
                                    $tone = $toneStyles[$advice['tone']] ?? $toneStyles['tip'];
                                    $passWidth = $row['attempts'] > 0 ? ($row['passed'] / $row['attempts']) * 100 : 0;
                                @endphp

                                <div class="px-5 py-4 sm:px-6">
                                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="text-theme-sm font-medium text-gray-800">{{ $quiz->title }}</p>
                                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-theme-xs font-medium text-gray-600">{{ __('Pass :mark%', ['mark' => $quiz->passing_score]) }}</span>
                                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-theme-xs font-medium text-gray-600">{{ trans_choice(':count question|:count questions', $quiz->questions_count, ['count' => $quiz->questions_count]) }}</span>
                                            </div>

                                            @if($row['attempts'] > 0)
                                                <div class="mt-2 flex items-center gap-3">
                                                    <div class="flex h-2 w-full max-w-[240px] overflow-hidden rounded-sm bg-gray-100">
                                                        <div class="h-full bg-success-500" style="width: {{ $passWidth }}%"></div>
                                                        <div class="h-full bg-error-400" style="width: {{ 100 - $passWidth }}%"></div>
                                                    </div>
                                                    <p class="whitespace-nowrap text-theme-xs text-gray-500">
                                                        <span class="font-medium text-success-600">{{ $row['passed'] }} {{ __('passed') }}</span>
                                                        ·
                                                        <span class="font-medium text-error-600">{{ $row['failed'] }} {{ __('failed') }}</span>
                                                        @if($row['average'] !== null)
                                                            · {{ __('avg :score%', ['score' => $pct($row['average'])]) }}
                                                        @endif
                                                    </p>
                                                </div>
                                            @else
                                                <p class="mt-2 text-theme-xs text-gray-500">{{ __('No attempts yet') }}</p>
                                            @endif

                                            <div class="mt-2 flex items-start gap-2 rounded-lg border px-3 py-2 {{ $tone[0] }}">
                                                <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 {{ $tone[1] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <p class="text-theme-xs leading-relaxed">{{ $advice['text'] }}</p>
                                            </div>
                                        </div>

                                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                                            <div class="mr-2 hidden text-right sm:block">
                                                <p class="text-lg font-semibold text-gray-800">{{ $row['takers'] }}</p>
                                                <p class="text-theme-xs text-gray-500">{{ __('takers') }}</p>
                                            </div>
                                            <a href="{{ route('quizzes.results', $quiz) }}"
                                               class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-theme-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                                {{ __('Results') }}
                                            </a>
                                            @can('manage quizzes')
                                                <a href="{{ route('quizzes.edit', $quiz) }}"
                                                   class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-theme-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                                    {{ __('Edit') }}
                                                </a>
                                                <form action="{{ route('quizzes.destroy', $quiz) }}" method="POST" class="inline"
                                                      onsubmit="return confirm('{{ __('Delete this quiz?') }}');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-lg border border-error-200 px-2.5 py-1.5 text-theme-xs font-medium text-error-600 transition hover:bg-error-50">
                                                        {{ __('Delete') }}
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </x-dash.card>
            @empty
                <x-dash.card>
                    <div class="px-6 py-16 text-center">
                        <p class="text-theme-sm font-semibold text-gray-800">{{ $search !== '' ? __('No quizzes match your search') : __('No quizzes yet') }}</p>
                        <p class="mt-1 text-theme-sm text-gray-500">
                            {{ $search !== '' ? __('Try another title or course name.') : __('Create a quiz on a lesson so completion can be proven.') }}
                        </p>
                        @can('manage quizzes')
                            <a href="{{ route('quizzes.create') }}" class="mt-4 inline-block text-theme-sm font-medium text-brand-600 hover:text-brand-700">{{ __('Create a quiz') }}</a>
                        @endcan
                    </div>
                </x-dash.card>
            @endforelse
        </div>
    </div>
</x-app-layout>
