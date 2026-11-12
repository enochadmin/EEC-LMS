@php
    $gauge = $analytics['gauge'];
    $series = $analytics['series'];
    $upcoming = $analytics['upcoming'];
    $recommended = $analytics['recommended'];

    $pct = fn ($value) => rtrim(rtrim(number_format((float) $value, 1), '0'), '.');

    $inProgressRows = $userProgress->filter(fn ($row) => $row->percentage > 0 && $row->percentage < 100)->take(3);
    $coursesTrend = $analytics['new_this_month'] > 0
        ? ['label' => '+' . $analytics['new_this_month'] . ' ' . __('new'), 'direction' => 'up']
        : ['label' => __('None new'), 'direction' => 'flat'];
    $certificateTrend = $analytics['certificates_this_month'] > 0
        ? ['label' => '+' . $analytics['certificates_this_month'] . ' ' . __('this month'), 'direction' => 'up']
        : ['label' => __('None yet'), 'direction' => 'flat'];

    $statusStyles = [
        'assigned' => 'bg-gray-100 text-gray-700',
        'in_progress' => 'bg-brand-50 text-brand-700',
        'completed' => 'bg-success-50 text-success-600',
        'overdue' => 'bg-error-50 text-error-600',
    ];
    $statusLabels = [
        'assigned' => __('Assigned'),
        'in_progress' => __('In progress'),
        'completed' => __('Completed'),
        'overdue' => __('Overdue'),
    ];

    $gaugeValue = (float) $gauge['avg_progress'];
    $gaugeLength = round(M_PI * 90, 2);
    $gaugeOffset = round($gaugeLength * (1 - min(max($gaugeValue, 0), 100) / 100), 2);
@endphp

<div class="mx-auto w-full max-w-[1600px] space-y-4 md:space-y-6">

    {{-- Greeting --------------------------------------------------------- --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-600">{{ __('My learning') }}</p>
            <h1 class="mt-1 truncate text-2xl font-bold tracking-tight text-gray-800">
                {{ __('Welcome back') }}, {{ explode(' ', trim(auth()->user()->name))[0] }}
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                @if($gauge['in_progress'] > 0)
                    {{ trans_choice('You have :count course in progress.|You have :count courses in progress.', $gauge['in_progress'], ['count' => $gauge['in_progress']]) }}
                @elseif($gauge['total'] > 0)
                    {{ __('Every course assigned to you is complete — nice work.') }}
                @else
                    {{ __('No courses assigned yet. Browse the catalogue to get started.') }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-theme-sm font-medium text-gray-600 shadow-theme-xs">
                <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                {{ now()->format('D, j M Y') }}
            </span>

            <a href="{{ route('discover.index') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
                </svg>
                {{ __('Browse catalogue') }}
            </a>

            <a href="{{ route('my.enrollments') }}"
               class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                {{ __('My courses') }}
            </a>
        </div>
    </div>

    {{-- Key metrics ------------------------------------------------------ --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
        <x-dash.metric
            :label="__('Assigned courses')"
            :value="number_format($gauge['total'])"
            :href="route('my.enrollments')"
            :trend="$coursesTrend"
            :footnote="__(':published of :total published', ['published' => number_format($stats['published_modules']), 'total' => number_format($stats['total_modules'])])"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5S19.8 5.5 21 6.25v13C19.8 18.5 18.2 18 16.5 18s-3.3.5-4.5 1.25" />
                </svg>
            </x-slot>
        </x-dash.metric>

        <x-dash.metric
            :label="__('In progress')"
            :value="number_format($gauge['in_progress'])"
            :href="route('my.enrollments')"
            :badge="$analytics['due_soon'] > 0 ? trans_choice(':count due soon|:count due soon', $analytics['due_soon'], ['count' => $analytics['due_soon']]) : __('On schedule')"
            :badge-tone="$analytics['due_soon'] > 0 ? 'warning' : 'success'"
            :footnote="__(':notstarted not started', ['notstarted' => number_format($gauge['not_started'])])"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot>
        </x-dash.metric>

        <x-dash.metric
            :label="__('Completed')"
            :value="number_format($gauge['completed'])"
            :href="route('my.enrollments')"
            :badge="$pct($gauge['rate']) . '% ' . __('done')"
            :badge-tone="$gauge['rate'] >= 50 ? 'success' : 'neutral'"
            :footnote="__('Average progress :value%', ['value' => $pct($gauge['avg_progress'])])"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12.75l2.25 2.25L15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot>
        </x-dash.metric>

        <x-dash.metric
            :label="__('Certificates')"
            :value="number_format($userStats['my_certificates'] ?? 0)"
            :href="route('certificates.index')"
            :trend="$certificateTrend"
            :footnote="__('Issued once a course is signed off')"
        >
            <x-slot name="icon">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12l2 2 4-4m5.6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot>
        </x-dash.metric>
    </div>
    {{-- Activity chart + progress gauge ---------------------------------- --}}
    <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-12">
        <x-dash.card class="overflow-hidden xl:col-span-7">
            <x-dash.card-head
                :title="__('My learning activity')"
                :subtitle="__('Lessons you completed and quizzes you took, per month.')"
            >
                <x-slot name="actions">
                    <x-dash.range-toggle chart="learnerActivityChart" />
                </x-slot>
            </x-dash.card-head>

            <div class="px-5 pb-5 sm:px-6">
                <x-dash.activity-chart id="learnerActivityChart" :series="$series" />
            </div>
        </x-dash.card>

        <x-dash.card class="xl:col-span-5">
            <div class="px-5 pb-6 pt-5 sm:px-6 sm:pt-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">{{ __('Overall progress') }}</h2>
                        <p class="mt-1 text-theme-sm text-gray-500">{{ __('How far through your assigned courses you are.') }}</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-theme-xs font-medium text-gray-600">{{ __('100%') }}</span>
                </div>

                <div class="relative mx-auto mt-6 w-full max-w-[280px]">
                    <svg viewBox="0 0 220 130" class="w-full" role="img" aria-label="{{ __('Average progress :value%', ['value' => $pct($gaugeValue)]) }}">
                        <path d="M20 110 A90 90 0 0 1 200 110" fill="none" stroke="#E4E7EC" stroke-width="16" stroke-linecap="round" />
                        <path class="dash-gauge__value" d="M20 110 A90 90 0 0 1 200 110" fill="none"
                              stroke="#087c86" stroke-width="16" stroke-linecap="round"
                              stroke-dasharray="{{ $gaugeLength }}" stroke-dashoffset="{{ $gaugeOffset }}" />
                    </svg>
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 text-center">
                        <p class="text-4xl font-bold tracking-tight text-gray-800">{{ $pct($gaugeValue) }}%</p>
                        <p class="mt-0.5 text-theme-xs text-gray-500">{{ __('average progress') }}</p>
                    </div>
                </div>

                <p class="mx-auto mt-4 max-w-[320px] text-center text-theme-sm text-gray-500">
                    {{ trans_choice('Across :count assigned course.|Across :count assigned courses.', $gauge['total'], ['count' => $gauge['total']]) }}
                    {{ __(':completed finished, :progress still open.', ['completed' => $gauge['completed'], 'progress' => $gauge['in_progress'] + $gauge['not_started']]) }}
                </p>
            </div>

            <div class="flex items-center justify-center gap-5 border-t border-gray-100 px-6 py-4 sm:gap-8">
                <div>
                    <p class="mb-1 text-center text-theme-xs text-gray-500">{{ __('Assigned') }}</p>
                    <p class="text-center text-base font-semibold text-gray-800 sm:text-lg">{{ number_format($gauge['total']) }}</p>
                </div>
                <div class="h-7 w-px bg-gray-200"></div>
                <div>
                    <p class="mb-1 text-center text-theme-xs text-gray-500">{{ __('In progress') }}</p>
                    <p class="text-center text-base font-semibold text-gray-800 sm:text-lg">{{ number_format($gauge['in_progress']) }}</p>
                </div>
                <div class="h-7 w-px bg-gray-200"></div>
                <div>
                    <p class="mb-1 text-center text-theme-xs text-gray-500">{{ __('Completed') }}</p>
                    <p class="text-center text-base font-semibold text-gray-800 sm:text-lg">{{ number_format($gauge['completed']) }}</p>
                </div>
            </div>
        </x-dash.card>
    </div>

    {{-- Resume + deadlines ------------------------------------------------- --}}
    <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-12">
        <x-dash.card class="xl:col-span-7">
            <x-dash.card-head
                :title="__('Pick up where you left off')"
                :subtitle="__('Your most recent course and everything still open.')"
            >
                <x-slot name="actions">
                    <a href="{{ route('my.enrollments') }}" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                        {{ __('See all') }}
                    </a>
                </x-slot>
            </x-dash.card-head>

            <div class="px-5 pb-5 sm:px-6">
                @if($resume)
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-5">
                        <p class="text-theme-xs font-semibold uppercase tracking-[0.14em] text-brand-600">{{ __('Next up') }}</p>
                        <h3 class="mt-1 truncate text-lg font-semibold text-gray-800">{{ $resume['module']->title }}</h3>
                        <p class="mt-1 truncate text-theme-sm text-gray-500">
                            {{ $resume['lesson']->title ?? __('Review the course material') }}
                        </p>

                        <div class="mt-4 flex items-center gap-3">
                            <div class="h-2 w-full max-w-[240px] rounded-sm bg-gray-200">
                                <div class="h-full rounded-sm bg-brand-500" style="width: {{ max(2, min(100, (float) $resume['percentage'])) }}%"></div>
                            </div>
                            <span class="text-theme-sm font-medium text-gray-800">{{ $pct($resume['percentage']) }}%</span>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <a href="{{ route('modules.show', $resume['module']) }}"
                               class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700">
                                {{ $resume['has_opened'] ? __('Continue Learning') : __('Start Learning') }}
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>
                            <span class="text-theme-xs text-gray-500">
                                {{ trans_choice(':count lesson left|:count lessons left', $resume['lessons_left'], ['count' => $resume['lessons_left']]) }}
                                · {{ __('about :minutes min', ['minutes' => $resume['minutes_left']]) }}
                            </span>
                        </div>
                    </div>
                @elseif($gauge['total'] === 0)
                    <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center">
                        <p class="text-theme-sm font-medium text-gray-800">{{ __('Nothing assigned yet') }}</p>
                        <p class="mt-1 text-theme-sm text-gray-500">{{ __('Browse the catalogue to request a course.') }}</p>
                        <a href="{{ route('discover.index') }}" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-medium text-white transition hover:bg-brand-700">
                            {{ __('Browse catalogue') }}
                        </a>
                    </div>
                @else
                    <div class="rounded-xl border border-success-200 bg-success-50 p-8 text-center">
                        <p class="text-theme-sm font-medium text-success-700">{{ __('You have finished every assigned course.') }}</p>
                        <p class="mt-1 text-theme-sm text-success-600">{{ __('Ask your instructor for the next level, or browse the catalogue.') }}</p>
                    </div>
                @endif

                @if($inProgressRows->isNotEmpty())
                    <div class="mt-5 divide-y divide-gray-100">
                        @foreach($inProgressRows as $row)
                            <a href="{{ route('modules.show', $row->module) }}" class="flex items-center justify-between gap-4 py-3 transition hover:opacity-80">
                                <div class="min-w-0">
                                    <p class="truncate text-theme-sm font-medium text-gray-800">{{ $row->module->title }}</p>
                                    <p class="truncate text-theme-xs text-gray-500">{{ $row->module->category->name ?? __('Uncategorised') }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-3">
                                    <div class="h-2 w-20 rounded-sm bg-gray-100">
                                        <div class="h-full rounded-sm bg-brand-500" style="width: {{ max(2, min(100, (float) $row->percentage)) }}%"></div>
                                    </div>
                                    <span class="w-10 text-right text-theme-sm font-medium text-gray-800">{{ $pct($row->percentage) }}%</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </x-dash.card>

        <x-dash.card class="xl:col-span-5">
            <x-dash.card-head
                :title="__('Due dates')"
                :subtitle="__('Courses that need finishing soon.')"
            />

            <div class="px-5 pb-5 pt-4 sm:px-6">
                @forelse($upcoming as $item)
                    @php
                        $days = $item->due_date ? (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($item->due_date)->startOfDay(), false) : null;
                    @endphp
                    <a href="{{ route('modules.show', $item->module) }}" class="flex items-start justify-between gap-3 border-b border-gray-100 py-3 last:border-0">
                        <div class="min-w-0">
                            <p class="truncate text-theme-sm font-medium text-gray-800">{{ $item->module->title ?? __('Course unavailable') }}</p>
                            <p class="text-theme-xs text-gray-500">{{ \Illuminate\Support\Carbon::parse($item->due_date)->format('D, j M Y') }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-theme-xs font-medium {{ $days !== null && $days < 3 ? 'bg-error-50 text-error-600' : ($days !== null && $days < 8 ? 'bg-warning-50 text-warning-600' : 'bg-gray-100 text-gray-600') }}">
                            @if($days === null)
                                {{ __('No date') }}
                            @elseif($days < 0)
                                {{ trans_choice(':count day overdue|:count days overdue', abs($days), ['count' => abs($days)]) }}
                            @elseif($days === 0)
                                {{ __('Due today') }}
                            @else
                                {{ trans_choice(':count day left|:count days left', $days, ['count' => $days]) }}
                            @endif
                        </span>
                    </a>
                @empty
                    <p class="py-8 text-center text-theme-sm text-gray-500">{{ __('No due dates in the next two weeks.') }}</p>
                @endforelse
            </div>
        </x-dash.card>
    </div>

    {{-- Results + certificates -------------------------------------------- --}}
    <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-12">
        <x-dash.card class="overflow-hidden xl:col-span-8">
            <x-dash.card-head
                :title="__('My results')"
                :subtitle="__('Progress across the courses assigned to you.')"
            >
                <x-slot name="actions">
                    <a href="{{ route('my.enrollments') }}" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                        {{ __('All courses') }}
                    </a>
                </x-slot>
            </x-dash.card-head>

            <div class="custom-scrollbar mt-4 max-w-full overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-t border-gray-100">
                            <th class="px-5 py-3 text-left sm:px-6"><span class="font-medium text-theme-xs text-gray-500">{{ __('Course') }}</span></th>
                            <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Progress') }}</span></th>
                            <th class="px-3 py-3 text-left"><span class="font-medium text-theme-xs text-gray-500">{{ __('Last activity') }}</span></th>
                            <th class="px-5 py-3 text-right sm:px-6"><span class="font-medium text-theme-xs text-gray-500">{{ __('Status') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($userProgress as $row)
                            @php
                                $value = (float) $row->percentage;
                                $state = $value >= 100 ? 'completed' : ($value > 0 ? 'in_progress' : 'assigned');
                            @endphp
                            <tr class="border-t border-gray-100 transition hover:bg-gray-50">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('modules.show', $row->module) }}" class="block min-w-0">
                                        <p class="truncate text-theme-sm font-medium text-gray-800">{{ $row->module->title }}</p>
                                        <span class="text-theme-xs text-gray-500">{{ $row->module->category->name ?? __('Uncategorised') }}</span>
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 w-full max-w-[96px] rounded-sm bg-gray-100">
                                            <div class="h-full rounded-sm {{ $value >= 100 ? 'bg-success-500' : 'bg-brand-500' }}" style="width: {{ max(2, min(100, $value)) }}%"></div>
                                        </div>
                                        <span class="text-theme-sm font-medium text-gray-800">{{ $pct($value) }}%</span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3">
                                    <p class="text-theme-sm text-gray-500">{{ $row->last_accessed_at?->diffForHumans() ?? __('Not opened') }}</p>
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-theme-xs font-medium {{ $statusStyles[$state] }}">
                                        {{ $statusLabels[$state] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-gray-100">
                                <td colspan="4" class="px-5 py-10 text-center text-theme-sm text-gray-500 sm:px-6">
                                    {{ __('No progress yet — open a course to get started.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-dash.card>

        <x-dash.card class="xl:col-span-4">
            <x-dash.card-head
                :title="__('My certificates')"
                :subtitle="__('Download or share any certificate you earned.')"
            >
                <x-slot name="actions">
                    <a href="{{ route('certificates.index') }}" class="text-theme-sm font-medium text-brand-600 transition hover:text-brand-700">{{ __('All') }}</a>
                </x-slot>
            </x-dash.card-head>

            <div class="px-5 pb-5 pt-3 sm:px-6">
                @forelse($certificates->take(4) as $certificate)
                    <div class="flex items-start gap-3 border-b border-gray-100 py-3 last:border-0">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-success-50 text-success-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12l2 2 4-4M7 21h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-theme-sm font-medium text-gray-800">{{ $certificate->module->title ?? __('Course unavailable') }}</p>
                            <p class="text-theme-xs text-gray-500">{{ $certificate->certificate_number }} · {{ $certificate->issued_at?->format('j M Y') }}</p>
                        </div>
                        <a href="{{ route('certificates.download', $certificate) }}" class="shrink-0 rounded-lg border border-gray-300 px-2.5 py-1.5 text-theme-xs font-medium text-gray-700 transition hover:bg-gray-50">
                            {{ __('PDF') }}
                        </a>
                    </div>
                @empty
                    <p class="py-8 text-center text-theme-sm text-gray-500">{{ __('Certificates appear here once a course is signed off.') }}</p>
                @endforelse
            </div>
        </x-dash.card>
    </div>

    {{-- Recommendations --------------------------------------------------- --}}
    @if($recommended->isNotEmpty())
        <x-dash.card>
            <x-dash.card-head
                :title="__('Suggested for you')"
                :subtitle="__('Published courses you are not enrolled in yet.')"
            >
                <x-slot name="actions">
                    <a href="{{ route('discover.index') }}" class="text-theme-sm font-medium text-brand-600 transition hover:text-brand-700">{{ __('Browse all') }}</a>
                </x-slot>
            </x-dash.card-head>

            <div class="grid grid-cols-1 gap-4 px-5 pb-5 pt-4 sm:px-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($recommended as $course)
                    <a href="{{ route('modules.show', $course) }}" class="group rounded-xl border border-gray-200 p-4 transition hover:border-brand-300 hover:bg-brand-25">
                        <p class="text-theme-xs font-medium uppercase tracking-[0.12em] text-gray-400">{{ $course->category->name ?? __('Uncategorised') }}</p>
                        <p class="mt-1 line-clamp-2 text-theme-sm font-semibold text-gray-800">{{ $course->title }}</p>
                        <div class="mt-3 flex items-center justify-between text-theme-xs text-gray-500">
                            <span>{{ trans_choice(':count learner|:count learners', (int) $course->learners_count, ['count' => (int) $course->learners_count]) }}</span>
                            <span class="inline-flex items-center gap-1 font-medium text-brand-600 group-hover:text-brand-700">
                                {{ __('Open') }}
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </x-dash.card>
    @endif
</div>
