@php
    $insights = $instructorInsights;
    $totals = $insights['totals'];
    $gauge = $analytics['gauge'];
    $series = $analytics['series'];
    $topPerformer = $insights['top_performer'];

    $pct = fn ($value) => rtrim(rtrim(number_format((float) $value, 1), '0'), '.');

    $courseTrend = $analytics['new_courses_this_month'] > 0
        ? ['label' => '+' . $analytics['new_courses_this_month'] . ' ' . __('new'), 'direction' => 'up']
        : ['label' => __('None new'), 'direction' => 'flat'];
    $learnerTrend = $analytics['new_learners_this_month'] > 0
        ? ['label' => '+' . $analytics['new_learners_this_month'] . ' ' . __('new'), 'direction' => 'up']
        : ['label' => __('None new'), 'direction' => 'flat'];

    $healthStyles = [
        'doing_well' => ['bg-success-50 text-success-600', __('Doing well')],
        'steady' => ['bg-brand-50 text-brand-700', __('Steady')],
        'attention' => ['bg-warning-50 text-warning-600', __('Needs attention')],
        'idle' => ['bg-gray-100 text-gray-600', __('No learners')],
    ];

    $toneStyles = [
        'action' => 'border-l-error-400 bg-error-50/60',
        'warning' => 'border-l-warning-400 bg-warning-50/60',
        'tip' => 'border-l-brand-300 bg-brand-25',
        'good' => 'border-l-success-400 bg-success-50/60',
    ];

    $publishedCount = $insights['courses']->filter(fn ($course) => $course['module']->status === 'published')->count();
    $onTarget = $totals['completion_rate'] >= $gauge['target'];

    $gaugeValue = (float) $gauge['rate'];
    $gaugeLength = round(M_PI * 90, 2);
    $gaugeOffset = round($gaugeLength * (1 - min(max($gaugeValue, 0), 100) / 100), 2);
@endphp

<div class="mx-auto w-full max-w-[1600px] space-y-4 md:space-y-6">

    {{-- Greeting --------------------------------------------------------- --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-600">{{ __('Teaching workspace') }}</p>
            <h1 class="mt-1 truncate text-2xl font-bold tracking-tight text-gray-800">
                {{ __('Welcome back') }}, {{ explode(' ', trim(auth()->user()->name))[0] }}
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ trans_choice(':count course under your wing|:count courses under your wing', $totals['courses'], ['count' => $totals['courses']]) }}
                · {{ trans_choice(':count learner|:count learners', $totals['learners'], ['count' => $totals['learners']]) }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-theme-sm font-medium text-gray-600 shadow-theme-xs">
                <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                {{ now()->format('D, j M Y') }}
            </span>

            @if($totals['pending_reviews'] > 0)
                <a href="{{ route('module-approvals.index') }}"
                   class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    {{ trans_choice('Review :count request|Review :count requests', $totals['pending_reviews'], ['count' => $totals['pending_reviews']]) }}
                </a>
            @endif

            <a href="{{ route('modules.create') }}"
               class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                {{ __('Create course') }}
            </a>
        </div>
    </div>

    {{-- Key metrics ------------------------------------------------------ --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
        <x-dash.metric
            :label="__('My courses')"
            :value="number_format($totals['courses'])"
            :href="route('modules.index')"
            :trend="$courseTrend"
            :footnote="__(':count published', ['count' => $publishedCount])"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5S19.8 5.5 21 6.25v13C19.8 18.5 18.2 18 16.5 18s-3.3.5-4.5 1.25" />
                </svg>
            </x-slot>
        </x-dash.metric>

        <x-dash.metric
            :label="__('Learners')"
            :value="number_format($totals['learners'])"
            :href="route('reports.index')"
            :trend="$learnerTrend"
            :footnote="__(':count completed a course', ['count' => number_format($totals['completed'])])"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M17 20h5v-1a4 4 0 00-3-3.87M9 20H4v-1a4 4 0 013-3.87m6-4.13a3 3 0 100-6 3 3 0 000 6zm6-1a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" />
                </svg>
            </x-slot>
        </x-dash.metric>

        <x-dash.metric
            :label="__('Completion rate')"
            :value="$pct($totals['completion_rate']) . '%'"
            :href="route('reports.index')"
            :badge="$onTarget ? __('On target') : __('Below target')"
            :badge-tone="$onTarget ? 'success' : 'warning'"
            :footnote="__('Target :target% across your courses', ['target' => $gauge['target']])"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 17l5-5 4 4 8-8M15 8h6v6" />
                </svg>
            </x-slot>
        </x-dash.metric>

        <x-dash.metric
            :label="__('Pending reviews')"
            :value="number_format($totals['pending_reviews'])"
            :href="route('module-approvals.index')"
            :badge="$totals['pending_reviews'] > 0 ? __('Needs action') : __('Clear')"
            :badge-tone="$totals['pending_reviews'] > 0 ? 'warning' : 'success'"
            :footnote="__('Lesson and completion requests waiting')"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </x-slot>
        </x-dash.metric>
    </div>
    {{-- Teaching activity + completion ------------------------------------ --}}
    <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-12">
        <x-dash.card class="overflow-hidden xl:col-span-7">
            <x-dash.card-head
                :title="__('Teaching activity')"
                :subtitle="__('Enrolments and lesson completions in the courses you manage.')"
            >
                <x-slot name="actions">
                    <x-dash.range-toggle chart="instructorActivityChart" />
                </x-slot>
            </x-dash.card-head>

            <div class="px-5 pb-5 sm:px-6">
                <x-dash.activity-chart id="instructorActivityChart" :series="$series" />
            </div>
        </x-dash.card>

        <x-dash.card class="xl:col-span-5">
            <div class="px-5 pb-6 pt-5 sm:px-6 sm:pt-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">{{ __('Completion target') }}</h2>
                        <p class="mt-1 text-theme-sm text-gray-500">{{ __('Share of enrolments in your courses that finished every task.') }}</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-theme-xs font-medium text-gray-600">{{ __('Target :target%', ['target' => $gauge['target']]) }}</span>
                </div>

                <div class="relative mx-auto mt-6 w-full max-w-[280px]">
                    <svg viewBox="0 0 220 130" class="w-full" role="img" aria-label="{{ __('Completion rate :rate%', ['rate' => $pct($gaugeValue)]) }}">
                        <path d="M20 110 A90 90 0 0 1 200 110" fill="none" stroke="#E4E7EC" stroke-width="16" stroke-linecap="round" />
                        <path class="dash-gauge__value" d="M20 110 A90 90 0 0 1 200 110" fill="none"
                              stroke="{{ $onTarget ? '#039855' : '#087c86' }}" stroke-width="16" stroke-linecap="round"
                              stroke-dasharray="{{ $gaugeLength }}" stroke-dashoffset="{{ $gaugeOffset }}" />
                    </svg>
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 text-center">
                        <p class="text-4xl font-bold tracking-tight text-gray-800">{{ $pct($gaugeValue) }}%</p>
                        <p class="mt-0.5 text-theme-xs text-gray-500">{{ __('of enrolments complete') }}</p>
                    </div>
                </div>

                <p class="mx-auto mt-4 max-w-[320px] text-center text-theme-sm text-gray-500">
                    @if($onTarget)
                        {{ __(':completed of :total enrolments are complete — ahead of the :target% target.', ['completed' => number_format($gauge['completed']), 'total' => number_format($gauge['total']), 'target' => $gauge['target']]) }}
                    @else
                        {{ __(':completed of :total enrolments are complete. :remaining more would reach the :target% target.', ['completed' => number_format($gauge['completed']), 'total' => number_format($gauge['total']), 'remaining' => number_format(max(0, (int) ceil($gauge['total'] * $gauge['target'] / 100) - $gauge['completed'])), 'target' => $gauge['target']]) }}
                    @endif
                </p>
            </div>

            <div class="flex items-center justify-center gap-5 border-t border-gray-100 px-6 py-4 sm:gap-8">
                <div>
                    <p class="mb-1 text-center text-theme-xs text-gray-500">{{ __('Enrolled') }}</p>
                    <p class="text-center text-base font-semibold text-gray-800 sm:text-lg">{{ number_format($gauge['total']) }}</p>
                </div>
                <div class="h-7 w-px bg-gray-200"></div>
                <div>
                    <p class="mb-1 text-center text-theme-xs text-gray-500">{{ __('In progress') }}</p>
                    <p class="text-center text-base font-semibold text-gray-800 sm:text-lg">{{ number_format($gauge['in_progress']) }}</p>
                </div>
                <div class="h-7 w-px bg-gray-200"></div>
                <div>
                    <p class="mb-1 text-center text-theme-xs text-gray-500">{{ __('Not started') }}</p>
                    <p class="text-center text-base font-semibold text-gray-800 sm:text-lg">{{ number_format($gauge['not_started']) }}</p>
                </div>
            </div>

            <div class="border-t border-gray-100 px-6 py-3 text-center text-theme-xs text-gray-500">
                <a href="{{ route('reports.index') }}" class="transition hover:text-brand-600">
                    {{ __('Certificate Issued') }}: {{ number_format($insights['certificates_issued']) }}
                    · {{ __('issued by you') }}
                </a>
            </div>
        </x-dash.card>
    </div>

    {{-- Courses + attention ----------------------------------------------- --}}
    <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-12">
        <x-dash.card class="overflow-hidden xl:col-span-7">
            <x-dash.card-head
                :title="__('Your courses')"
                :subtitle="__('Health of every course you created, advise, or enrolled into.')"
            >
                <x-slot name="actions">
                    <a href="{{ route('modules.index') }}" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                        {{ __('All courses') }}
                    </a>
                </x-slot>
            </x-dash.card-head>

            <div class="custom-scrollbar mt-4 max-w-full overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-t border-gray-100">
                            <th class="px-5 py-3 text-left sm:px-6"><span class="font-medium text-theme-xs text-gray-500">{{ __('Course') }}</span></th>
                            <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Learners') }}</span></th>
                            <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Completion') }}</span></th>
                            <th class="px-5 py-3 text-right sm:px-6"><span class="font-medium text-theme-xs text-gray-500">{{ __('Health') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($insights['courses_paginated'] as $course)
                            @php $health = $healthStyles[$course['health']] ?? [$healthStyles['idle'][0], $course['health']]; @endphp
                            <tr class="border-t border-gray-100 transition hover:bg-gray-50">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('modules.show', $course['module']) }}" class="block min-w-0">
                                        <p class="truncate text-theme-sm font-medium text-gray-800">{{ $course['module']->title }}</p>
                                        <span class="text-theme-xs text-gray-500">{{ ucfirst($course['module']->status) }} · {{ $course['module']->category->name ?? __('Uncategorised') }}</span>
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <p class="text-theme-sm text-gray-500">{{ number_format($course['learners']) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 w-full max-w-[96px] rounded-sm bg-gray-100">
                                            <div class="h-full rounded-sm bg-brand-500" style="width: {{ max(2, min(100, (float) $course['completion_rate'])) }}%"></div>
                                        </div>
                                        <span class="text-theme-sm font-medium text-gray-800">{{ $pct($course['completion_rate']) }}%</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <span class="inline-flex whitespace-nowrap rounded-full px-2 py-0.5 text-theme-xs font-medium {{ $health[0] }}">{{ $health[1] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-gray-100">
                                <td colspan="4" class="px-5 py-10 text-center text-theme-sm text-gray-500 sm:px-6">
                                    {{ __('You are not managing any courses yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-dash.pager :paginator="$insights['courses_paginated']" />
        </x-dash.card>

        <x-dash.card class="xl:col-span-5">
            <x-dash.card-head
                :title="__('Needs attention')"
                :subtitle="__('Courses with reviews waiting or learners falling behind.')"
            >
                <x-slot name="actions">
                    <span class="rounded-full bg-warning-50 px-2.5 py-1 text-theme-xs font-semibold text-warning-700">{{ $insights['attention']->count() }}</span>
                </x-slot>
            </x-dash.card-head>

            <div class="px-5 pb-4 pt-3 sm:px-6">
                @forelse($insights['attention_paginated'] as $course)
                    <div class="border-b border-gray-100 py-3 last:border-0">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-theme-sm font-medium text-gray-800">{{ $course['module']->title }}</p>
                                <p class="mt-0.5 text-theme-xs text-gray-500">{{ $course['reason'] }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-warning-50 px-2 py-0.5 text-theme-xs font-medium text-warning-600">
                                {{ $course['pending_reviews'] }}
                            </span>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            @if($course['pending_completions'] > 0)
                                <a href="{{ route('module-approvals.index') }}" class="rounded-lg bg-brand-50 px-2.5 py-1.5 text-theme-xs font-medium text-brand-700 transition hover:bg-brand-100">
                                    {{ trans_choice('Review :count completion|Review :count completions', $course['pending_completions'], ['count' => $course['pending_completions']]) }}
                                </a>
                            @endif
                            @if($course['pending_lessons'] > 0)
                                <a href="{{ route('lesson-approvals.index') }}" class="rounded-lg bg-brand-50 px-2.5 py-1.5 text-theme-xs font-medium text-brand-700 transition hover:bg-brand-100">
                                    {{ trans_choice('Review :count lesson|Review :count lessons', $course['pending_lessons'], ['count' => $course['pending_lessons']]) }}
                                </a>
                            @endif
                            <a href="{{ route('modules.show', $course['module']) }}" class="rounded-lg border border-gray-300 px-2.5 py-1.5 text-theme-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                {{ __('Open') }}
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-theme-sm text-gray-500">{{ __('Nothing needs attention right now.') }}</p>
                @endforelse
            </div>

            <x-dash.pager :paginator="$insights['attention_paginated']" />
        </x-dash.card>
    </div>

    {{-- Top performer + next steps ---------------------------------------- --}}
    <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-12">
        <x-dash.card class="xl:col-span-4">
            <x-dash.card-head
                :title="__('Top performer')"
                :subtitle="__('The learner furthest through your courses.')"
            />

            <div class="px-5 pb-5 pt-4 sm:px-6">
                @if($topPerformer)
                    <div class="flex items-center gap-3">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-brand-50 text-theme-sm font-semibold text-brand-700">
                            @php
                                $parts = preg_split('/\s+/', trim((string) $topPerformer['user']->name)) ?: [];
                                echo mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
                            @endphp
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-theme-sm font-semibold text-gray-800">{{ $topPerformer['user']->name }}</p>
                            <p class="truncate text-theme-xs text-gray-500">{{ $topPerformer['module']->title }}</p>
                        </div>
                    </div>

                    <dl class="mt-5 grid grid-cols-3 gap-3 border-t border-gray-100 pt-4">
                        <div>
                            <dt class="text-theme-xs text-gray-500">{{ __('Progress') }}</dt>
                            <dd class="mt-0.5 text-base font-semibold text-gray-800">{{ $pct($topPerformer['avg_progress']) }}%</dd>
                        </div>
                        <div>
                            <dt class="text-theme-xs text-gray-500">{{ __('Quiz avg') }}</dt>
                            <dd class="mt-0.5 text-base font-semibold text-gray-800">{{ $topPerformer['avg_quiz'] !== null ? $pct($topPerformer['avg_quiz']) . '%' : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-theme-xs text-gray-500">{{ __('Finished') }}</dt>
                            <dd class="mt-0.5 text-base font-semibold text-gray-800">{{ $topPerformer['completed'] }}/{{ $topPerformer['courses'] }}</dd>
                        </div>
                    </dl>

                    <a href="{{ route('reports.index') }}" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-theme-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        {{ __('See full report') }}
                    </a>
                @else
                    <p class="py-8 text-center text-theme-sm text-gray-500">{{ __('No learner has started your courses yet.') }}</p>
                @endif
            </div>
        </x-dash.card>

        <x-dash.card class="xl:col-span-8">
            <x-dash.card-head
                :title="__('Recommended next steps')"
                :subtitle="__('What would move these courses forward today.')"
            >
                <x-slot name="actions">
                    <a href="{{ route('reports.index') }}" class="text-theme-sm font-medium text-brand-600 transition hover:text-brand-700">{{ __('Reports') }}</a>
                </x-slot>
            </x-dash.card-head>

            <div class="space-y-3 px-5 pb-4 pt-4 sm:px-6">
                @forelse($insights['recommendations_paginated'] as $tip)
                    <div class="flex flex-col gap-2 rounded-xl border-l-4 px-4 py-3 sm:flex-row sm:items-center sm:justify-between {{ $toneStyles[$tip['tone']] ?? $toneStyles['tip'] }}">
                        <p class="text-theme-sm text-gray-700">{{ $tip['text'] }}</p>
                        @if(!empty($tip['url']))
                            <a href="{{ $tip['url'] }}" class="shrink-0 self-start rounded-lg bg-white px-3 py-1.5 text-theme-xs font-medium text-gray-700 shadow-theme-xs transition hover:text-brand-700 sm:self-auto">
                                {{ $tip['label'] ?? __('Open') }}
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="py-8 text-center text-theme-sm text-gray-500">{{ __('Nothing to do right now.') }}</p>
                @endforelse
            </div>

            <x-dash.pager :paginator="$insights['recommendations_paginated']" />
        </x-dash.card>
    </div>
</div>
