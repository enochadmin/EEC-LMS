{{--
    Instructor dashboard panels.

    Everything here is scoped to the courses this instructor is responsible for:
    ones they created, ones they advise, and ones they enrolled learners into.
    Only rendered when the controller passes $insights.
--}}
@php
    $courses = $insights['courses'] ?? collect();
    $attention = $insights['attention'] ?? collect();
    $coursesPage = $insights['courses_paginated'] ?? $courses;
    $attentionPage = $insights['attention_paginated'] ?? $attention;
    $recommendationsPage = $insights['recommendations_paginated'] ?? collect($insights['recommendations'] ?? []);
    $top = $insights['top_performer'] ?? null;
    $totals = $insights['totals'] ?? [];

    $healthStyles = [
        'doing_well' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'steady' => 'bg-blue-50 text-blue-700 border-blue-200',
        'attention' => 'bg-amber-50 text-amber-700 border-amber-200',
        'idle' => 'bg-gray-50 text-gray-600 border-gray-200',
    ];
    $healthLabels = [
        'doing_well' => __('Doing well'),
        'steady' => __('Steady'),
        'attention' => __('Needs attention'),
        'idle' => __('No learners yet'),
    ];
    $barColours = [
        'doing_well' => 'bg-emerald-500',
        'steady' => 'bg-blue-500',
        'attention' => 'bg-amber-500',
        'idle' => 'bg-gray-300',
    ];
@endphp

{{-- The instructor's own teaching load, at a glance --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white shadow-sm sm:rounded-lg p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('My courses') }}</p>
        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $totals['courses'] ?? 0 }}</p>
        <p class="text-xs text-gray-500">{{ __('created or assigned to you') }}</p>
    </div>
    <div class="bg-white shadow-sm sm:rounded-lg p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Learners') }}</p>
        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $totals['learners'] ?? 0 }}</p>
        <p class="text-xs text-gray-500">{{ __('enrolled across your courses') }}</p>
    </div>
    <div class="bg-white shadow-sm sm:rounded-lg p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Completed') }}</p>
        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $totals['completed'] ?? 0 }}</p>
        <p class="text-xs text-gray-500">
            {{ __('avg :rate% completion', ['rate' => number_format((float) ($totals['completion_rate'] ?? 0), 0)]) }}
        </p>
    </div>
    <div class="bg-white shadow-sm sm:rounded-lg p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Waiting for you') }}</p>
        <p class="mt-1 text-2xl font-semibold {{ ($totals['pending_reviews'] ?? 0) > 0 ? 'text-amber-600' : 'text-gray-900' }}">
            {{ $totals['pending_reviews'] ?? 0 }}
        </p>
        <p class="text-xs text-gray-500">{{ __('lesson & completion reviews') }}</p>
    </div>
</div>


<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    {{-- Every course this instructor answers for --}}
    <div class="lg:col-span-2 bg-white shadow-sm sm:rounded-lg">
        <div class="p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('Your courses') }}</h3>
                    <p class="text-sm text-gray-500">{{ __('Created by you, assigned to you, or advised by you.') }}</p>
                </div>
                <a href="{{ route('modules.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 whitespace-nowrap">
                    {{ __('All courses') }} &rarr;
                </a>
            </div>

            @if($courses->isEmpty())
                <p class="mt-6 text-sm text-gray-500">{{ __('You are not responsible for any course yet.') }}</p>
            @else
                <ul class="mt-4 divide-y divide-gray-100">
                    @foreach($coursesPage as $course)
                        @php
                            $health = $course['health'];
                            $bar = $barColours[$health] ?? 'bg-gray-300';
                            $pill = $healthStyles[$health] ?? $healthStyles['idle'];
                        @endphp
                        <li class="py-4" data-instructor-course="{{ $course['module']->id }}">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('modules.show', $course['module']) }}"
                                            class="text-sm font-semibold text-gray-900 hover:text-indigo-600 truncate">
                                            {{ $course['module']->title }}
                                        </a>
                                        <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $pill }}">
                                            {{ $healthLabels[$health] ?? $health }}
                                        </span>
                                        @if($course['module']->status !== 'published')
                                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600">
                                                {{ ucfirst($course['module']->status) }}
                                            </span>
                                        @endif
                                    </div>

                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ trans_choice(':count learner|:count learners', $course['learners'], ['count' => $course['learners']]) }}
                                        &bull; {{ __(':count completed', ['count' => $course['completed']]) }}
                                        &bull; {{ __('avg progress :rate%', ['rate' => number_format($course['avg_progress'], 0)]) }}
                                        @if($course['avg_quiz'] !== null)
                                            &bull; {{ __('quiz avg :rate%', ['rate' => number_format($course['avg_quiz'], 0)]) }}
                                        @endif
                                    </p>

                                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-100">
                                        <div class="h-1.5 rounded-full {{ $bar }}" style="width: {{ min(100, $course['completion_rate']) }}%"></div>
                                    </div>
                                </div>

                                <div class="sm:text-right shrink-0">
                                    <p class="text-lg font-semibold text-gray-900">{{ number_format($course['completion_rate'], 0) }}%</p>
                                    <p class="text-[11px] uppercase tracking-wide text-gray-400">{{ __('completion') }}</p>
                                    @if($course['pending_reviews'] > 0)
                                        <p class="text-xs font-medium text-amber-600">
                                            {{ trans_choice(':count waiting review|:count waiting review', $course['pending_reviews'], ['count' => $course['pending_reviews']]) }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if($coursesPage->hasPages())
                    <div class="mt-4 border-t border-gray-100 pt-3">{{ $coursesPage->onEachSide(1)->links() }}</div>
                @endif
            @endif
        </div>
    </div>


    {{-- Who is doing best, and how they got there --}}
    <div class="bg-white shadow-sm sm:rounded-lg">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900">{{ __('Top performer') }}</h3>
            <p class="text-sm text-gray-500">{{ __('Across all of your courses.') }}</p>

            @if($top)
                <div class="mt-5 flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($top['user']->name, 0, 2)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900 truncate">{{ $top['user']->name }}</p>
                        <a href="{{ route('modules.show', $top['module']) }}" class="block truncate text-xs text-indigo-600 hover:text-indigo-800">
                            {{ $top['module']->title }}
                        </a>
                    </div>
                </div>

                <dl class="mt-5 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-lg bg-gray-50 px-2 py-3">
                        <dt class="text-[11px] uppercase tracking-wide text-gray-500">{{ __('Progress') }}</dt>
                        <dd class="text-lg font-semibold text-gray-900">{{ number_format($top['avg_progress'], 0) }}%</dd>
                    </div>
                    <div class="rounded-lg bg-gray-50 px-2 py-3">
                        <dt class="text-[11px] uppercase tracking-wide text-gray-500">{{ __('Quiz avg') }}</dt>
                        <dd class="text-lg font-semibold text-gray-900">
                            {{ $top['avg_quiz'] !== null ? number_format($top['avg_quiz'], 0) . '%' : '—' }}
                        </dd>
                    </div>
                    <div class="rounded-lg bg-gray-50 px-2 py-3">
                        <dt class="text-[11px] uppercase tracking-wide text-gray-500">{{ __('Courses') }}</dt>
                        <dd class="text-lg font-semibold text-gray-900">{{ $top['courses'] }}</dd>
                    </div>
                </dl>

                <p class="mt-4 text-xs text-gray-500">
                    {{ __('Ranked by average progress (70%) and best quiz scores (30%). :count completed.', ['count' => $top['completed']]) }}
                </p>
            @else
                <p class="mt-5 text-sm text-gray-500">{{ __('No learner has started one of your courses yet.') }}</p>
            @endif
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    {{-- Courses that need a decision or a fix --}}
    <div class="bg-white shadow-sm sm:rounded-lg">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900">{{ __('Needs attention') }}</h3>
            <p class="text-sm text-gray-500">{{ __('Reviews waiting on you, or courses that are stalling.') }}</p>

            @if($attention->isEmpty())
                <p class="mt-5 rounded-lg border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500">
                    {{ __('Nothing needs attention right now.') }}
                </p>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach($attentionPage as $course)
                        <li class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('modules.show', $course['module']) }}"
                                        class="block truncate text-sm font-semibold text-gray-900 hover:text-amber-700">
                                        {{ $course['module']->title }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-amber-800">{{ $course['reason'] }}</p>
                                    @if($course['pending_completions'] > 0)
                                        <a href="{{ route('module-approvals.index') }}" class="mt-1 inline-block text-xs font-medium text-amber-900 underline">
                                            {{ __('Review completion requests') }} &rarr;
                                        </a>
                                    @elseif($course['pending_lessons'] > 0)
                                        <a href="{{ route('lesson-approvals.index') }}" class="mt-1 inline-block text-xs font-medium text-amber-900 underline">
                                            {{ __('Review lesson submissions') }} &rarr;
                                        </a>
                                    @endif
                                </div>
                                <span class="shrink-0 text-sm font-semibold text-amber-900">
                                    {{ number_format($course['completion_rate'], 0) }}%
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if($attentionPage->hasPages())
                    <div class="mt-4 border-t border-gray-100 pt-3">{{ $attentionPage->onEachSide(1)->links() }}</div>
                @endif
            @endif
        </div>
    </div>

    {{-- What to do next, in priority order --}}
    <div class="bg-white shadow-sm sm:rounded-lg">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900">{{ __('Recommended next steps') }}</h3>
            <p class="text-sm text-gray-500">{{ __('Based on what is happening in your courses right now.') }}</p>

            <ul class="mt-4 space-y-3">
                @foreach($recommendationsPage as $tip)
                    @php
                        $tone = match ($tip['tone'] ?? 'tip') {
                            'action' => 'border-indigo-200 bg-indigo-50',
                            'warning' => 'border-amber-200 bg-amber-50',
                            'good' => 'border-emerald-200 bg-emerald-50',
                            default => 'border-gray-200 bg-gray-50',
                        };
                    @endphp
                    <li class="rounded-lg border {{ $tone }} px-4 py-3">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <p class="text-sm text-gray-800">{{ $tip['text'] }}</p>
                            @if(!empty($tip['url']))
                                <a href="{{ $tip['url'] }}"
                                    class="shrink-0 whitespace-nowrap text-xs font-semibold text-indigo-700 hover:text-indigo-900">
                                    {{ $tip['label'] }} &rarr;
                                </a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            @if($recommendationsPage->hasPages())
                <div class="mt-4 border-t border-gray-100 pt-3">{{ $recommendationsPage->onEachSide(1)->links() }}</div>
            @endif
        </div>
    </div>
</div>

