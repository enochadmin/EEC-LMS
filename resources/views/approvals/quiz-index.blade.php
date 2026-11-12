@php
    $tabs = [
        'pending_review' => __('Pending Approval'),
        'passed' => __('Passed'),
        'failed' => __('Failed'),
        'all' => __('All Results'),
    ];

    $scopes = [
        'all' => __('All Quizzes'),
        'lesson' => __('Lesson Quizzes (Required for Lesson)'),
        'module' => __('Module Final Quizzes'),
    ];

    $statusStyles = [
        'pending_review' => ['bg-warning-50 text-warning-700', __('Pending Approval')],
        'passed' => ['bg-success-50 text-success-700', __('Passed')],
        'failed' => ['bg-error-50 text-error-700', __('Failed')],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Quiz Approvals & Results') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto w-full max-w-[1400px] space-y-6 px-4 sm:px-6 lg:px-8">

            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-600">{{ __('Approvals & Grading') }}</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-800">{{ __('Quiz Approvals & Results') }}</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $isAdmin
                            ? __('Review pending quiz attempts, approve lesson-required quizzes, and inspect learner results anytime.')
                            : __('Review quiz attempts for the courses you manage, approve lesson-required quizzes, and inspect results anytime.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-600 shadow-theme-xs">
                        <span class="h-2 w-2 rounded-full bg-warning-500"></span>
                        {{ __(':count awaiting review', ['count' => $counts['pending_review']]) }}
                    </span>
                </div>
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ session('error') }}</div>
            @endif

            {{-- Summary cards --}}
            <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-sm text-gray-500">{{ __('Pending Approval') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-800">{{ number_format($counts['pending_review']) }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-sm text-gray-500">{{ __('Passed') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-800">{{ number_format($counts['passed']) }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-sm text-gray-500">{{ __('Failed') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-800">{{ number_format($counts['failed']) }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-sm text-gray-500">{{ __('Total Submitted') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-800">{{ number_format($counts['all']) }}</p>
                </div>
            </div>

            {{-- Filters & Table --}}
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs">
                <div class="flex flex-col gap-3 border-b border-gray-100 p-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap gap-1">
                        @foreach($tabs as $key => $label)
                            <a href="{{ route('quiz-approvals.index', array_filter(['status' => $key, 'scope' => $scope, 'search' => $search ?: null])) }}"
                               class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition
                                      {{ $status === $key ? 'bg-brand-50 text-brand-700' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-800' }}">
                                {{ $label }}
                                <span class="rounded-full px-1.5 py-0.5 text-[11px] font-semibold {{ $status === $key ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $counts[$key] }}
                                </span>
                            </a>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('quiz-approvals.index') }}" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="status" value="{{ $status }}">
                        <select name="scope" onchange="this.form.submit()"
                                class="rounded-lg border border-gray-300 bg-white py-2 pl-3 pr-8 text-sm text-gray-700 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                            @foreach($scopes as $scopeKey => $scopeLabel)
                                <option value="{{ $scopeKey }}" @selected($scope === $scopeKey)>{{ $scopeLabel }}</option>
                            @endforeach
                        </select>
                        <input type="search" name="search" value="{{ $search }}"
                               placeholder="{{ __('Search learner, quiz, lesson…') }}"
                               class="w-full sm:w-56 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20" />
                        <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            {{ __('Search') }}
                        </button>
                    </form>
                </div>

                <div class="divide-y divide-gray-100">
                    @forelse($attempts as $attempt)
                        @php
                            $pill = $statusStyles[$attempt->status] ?? ['bg-gray-100 text-gray-700', ucfirst((string) $attempt->status)];
                            $quiz = $attempt->quiz;
                            $isLessonQuiz = $quiz && $quiz->lesson_id !== null;
                        @endphp
                        <div class="px-4 py-4 sm:px-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('quiz-approvals.show', $attempt) }}"
                                       class="text-sm font-semibold text-gray-900 hover:text-brand-700 hover:underline">
                                        {{ $attempt->user?->name ?? __('Removed learner') }}
                                    </a>
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $pill[0] }}">{{ $pill[1] }}</span>
                                    @if($isLessonQuiz)
                                        <span class="inline-flex rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">
                                            {{ __('Lesson Quiz (Required for Lesson)') }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600">
                                            {{ __('Module Final Quiz') }}
                                        </span>
                                    @endif
                                </div>

                                <p class="mt-1 text-sm text-gray-800">
                                    <a href="{{ route('quiz-approvals.show', $attempt) }}" class="font-medium text-brand-700 hover:underline">
                                        {{ $quiz?->title ?? __('Quiz removed') }}
                                    </a>
                                    @if($quiz?->lesson)
                                        <span class="text-gray-400">·</span>
                                        <span class="text-gray-600">{{ __('Lesson:') }} {{ $quiz->lesson->title }}</span>
                                    @endif
                                    @if($quiz?->module)
                                        <span class="text-gray-400">·</span>
                                        <span class="text-gray-500">{{ $quiz->module->title }}</span>
                                    @endif
                                </p>

                                <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500">
                                    <span>{{ __('Score:') }} <strong class="text-gray-800">{{ $attempt->score !== null ? round((float) $attempt->score) . '%' : __('Pending') }}</strong> ({{ __('Pass:') }} {{ $quiz?->passing_score ?? 0 }}%)</span>
                                    <span>{{ __('Attempt #') }}{{ $attempt->attempt_number }}</span>
                                    <span>{{ __('Submitted:') }} {{ $attempt->submitted_at?->format('j M Y, H:i') ?? '—' }}</span>
                                    <span>{{ __('Dept:') }} {{ $attempt->user?->department?->name ?? '—' }}</span>
                                </div>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <a href="{{ route('quiz-approvals.show', $attempt) }}"
                                   class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 whitespace-nowrap">
                                    {{ __('View Attempt & Results') }}
                                </a>

                                @if($attempt->status === 'pending_review')
                                    <form action="{{ route('quiz-approvals.approve', $attempt) }}" method="POST"
                                          onsubmit="return confirm('{{ __('Approve this quiz attempt as passed?') }}');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-semibold text-white shadow-theme-xs transition hover:bg-brand-700 whitespace-nowrap">
                                            {{ __('Approve') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-16 text-center">
                            <p class="text-sm font-semibold text-gray-800">{{ __('No quiz attempts found') }}</p>
                            <p class="mt-1 text-sm text-gray-500">{{ __('Submitted learner quiz attempts will appear here for review and grading.') }}</p>
                        </div>
                    @endforelse
                </div>

                <x-dash.pager :paginator="$attempts" />
            </div>
        </div>
    </div>
</x-app-layout>
