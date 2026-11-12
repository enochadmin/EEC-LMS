@php
    use App\Models\LessonTimeSession;

    $requestedAt = $completion->submitted_at ?? $completion->created_at;
    $openedAt = $completion->first_opened_at ?? $sessions->first()?->opened_at;
    $elapsedSeconds = $completion->elapsed_seconds ?? $sessions->first()?->elapsed_seconds;
    $activeSeconds = max((int) ($completion->active_seconds ?? 0), (int) $lessonLogSeconds);
    $estimatedMinutes = (int) ($completion->lesson?->estimated_minutes ?? 0);

    $statusBadge = match ($completion->status) {
        'approved' => 'bg-success-50 text-success-700 border-success-200',
        'rejected' => 'bg-error-50 text-error-700 border-error-200',
        default => 'bg-warning-50 text-warning-700 border-warning-200',
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Lesson Approval Details') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto w-full max-w-[1280px] space-y-6 px-4 sm:px-6 lg:px-8">

            {{-- Breadcrumb & Header --}}
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <a href="{{ route('lesson-approvals.index', ['status' => $completion->status]) }}"
                       class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand-800 hover:underline">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        {{ __('Back to Lesson Approvals') }}
                    </a>
                    <div class="mt-2 flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight text-gray-900">
                            {{ $completion->lesson?->title ?? __('Lesson removed') }}
                        </h1>
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusBadge }}">
                            {{ ucfirst($completion->status) }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ __('Course:') }} <span class="font-medium text-gray-700">{{ $completion->module?->title ?? __('—') }}</span>
                        @if($completion->module?->category)
                            · {{ $completion->module->category->name }}
                        @endif
                    </p>
                </div>

                @if($completion->status === 'pending')
                    <div class="flex flex-wrap items-center gap-2.5" x-data="{ rejecting: false }">
                        <form action="{{ route('lesson-completions.approve', $completion) }}" method="POST"
                              onsubmit="return confirm('{{ __('Approve this lesson completion?') }}');">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 whitespace-nowrap">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                {{ __('Approve Lesson') }}
                            </button>
                        </form>

                        <button type="button" @click="rejecting = !rejecting"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-error-300 bg-white px-4 py-2 text-sm font-semibold text-error-600 transition hover:bg-error-50 whitespace-nowrap">
                            {{ __('Reject') }}
                        </button>

                        <div x-show="rejecting" x-cloak class="w-full mt-2 rounded-xl border border-error-200 bg-error-50/70 p-4">
                            <form action="{{ route('lesson-completions.reject', $completion) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <label for="reject-reason" class="block text-xs font-semibold uppercase tracking-wider text-error-700">
                                    {{ __('Reason for rejection') }}
                                </label>
                                <textarea id="reject-reason" name="reason" rows="2" required maxlength="1000"
                                          placeholder="{{ __('Explain what the learner needs to review or complete…') }}"
                                          class="mt-1.5 w-full rounded-lg border border-error-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-error-500 focus:outline-none focus:ring-2 focus:ring-error-500/20"></textarea>
                                <div class="mt-2 flex items-center justify-end gap-2">
                                    <button type="button" @click="rejecting = false"
                                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                        {{ __('Cancel') }}
                                    </button>
                                    <button type="submit"
                                            class="rounded-lg bg-error-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-error-700">
                                        {{ __('Confirm Rejection') }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Rush / Instant Completion Flag Banner --}}
            @if($completion->rush_flag === 'instant')
                <div class="rounded-2xl border border-error-300 bg-error-50 p-4 sm:p-5 flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-error-100 text-error-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h16.9a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-error-900">{{ __('Flagged: Instant Lesson Completion') }}</h3>
                        <p class="mt-0.5 text-sm text-error-800">
                            {{ $completion->rush_reason ?? __('The learner opened this lesson and pressed Complete Lesson almost immediately.') }}
                        </p>
                    </div>
                </div>
            @elseif($completion->rush_flag === 'fast')
                <div class="rounded-2xl border border-warning-300 bg-warning-50 p-4 sm:p-5 flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-warning-100 text-warning-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-warning-900">{{ __('Flagged: Unusually Fast Completion') }}</h3>
                        <p class="mt-0.5 text-sm text-warning-800">
                            {{ $completion->rush_reason ?? __('The learner spent significantly less time than expected for this lesson.') }}
                        </p>
                    </div>
                </div>
            @endif

            {{-- Learner & Timing Summary Cards --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Learner') }}</p>
                    <p class="mt-1.5 text-base font-bold text-gray-900">{{ $completion->user?->name ?? __('Removed learner') }}</p>
                    <p class="text-xs text-gray-500">{{ $completion->user?->email ?? '—' }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Dept:') }} {{ $completion->user?->department?->name ?? __('—') }}</p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Time to Complete (Open → Submit)') }}</p>
                    <p class="mt-1.5 text-2xl font-bold {{ $completion->rush_flag === 'instant' ? 'text-error-600' : ($completion->rush_flag === 'fast' ? 'text-warning-600' : 'text-gray-900') }}">
                        {{ $elapsedSeconds !== null ? LessonTimeSession::formatDuration($elapsedSeconds) : __('Not recorded') }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ __('Opened:') }} {{ $openedAt?->format('j M Y, H:i:s') ?? __('—') }}
                    </p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Active Reading / Viewing Time') }}</p>
                    <p class="mt-1.5 text-2xl font-bold text-gray-900">
                        {{ LessonTimeSession::formatDuration($activeSeconds) }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ __('Est. duration:') }} {{ $estimatedMinutes > 0 ? $estimatedMinutes . ' min' : __('Not set') }}
                        · {{ __('Course total:') }} {{ LessonTimeSession::formatDuration($moduleLogSeconds) }}
                    </p>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Approval Requested Time') }}</p>
                    <p class="mt-1.5 text-base font-bold text-gray-900">
                        {{ $requestedAt?->format('j M Y, H:i:s') ?? __('—') }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $requestedAt?->diffForHumans() ?? '—' }}
                    </p>
                    @if($completion->reviewed_at)
                        <p class="mt-1 text-xs text-gray-500">
                            {{ __('Decided:') }} {{ $completion->reviewed_at->format('j M Y, H:i') }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                {{-- 1. Assignments Uploaded & Feedback Given --}}
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs">
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <h2 class="text-base font-semibold text-gray-900">{{ __('Assignments Uploaded & Feedback') }}</h2>
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">
                            {{ $assignments->count() }} {{ trans_choice('assignment|assignments', $assignments->count()) }}
                        </span>
                    </div>

                    @if($assignments->isEmpty())
                        <p class="mt-4 text-sm text-gray-500">{{ __('No assignments are configured for this course.') }}</p>
                    @else
                        <div class="mt-4 space-y-4">
                            @foreach($assignments as $assignment)
                                @php $submission = $assignment->submissions->first(); @endphp
                                <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">{{ $assignment->title }}</p>
                                            @if($assignment->due_at)
                                                <p class="text-xs text-gray-500">{{ __('Due:') }} {{ $assignment->due_at->format('j M Y, H:i') }}</p>
                                            @endif
                                        </div>
                                        @if($submission)
                                            @php
                                                $resClass = match ($submission->result) {
                                                    'pass' => 'bg-success-50 text-success-700',
                                                    'fail' => 'bg-error-50 text-error-700',
                                                    default => 'bg-warning-50 text-warning-700',
                                                };
                                            @endphp
                                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $resClass }}">
                                                {{ $submission->result ? ucfirst($submission->result) : __('Submitted (Pending review)') }}
                                            </span>
                                        @else
                                            <span class="rounded-full bg-gray-200 px-2.5 py-0.5 text-xs font-medium text-gray-600">
                                                {{ __('Not uploaded') }}
                                            </span>
                                        @endif
                                    </div>

                                    @if($submission)
                                        <div class="mt-3 space-y-2 text-xs text-gray-700">
                                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white border border-gray-200 px-3 py-2">
                                                <span class="font-medium truncate">{{ $submission->original_filename }}</span>
                                                <a href="{{ route('submissions.download', $submission) }}"
                                                   class="font-semibold text-brand-700 hover:underline whitespace-nowrap">
                                                    {{ __('Download file') }}
                                                </a>
                                            </div>

                                            @if($submission->learner_note)
                                                <p><span class="font-semibold text-gray-600">{{ __('Learner note:') }}</span> {{ $submission->learner_note }}</p>
                                            @endif

                                            @if($submission->instructor_feedback)
                                                <div class="rounded-lg border border-brand-100 bg-brand-50/50 p-2.5">
                                                    <p class="font-semibold text-brand-900">
                                                        {{ __('Instructor feedback') }}
                                                        @if($submission->reviewer)
                                                            <span class="font-normal text-brand-700">({{ $submission->reviewer->name }})</span>
                                                        @endif
                                                    </p>
                                                    <p class="mt-1 text-gray-700">{{ $submission->instructor_feedback }}</p>
                                                </div>
                                            @else
                                                <p class="text-gray-500 italic">{{ __('No instructor feedback given yet.') }}</p>
                                            @endif

                                            @if($submission->peerReviews->isNotEmpty())
                                                <div class="pt-1 space-y-1">
                                                    <p class="font-semibold text-gray-600">{{ __('Peer feedback:') }}</p>
                                                    @foreach($submission->peerReviews as $peer)
                                                        <p class="rounded bg-white px-2.5 py-1.5 border border-gray-200">
                                                            <span class="font-medium">{{ $peer->reviewer?->name ?? __('Peer') }}:</span>
                                                            {{ $peer->feedback ?: __('No comment') }}
                                                        </p>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- 2. Previous Modules Completed (Related to This Course) --}}
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs space-y-5">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-3">
                            {{ __('Previous Modules Completed (Related to This Course)') }}
                        </h2>

                        {{-- Required Prerequisites --}}
                        @if($completion->module && $completion->module->prerequisites->isNotEmpty())
                            <div class="mt-4">
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Course Prerequisites') }}</p>
                                <div class="mt-2 space-y-2">
                                    @foreach($completion->module->prerequisites as $prereq)
                                        @php
                                            $pApproval = $prereqApprovals->get($prereq->id);
                                            $pProgress = $prereqProgress->get($prereq->id);
                                            $isDone = ($pApproval && $pApproval->status === 'approved') || ($pProgress && (float) $pProgress->percentage >= 100);
                                        @endphp
                                        <div class="flex items-center justify-between rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">
                                            <div class="min-w-0">
                                                <p class="font-medium text-gray-900 truncate">{{ $prereq->title }}</p>
                                                <p class="text-xs text-gray-500">{{ $prereq->category?->name ?? __('General') }}</p>
                                            </div>
                                            @if($isDone)
                                                <span class="rounded-full bg-success-50 px-2.5 py-0.5 text-xs font-semibold text-success-700 whitespace-nowrap">
                                                    {{ __('Completed') }}
                                                    @if($pApproval?->approved_at)
                                                        · {{ $pApproval->approved_at->format('j M Y') }}
                                                    @endif
                                                </span>
                                            @else
                                                <span class="rounded-full bg-warning-50 px-2.5 py-0.5 text-xs font-semibold text-warning-700 whitespace-nowrap">
                                                    {{ __('Not completed') }}
                                                </span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Other Completed Courses --}}
                        <div class="mt-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Completed Courses by Learner') }}</p>
                            @if($previousCompletedModules->isEmpty())
                                <p class="mt-2 text-sm text-gray-500">{{ __('This learner has not completed any previous modules yet.') }}</p>
                            @else
                                <div class="mt-2 space-y-2">
                                    @foreach($previousCompletedModules as $prev)
                                        @php
                                            $sameCategory = $completion->module && $prev->module && $prev->module->category_id === $completion->module->category_id;
                                        @endphp
                                        <div class="flex items-center justify-between rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <p class="font-medium text-gray-900 truncate">{{ $prev->module?->title ?? __('Course') }}</p>
                                                    @if($sameCategory)
                                                        <span class="rounded bg-brand-50 px-1.5 py-0.5 text-[11px] font-semibold text-brand-700">{{ __('Same category') }}</span>
                                                    @endif
                                                </div>
                                                <p class="text-xs text-gray-500">{{ $prev->module?->category?->name ?? __('General') }}</p>
                                            </div>
                                            <span class="text-xs font-medium text-gray-600 whitespace-nowrap">
                                                {{ $prev->approved_at?->format('j M Y') ?? __('Approved') }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Lesson Progression in This Course --}}
                    <div class="border-t border-gray-100 pt-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ __('Lesson Progression in This Course') }}</p>
                        <div class="mt-2 space-y-1.5">
                            @foreach($courseLessons as $courseLesson)
                                @php $lc = $lessonCompletionMap->get($courseLesson->id); @endphp
                                <div class="flex items-center justify-between rounded-lg px-3 py-2 text-xs {{ $courseLesson->id === $completion->lesson_id ? 'bg-brand-50/70 border border-brand-200' : 'bg-gray-50' }}">
                                    <span class="font-medium text-gray-800 truncate">
                                        {{ $loop->iteration }}. {{ $courseLesson->title }}
                                    </span>
                                    <span class="shrink-0 font-semibold {{ $lc?->status === 'approved' ? 'text-success-700' : ($lc?->status === 'pending' ? 'text-warning-700' : ($lc?->status === 'rejected' ? 'text-error-700' : 'text-gray-400')) }}">
                                        {{ $lc ? ucfirst($lc->status) : __('Not started') }}
                                        @if($lc && $lc->elapsed_seconds !== null)
                                            ({{ LessonTimeSession::formatDuration($lc->elapsed_seconds) }})
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Lesson Session Audit Trail --}}
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs">
                <h2 class="text-base font-semibold text-gray-900 border-b border-gray-100 pb-3">
                    {{ __('Lesson Open-to-Complete Session History') }}
                </h2>

                @if($sessions->isEmpty())
                    <p class="mt-4 text-sm text-gray-500">
                        {{ __('No automated open-to-submit session logs recorded yet for this submission.') }}
                    </p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-4 py-2.5 text-left">{{ __('Opened At') }}</th>
                                    <th class="px-4 py-2.5 text-left">{{ __('Submitted At') }}</th>
                                    <th class="px-4 py-2.5 text-left">{{ __('Elapsed (Open → Submit)') }}</th>
                                    <th class="px-4 py-2.5 text-left">{{ __('Active Viewing') }}</th>
                                    <th class="px-4 py-2.5 text-left">{{ __('Flag') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($sessions as $session)
                                    <tr>
                                        <td class="px-4 py-2.5 text-gray-700">{{ $session->opened_at?->format('j M Y, H:i:s') }}</td>
                                        <td class="px-4 py-2.5 text-gray-700">{{ $session->submitted_at?->format('j M Y, H:i:s') ?? __('In progress') }}</td>
                                        <td class="px-4 py-2.5 font-semibold text-gray-900">{{ LessonTimeSession::formatDuration($session->elapsed_seconds) }}</td>
                                        <td class="px-4 py-2.5 text-gray-700">{{ LessonTimeSession::formatDuration($session->active_seconds) }}</td>
                                        <td class="px-4 py-2.5">
                                            @if($session->rush_flag === 'instant')
                                                <span class="inline-flex rounded-full bg-error-50 px-2.5 py-0.5 text-xs font-semibold text-error-700">
                                                    {{ __('Instant Complete') }}
                                                </span>
                                            @elseif($session->rush_flag === 'fast')
                                                <span class="inline-flex rounded-full bg-warning-50 px-2.5 py-0.5 text-xs font-semibold text-warning-700">
                                                    {{ __('Fast') }}
                                                </span>
                                            @else
                                                <span class="inline-flex rounded-full bg-success-50 px-2.5 py-0.5 text-xs font-semibold text-success-700">
                                                    {{ __('Normal') }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
