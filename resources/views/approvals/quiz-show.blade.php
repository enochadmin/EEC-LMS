@php
    $quiz = $attempt->quiz;
    $statusBadge = match ($attempt->status) {
        'passed' => 'bg-success-50 text-success-700 border-success-200',
        'failed' => 'bg-error-50 text-error-700 border-error-200',
        default => 'bg-warning-50 text-warning-700 border-warning-200',
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Learner Quiz Attempt & Results') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto w-full max-w-[1200px] space-y-6 px-4 sm:px-6 lg:px-8">

            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <a href="{{ route('quiz-approvals.index') }}"
                       class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:underline">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        {{ __('Back to Quiz Approvals & Results') }}
                    </a>
                    <div class="mt-2 flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold text-gray-900">{{ $quiz->title }}</h1>
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusBadge }}">
                            {{ $attempt->status === 'pending_review' ? __('Pending Approval') : ucfirst((string) $attempt->status) }}
                        </span>
                        @if($quiz->lesson)
                            <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                                {{ __('Lesson Quiz') }}: {{ $quiz->lesson->title }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ __('Course:') }} <span class="font-medium text-gray-700">{{ $quiz->module?->title ?? '—' }}</span>
                        @if($quiz->module?->category)
                            · {{ $quiz->module->category->name }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if($lessonCompletion)
                        <a href="{{ route('lesson-approvals.show', $lessonCompletion) }}"
                           class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 whitespace-nowrap">
                            {{ __('View Lesson Approval') }}
                        </a>
                    @endif

                    @if($attempt->status !== 'passed')
                        <form action="{{ route('quiz-approvals.approve', $attempt) }}" method="POST"
                              onsubmit="return confirm('{{ __('Approve this quiz attempt and mark as passed?') }}');">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 whitespace-nowrap">
                                {{ __('Approve Attempt (Pass)') }}
                            </button>
                        </form>
                    @endif

                    @if($attempt->status !== 'failed')
                        <form action="{{ route('quiz-approvals.reject', $attempt) }}" method="POST"
                              onsubmit="return confirm('{{ __('Mark this quiz attempt as failed?') }}');">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="rounded-lg border border-error-300 bg-white px-4 py-2 text-sm font-semibold text-error-600 hover:bg-error-50 whitespace-nowrap">
                                {{ __('Mark Failed') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
            @endif

            {{-- Summary cards --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Learner') }}</p>
                    <p class="mt-1.5 text-base font-bold text-gray-900">{{ $attempt->user?->name ?? __('Removed learner') }}</p>
                    <p class="text-xs text-gray-500">{{ $attempt->user?->email ?? '—' }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Score') }}</p>
                    <p class="mt-1.5 text-2xl font-bold text-gray-900">
                        {{ $attempt->score !== null ? round((float) $attempt->score) . '%' : __('Pending') }}
                    </p>
                    <p class="text-xs text-gray-500">{{ __('Passing score:') }} {{ $quiz->passing_score }}%</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Attempt & Timing') }}</p>
                    <p class="mt-1.5 text-base font-bold text-gray-900">{{ __('Attempt #') }}{{ $attempt->attempt_number }}</p>
                    <p class="text-xs text-gray-500">{{ __('Submitted:') }} {{ $attempt->submitted_at?->format('j M Y, H:i') ?? '—' }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Lesson Link') }}</p>
                    @if($quiz->lesson)
                        <p class="mt-1.5 text-sm font-bold text-gray-900">{{ $quiz->lesson->title }}</p>
                        <p class="text-xs text-gray-500">
                            {{ __('Lesson status:') }} {{ $lessonCompletion ? ucfirst($lessonCompletion->status) : __('Not submitted yet') }}
                        </p>
                    @else
                        <p class="mt-1.5 text-sm font-semibold text-gray-700">{{ __('Module Final Quiz') }}</p>
                        <p class="text-xs text-gray-500">{{ __('Covers the entire course') }}</p>
                    @endif
                </div>
            </div>

            {{-- Question-by-question breakdown --}}
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs space-y-5">
                <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-3">
                    {{ __('Learner Answers & Grading') }}
                </h2>

                <div class="space-y-4">
                    @foreach($quiz->questions as $question)
                        @php
                            $answer = $userAnswers->get($question->id);
                            $isMcq = $question->type === 'multiple_choice' || $question->options->isNotEmpty();
                            $correctOption = $question->options->firstWhere('is_correct', true);
                            $isCorrectMcq = $isMcq && $answer && $correctOption && (int) $answer->selected_option_id === (int) $correctOption->id;
                        @endphp
                        <div class="rounded-xl border border-gray-200 p-4 space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ $loop->iteration }}. {{ $question->question_text }}
                                </p>
                                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">
                                    {{ $question->points ?? 1 }} {{ trans_choice('pt|pts', $question->points ?? 1) }}
                                </span>
                            </div>

                            @if($isMcq)
                                <div class="space-y-1.5 text-xs">
                                    @foreach($question->options as $option)
                                        @php
                                            $selected = $answer && (int) $answer->selected_option_id === (int) $option->id;
                                        @endphp
                                        <div class="flex items-center justify-between rounded-lg px-3 py-2 border
                                            {{ $selected && $option->is_correct ? 'border-success-300 bg-success-50 text-success-900' :
                                               ($selected && !$option->is_correct ? 'border-error-300 bg-error-50 text-error-900' :
                                               ($option->is_correct ? 'border-success-200 bg-success-50/40 text-success-800' : 'border-gray-200 bg-gray-50 text-gray-700')) }}">
                                            <span>{{ $option->option_text }}</span>
                                            <span class="font-semibold">
                                                @if($selected) {{ __('Learner choice') }} @endif
                                                @if($option->is_correct) {{ $selected ? '· ' : '' }}{{ __('Correct') }} @endif
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm text-gray-800">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Written Answer') }}</p>
                                    <p class="mt-1 whitespace-pre-line">{{ $answer?->answer_text ?: __('No answer submitted') }}</p>
                                </div>

                                @if($answer)
                                    <form action="{{ route('answers.grade', $answer) }}" method="POST" class="flex flex-wrap items-center gap-3 pt-1">
                                        @csrf
                                        <label class="text-xs font-medium text-gray-700">{{ __('Award points (0–:max):', ['max' => max(0, (int) ($question->points ?? 1))]) }}</label>
                                        <input type="number" name="points_awarded" min="0" max="{{ max(0, (int) ($question->points ?? 1)) }}"
                                               value="{{ $answer->points_awarded ?? 0 }}"
                                               class="w-24 rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm">
                                        <button type="submit" class="rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">
                                            {{ $answer->is_graded ? __('Update Grade') : __('Save Grade') }}
                                        </button>
                                        @if($answer->is_graded)
                                            <span class="text-xs font-medium text-success-700">{{ __('Graded') }} ({{ $answer->points_awarded }} pts)</span>
                                        @else
                                            <span class="text-xs font-medium text-warning-700">{{ __('Needs grading') }}</span>
                                        @endif
                                    </form>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Attempt History --}}
            @if($attemptHistory->count() > 1)
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs">
                    <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-3">{{ __('All Attempts by This Learner') }}</h2>
                    <div class="mt-3 space-y-2">
                        @foreach($attemptHistory as $hist)
                            <div class="flex items-center justify-between rounded-lg border px-3.5 py-2.5 text-sm {{ $hist->id === $attempt->id ? 'border-brand-300 bg-brand-50/40' : 'border-gray-200' }}">
                                <div>
                                    <span class="font-semibold text-gray-900">{{ __('Attempt #') }}{{ $hist->attempt_number }}</span>
                                    <span class="text-xs text-gray-500 ml-2">{{ $hist->submitted_at?->format('j M Y, H:i') }}</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-semibold text-gray-800">{{ $hist->score !== null ? round((float) $hist->score) . '%' : '—' }}</span>
                                    <a href="{{ route('quiz-approvals.show', $hist) }}" class="text-xs font-medium text-brand-700 hover:underline">{{ __('Open') }}</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
