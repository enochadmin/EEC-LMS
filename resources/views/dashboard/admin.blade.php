@php
    $counts = $adminDashboard['counts'];
    $movement = $adminDashboard['movement'];
    $completion = $adminDashboard['completion'];
    $activity = $adminDashboard['activity'];
    $pending = $adminDashboard['pending'];
    $pendingTotal = $adminDashboard['pending_total'];

    $initials = function (?string $name): string {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : '?';
    };

    // Month-over-month pill: percentage when there is a baseline, otherwise
    // the raw count of new records so the card still says something useful.
    $trend = function (array $move, string $noun = 'this month'): array {
        $up = $move['direction'] === 'up';

        if ($move['percent'] === null) {
            return [
                'label' => $move['current'] > 0 ? '+' . $move['current'] . ' ' . $noun : 'No change',
                'direction' => $move['current'] > 0 ? 'up' : 'flat',
            ];
        }

        return [
            'label' => ($up ? '+' : '') . rtrim(rtrim(number_format($move['percent'], 1), '0'), '.') . '%',
            'direction' => $up ? 'up' : 'down',
        ];
    };

    $learnerTrend = $trend($movement['learners'], 'new');
    $courseTrend = $trend($movement['courses'], 'new');
    $enrolmentTrend = $trend($movement['enrollments'], 'new');

    $completionRate = (float) $completion['rate'];
    $completionTarget = (int) $completion['target'];
    $onTarget = $completionRate >= $completionTarget;

    // Half-circle gauge geometry: r=90 over a 180 degree arc.
    $gaugeLength = round(M_PI * 90, 2);
    $gaugeOffset = round($gaugeLength * (1 - min(max($completionRate, 0), 100) / 100), 2);

    $statusStyles = [
        'assigned' => 'bg-gray-100 text-gray-700',
        'in_progress' => 'bg-brand-50 text-brand-700',
        'completed' => 'bg-success-50 text-success-600',
        'overdue' => 'bg-error-50 text-error-600',
    ];

    $statusLabels = [
        'assigned' => 'Assigned',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
        'overdue' => 'Overdue',
    ];

    $courseStatusStyles = [
        'published' => 'bg-success-50 text-success-600',
        'draft' => 'bg-warning-50 text-warning-600',
        'archived' => 'bg-gray-100 text-gray-600',
    ];
@endphp

<div class="mx-auto w-full max-w-[1600px] space-y-4 md:space-y-6">

    {{-- Greeting --------------------------------------------------------- --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-600">{{ __('Admin workspace') }}</p>
            <h1 class="mt-1 truncate text-2xl font-bold tracking-tight text-gray-800">
                {{ __('Welcome back') }}, {{ explode(' ', trim(auth()->user()->name))[0] }}
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ __('Training activity across :departments departments and :courses courses.', ['departments' => number_format($counts['departments']), 'courses' => number_format($counts['courses'])]) }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-theme-sm font-medium text-gray-600 shadow-theme-xs">
                <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                {{ now()->format('D, j M Y') }}
            </span>

            <a href="{{ route('users.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                {{ __('Add user') }}
            </a>

            <a href="{{ route('modules.create') }}"
               class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                {{ __('Create course') }}
            </a>
        </div>
    </div>
    {{-- Key metrics ------------------------------------------------------ --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
        <x-dash.metric
            :label="__('Learners')"
            :value="number_format($counts['learners'])"
            :href="route('users.index', ['role' => 'learner'])"
            :trend="$learnerTrend"
            :footnote="__('of :total user accounts', ['total' => number_format($counts['users'])])"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M17 20h5v-1a4 4 0 00-3-3.87M9 20H4v-1a4 4 0 013-3.87m6-4.13a3 3 0 100-6 3 3 0 000 6zm6-1a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" />
                </svg>
            </x-slot>
        </x-dash.metric>

        <x-dash.metric
            :label="__('Active courses')"
            :value="number_format($counts['active_courses'])"
            :href="route('modules.index')"
            :trend="$courseTrend"
            :footnote="__(':total courses in the catalogue', ['total' => number_format($counts['courses'])])"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5S19.8 5.5 21 6.25v13C19.8 18.5 18.2 18 16.5 18s-3.3.5-4.5 1.25" />
                </svg>
            </x-slot>
        </x-dash.metric>

        <x-dash.metric
            :label="__('Enrolments')"
            :value="number_format($counts['enrollments'])"
            :href="route('reports.index')"
            :trend="$enrolmentTrend"
            :footnote="__(':completed finished every task', ['completed' => number_format($completion['completed'])])"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7l2 2 4-4" />
                </svg>
            </x-slot>
        </x-dash.metric>

        <x-dash.metric
            :label="__('Completion rate')"
            :value="rtrim(rtrim(number_format($completionRate, 1), '0'), '.') . '%'"
            :href="route('reports.index')"
            :badge="$onTarget ? __('On target') : __('Below target')"
            :badge-tone="$onTarget ? 'success' : 'warning'"
            :footnote="__('Average progress :avg% · target :target%', ['avg' => $completion['avg_progress'], 'target' => $completionTarget])"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 17l5-5 4 4 8-8M15 8h6v6" />
                </svg>
            </x-slot>
        </x-dash.metric>
    </div>

    {{-- Activity chart + completion gauge -------------------------------- --}}
    <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-12">
        <x-dash.card class="overflow-hidden xl:col-span-7">
            <x-dash.card-head
                :title="__('Learning activity')"
                :subtitle="__('Enrolments and lesson completions per month.')"
            >
                <x-slot name="actions">
                    <x-dash.range-toggle chart="adminActivityChart" />
                </x-slot>
            </x-dash.card-head>

            <div class="px-5 pb-5 sm:px-6">
                <x-dash.activity-chart id="adminActivityChart" :series="[
                    'labels' => $activity['labels'],
                    'periods' => $activity['periods'],
                    'primary' => $activity['enrollments'],
                    'secondary' => $activity['completions'],
                    'primary_label' => __('Enrolments'),
                    'secondary_label' => __('Lesson completions'),
                ]" />
            </div>
        </x-dash.card>

        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs xl:col-span-5">
            <div class="px-5 pb-6 pt-5 sm:px-6 sm:pt-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">{{ __('Completion target') }}</h2>
                        <p class="mt-1 text-theme-sm text-gray-500">{{ __('Share of enrolments where every task is done.') }}</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-theme-xs font-medium text-gray-600">{{ __('Target :target%', ['target' => $completionTarget]) }}</span>
                </div>

                <div class="relative mx-auto mt-6 w-full max-w-[280px]">
                    <svg viewBox="0 0 220 130" class="w-full" role="img" aria-label="{{ __('Completion rate :rate%', ['rate' => $completionRate]) }}">
                        <path d="M20 110 A90 90 0 0 1 200 110" fill="none" stroke="#E4E7EC" stroke-width="16" stroke-linecap="round" />
                        <path class="dash-gauge__value" d="M20 110 A90 90 0 0 1 200 110" fill="none"
                              stroke="{{ $onTarget ? '#039855' : '#087c86' }}" stroke-width="16" stroke-linecap="round"
                              stroke-dasharray="{{ $gaugeLength }}" stroke-dashoffset="{{ $gaugeOffset }}" />
                    </svg>
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 text-center">
                        <p class="text-4xl font-bold tracking-tight text-gray-800">{{ rtrim(rtrim(number_format($completionRate, 1), '0'), '.') }}%</p>
                        <p class="mt-0.5 text-theme-xs text-gray-500">{{ __('of enrolments complete') }}</p>
                    </div>
                </div>

                <p class="mx-auto mt-4 max-w-[320px] text-center text-theme-sm text-gray-500">
                    @if($onTarget)
                        {{ __(':completed of :total enrolments are complete — ahead of the :target% target.', ['completed' => number_format($completion['completed']), 'total' => number_format($completion['total']), 'target' => $completionTarget]) }}
                    @else
                        {{ __(':completed of :total enrolments are complete. :remaining more would reach the :target% target.', ['completed' => number_format($completion['completed']), 'total' => number_format($completion['total']), 'remaining' => number_format(max(0, (int) ceil($completion['total'] * $completionTarget / 100) - $completion['completed'])), 'target' => $completionTarget]) }}
                    @endif
                </p>
            </div>

            <div class="flex items-center justify-center gap-5 border-t border-gray-100 px-6 py-4 sm:gap-8">
                <div>
                    <p class="mb-1 text-center text-theme-xs text-gray-500">{{ __('Enrolled') }}</p>
                    <p class="text-center text-base font-semibold text-gray-800 sm:text-lg">{{ number_format($completion['total']) }}</p>
                </div>
                <div class="h-7 w-px bg-gray-200"></div>
                <div>
                    <p class="mb-1 text-center text-theme-xs text-gray-500">{{ __('In progress') }}</p>
                    <p class="text-center text-base font-semibold text-gray-800 sm:text-lg">{{ number_format($completion['in_progress']) }}</p>
                </div>
                <div class="h-7 w-px bg-gray-200"></div>
                <div>
                    <p class="mb-1 text-center text-theme-xs text-gray-500">{{ __('Not started') }}</p>
                    <p class="text-center text-base font-semibold text-gray-800 sm:text-lg">{{ number_format($completion['not_started']) }}</p>
                </div>
            </div>

            <div class="border-t border-gray-100 px-6 py-3 text-center text-theme-xs text-gray-500">
                <a href="{{ route('admin.certificates.index') }}" class="transition hover:text-brand-600">
                    {{ __(':certificates certificates issued', ['certificates' => number_format($counts['certificates'])]) }}
                    · {{ __(':users users certified', ['users' => number_format($counts['certified_learners'])]) }}
                </a>
            </div>
        </div>
    </div>
    {{-- Course performance + department mix ------------------------------ --}}
    <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-12">
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs xl:col-span-7">
            <div class="flex items-start justify-between gap-4 px-5 pb-4 pt-5 sm:px-6 sm:pt-6">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">{{ __('Course performance') }}</h2>
                    <p class="mt-1 text-theme-sm text-gray-500">{{ __('Courses ranked by learner enrolment.') }}</p>
                </div>
                <a href="{{ route('modules.index') }}" class="shrink-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                    {{ __('See all') }}
                </a>
            </div>

            <div class="custom-scrollbar max-w-full overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-t border-gray-100">
                            <th class="px-5 py-3 text-left sm:px-6">
                                <span class="font-medium text-theme-xs text-gray-500">{{ __('Course') }}</span>
                            </th>
                            <th class="px-3 py-3 text-left">
                                <span class="font-medium text-theme-xs text-gray-500">{{ __('Learners') }}</span>
                            </th>
                            <th class="px-3 py-3 text-left">
                                <span class="font-medium text-theme-xs text-gray-500">{{ __('Average progress') }}</span>
                            </th>
                            <th class="px-5 py-3 text-right sm:px-6">
                                <span class="font-medium text-theme-xs text-gray-500">{{ __('Status') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adminDashboard['courses'] as $course)
                            <tr class="border-t border-gray-100 transition hover:bg-gray-50">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('modules.show', $course['id']) }}" class="block min-w-0">
                                        <p class="truncate text-theme-sm font-medium text-gray-800">{{ $course['title'] }}</p>
                                        <span class="text-theme-xs text-gray-500">{{ $course['category'] }} · {{ $course['lessons'] }} {{ \Illuminate\Support\Str::plural('lesson', $course['lessons']) }}</span>
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <p class="text-theme-sm text-gray-500">{{ number_format($course['learners']) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 w-full max-w-[96px] rounded-sm bg-gray-100">
                                            <div class="h-full rounded-sm bg-brand-500" style="width: {{ max(2, min(100, $course['avg_progress'])) }}%"></div>
                                        </div>
                                        <span class="text-theme-sm font-medium text-gray-800">{{ rtrim(rtrim(number_format($course['avg_progress'], 1), '0'), '.') }}%</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-theme-xs font-medium {{ $courseStatusStyles[$course['status']] ?? 'bg-gray-100 text-gray-600' }}">
                                        {{ ucfirst($course['status']) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-gray-100">
                                <td colspan="4" class="px-5 py-10 text-center text-theme-sm text-gray-500 sm:px-6">
                                    {{ __('No courses have been created yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs sm:p-6 xl:col-span-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">{{ __('Learners by department') }}</h2>
                    <p class="mt-1 text-theme-sm text-gray-500">{{ __('Headcount split across :total departments.', ['total' => number_format($counts['departments'])]) }}</p>
                </div>
                <a href="{{ route('departments.index') }}" class="shrink-0 text-theme-sm font-medium text-brand-600 transition hover:text-brand-700">{{ __('Manage') }}</a>
            </div>

            <div class="mt-6 space-y-5">
                @forelse($adminDashboard['departments'] as $department)
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-theme-xs font-semibold text-gray-600">
                                    {{ number_format($department['learners']) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-theme-sm font-semibold text-gray-800">{{ $department['name'] }}</p>
                                    <span class="block text-theme-xs text-gray-500">
                                        {{ trans_choice(':count enrolment|:count enrolments', $department['enrollments'], ['count' => $department['enrollments']]) }}
                                        · {{ $department['avg_progress'] }}% {{ __('avg progress') }}
                                    </span>
                                </div>
                            </div>
                            <p class="shrink-0 text-theme-sm font-medium text-gray-800">{{ rtrim(rtrim(number_format($department['share'], 1), '0'), '.') }}%</p>
                        </div>
                        <div class="mt-2 h-2 w-full rounded-sm bg-gray-100">
                            <div class="h-full rounded-sm bg-brand-500" style="width: {{ max(2, min(100, $department['share'])) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="py-8 text-center text-theme-sm text-gray-500">{{ __('No departments have been created yet.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
    {{-- Recent enrolments + approvals queue ------------------------------ --}}
    <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-12">
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs xl:col-span-8">
            <div class="flex items-start justify-between gap-4 px-5 pb-4 pt-5 sm:px-6 sm:pt-6">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">{{ __('Recent enrolments') }}</h2>
                    <p class="mt-1 text-theme-sm text-gray-500">{{ __('Learners who joined a course most recently.') }}</p>
                </div>
                <a href="{{ route('reports.index') }}" class="shrink-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                    {{ __('Reports') }}
                </a>
            </div>

            <div class="custom-scrollbar max-w-full overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-t border-gray-100">
                            <th class="px-5 py-3 text-left sm:px-6"><span class="font-medium text-theme-xs text-gray-500">{{ __('Learner') }}</span></th>
                            <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Course') }}</span></th>
                            <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Progress') }}</span></th>
                            <th class="px-5 py-3 text-right sm:px-6"><span class="font-medium text-theme-xs text-gray-500">{{ __('Status') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adminDashboard['recent_enrollments'] as $enrolment)
                            @php
                                $progress = $adminDashboard['enrollment_progress']->get($enrolment->user_id . '-' . $enrolment->training_module_id);
                                $percent = $progress ? round((float) $progress->percentage, 1) : 0;
                            @endphp
                            <tr class="border-t border-gray-100 transition hover:bg-gray-50">
                                <td class="px-5 py-3 sm:px-6">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-theme-sm font-semibold text-brand-700">
                                            {{ $initials($enrolment->user?->name) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-theme-sm font-medium text-gray-800">{{ $enrolment->user?->name ?? __('Unknown learner') }}</p>
                                            <span class="block truncate text-theme-xs text-gray-500">{{ $enrolment->user?->department?->name ?? __('No department') }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <p class="max-w-[220px] truncate text-theme-sm text-gray-500">{{ $enrolment->module?->title ?? __('Course unavailable') }}</p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 w-full max-w-[96px] rounded-sm bg-gray-100">
                                            <div class="h-full rounded-sm {{ $percent >= 100 ? 'bg-success-500' : 'bg-brand-500' }}" style="width: {{ max(2, min(100, $percent)) }}%"></div>
                                        </div>
                                        <span class="text-theme-sm font-medium text-gray-800">{{ rtrim(rtrim(number_format($percent, 1), '0'), '.') }}%</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-theme-xs font-medium {{ $statusStyles[$enrolment->status] ?? 'bg-gray-100 text-gray-600' }}">
                                        {{ $statusLabels[$enrolment->status] ?? ucfirst($enrolment->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-gray-100">
                                <td colspan="4" class="px-5 py-10 text-center text-theme-sm text-gray-500 sm:px-6">
                                    {{ __('No learner enrolments yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs sm:p-6 xl:col-span-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">{{ __('Waiting on you') }}</h2>
                    <p class="mt-1 text-theme-sm text-gray-500">{{ __('Approvals that unblock a learner.') }}</p>
                </div>
                <span class="shrink-0 rounded-full px-2.5 py-1 text-theme-xs font-semibold {{ $pendingTotal > 0 ? 'bg-warning-50 text-warning-700' : 'bg-success-50 text-success-600' }}">
                    {{ $pendingTotal }}
                </span>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3">
                @php
                    $queues = [
                        ['label' => __('Course requests'), 'value' => $pending['enrollment_requests'], 'href' => route('enrollment-approvals.index')],
                        ['label' => __('Module approvals'), 'value' => $pending['module_approvals'], 'href' => route('module-approvals.index')],
                        ['label' => __('Lesson approvals'), 'value' => $pending['lesson_approvals'], 'href' => route('lesson-approvals.index')],
                        ['label' => __('Retake requests'), 'value' => $pending['retake_requests'], 'href' => route('retake-requests.index')],
                    ];
                @endphp

                @foreach($queues as $queue)
                    <a href="{{ $queue['href'] }}"
                       class="rounded-xl border border-gray-200 px-3 py-3 transition hover:border-brand-300 hover:bg-brand-25">
                        <p class="text-xl font-bold text-gray-800">{{ number_format($queue['value']) }}</p>
                        <p class="mt-0.5 text-theme-xs text-gray-500">{{ $queue['label'] }}</p>
                    </a>
                @endforeach
            </div>

            <div class="mt-6">
                <p class="text-theme-xs font-semibold uppercase tracking-[0.14em] text-gray-400">{{ __('Latest requests') }}</p>

                <div class="mt-2 divide-y divide-gray-100">
                    @forelse($adminDashboard['requests'] as $request)
                        <div class="flex items-start justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-theme-sm font-medium text-gray-800">{{ $request->user?->name ?? __('Unknown learner') }}</p>
                                <p class="truncate text-theme-xs text-gray-500">{{ $request->module?->title ?? __('Course unavailable') }}</p>
                                <p class="mt-0.5 text-theme-xs text-gray-400">{{ $request->created_at?->diffForHumans() }}</p>
                            </div>
                            <a href="{{ route('enrollment-approvals.index') }}" class="shrink-0 rounded-lg bg-brand-50 px-2.5 py-1.5 text-theme-xs font-medium text-brand-700 transition hover:bg-brand-100">
                                {{ __('Review') }}
                            </a>
                        </div>
                    @empty
                        <p class="py-6 text-center text-theme-sm text-gray-500">{{ __('Nothing pending — you are all caught up.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    {{-- Audit trail ------------------------------------------------------ --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs sm:p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-gray-800">{{ __('Recent activity') }}</h2>
                <p class="mt-1 text-theme-sm text-gray-500">{{ __('The last changes recorded in the audit trail.') }}</p>
            </div>
            <a href="{{ route('admin.activity.index') }}" class="shrink-0 text-theme-sm font-medium text-brand-600 transition hover:text-brand-700">{{ __('Open log') }}</a>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse($adminDashboard['activity_feed'] as $entry)
                <div class="flex items-start gap-3">
                    <span class="mt-1.5 flex h-2 w-2 shrink-0 rounded-full {{ $entry->method === 'DELETE' ? 'bg-error-500' : ($entry->method === 'POST' ? 'bg-success-500' : 'bg-brand-400') }}"></span>
                    <div class="min-w-0">
                        <p class="text-theme-sm text-gray-700">
                            <span class="font-medium text-gray-800">{{ $entry->user?->name ?? __('System') }}</span>
                            {{ $entry->description ?: \Illuminate\Support\Str::lower($entry->action) }}
                        </p>
                        <p class="mt-0.5 text-theme-xs text-gray-400">
                            {{ $entry->created_at?->diffForHumans() }}
                            @if($entry->path)
                                · <span class="font-mono">{{ \Illuminate\Support\Str::limit($entry->path, 42) }}</span>
                            @endif
                        </p>
                    </div>
                </div>
            @empty
                <p class="py-6 text-theme-sm text-gray-500">{{ __('No activity has been recorded yet.') }}</p>
            @endforelse
        </div>
    </div>
</div>
