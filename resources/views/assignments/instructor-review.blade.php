<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('Review') }}: {{ $assignment->title }}</h2></x-slot>
    <div class="py-8"><div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
        <a class="text-indigo-600 hover:underline" href="{{ route('coursework.index', $assignment->module) }}">&larr; {{ __('Course assignments') }}</a>
        <section class="rounded-lg border border-indigo-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ __('Assignment brief') }}</p><h3 class="mt-1 text-lg font-semibold">{{ $assignment->title }}</h3><p class="mt-2 whitespace-pre-wrap text-sm text-gray-700">{{ $assignment->instructions ?: __('No written instructions.') }}</p>@if($assignment->attachment_path)<a class="mt-3 inline-flex text-sm font-medium text-indigo-600 hover:underline" href="{{ route('coursework.brief.download', $assignment) }}">{{ __('Download question sheet') }} · {{ $assignment->attachment_name }}</a>@endif<p class="mt-2 text-xs text-gray-500">{{ __('Deadline') }}: {{ $assignment->due_at?->format('M d, Y H:i') ?? __('No deadline') }}</p></section>
        @if (session('status'))<div class="rounded bg-green-50 p-3 text-green-800">{{ session('status') }}</div>@endif
        @forelse($assignment->submissions as $submission)
        <section class="bg-white rounded-lg shadow p-6"><div class="flex justify-between gap-4"><div><h3 class="font-semibold">{{ $submission->learner->name }}</h3><a class="text-indigo-600 underline" href="{{ route('submissions.download', $submission) }}">{{ $submission->original_filename }}</a><p class="mt-1 text-sm text-gray-500">{{ __('Status') }}: {{ ucfirst(str_replace('_', ' ', $submission->status)) }} · {{ __('Submitted') }} {{ $submission->created_at->format('M d, Y H:i') }}</p>@if($submission->learner_note)<p class="mt-2">{{ __('Learner note') }}: {{ $submission->learner_note }}</p>@endif</div></div>
            @php($peerReviewPending = $assignment->peer_review_enabled && $submission->peerReviews->contains(fn ($review) => ! in_array($review->status, ['approved', 'rejected'], true)))
            <form method="POST" action="{{ route('submissions.grade', $submission) }}" x-data="{ overridePeer: false }" class="mt-4 space-y-3">
                @csrf @method('PATCH')
                @if($peerReviewPending)
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                        <p>{{ __('Peer reviews are still pending or unmoderated. Moderate them below, or override if a peer reviewer is unresponsive.') }}</p>
                        <label class="mt-2 inline-flex items-center gap-2 font-medium cursor-pointer">
                            <input type="checkbox" name="override_peer_review" value="1" x-model="overridePeer" class="rounded border-amber-400 text-indigo-600 focus:ring-indigo-500">
                            <span>{{ __('Override stalled peer review and grade now') }}</span>
                        </label>
                    </div>
                @endif
                <div class="grid sm:grid-cols-[12rem_1fr_auto] gap-3 items-end">
                    <label class="text-sm">{{ __('Pass or fail') }}<select name="result" required class="mt-1 w-full rounded border-gray-300"><option value="">{{ __('Select result') }}</option><option value="pass">{{ __('Pass') }}</option><option value="fail">{{ __('Fail') }}</option></select></label>
                    <label class="text-sm">{{ __('Instructor feedback') }}<input name="instructor_feedback" value="{{ $submission->instructor_feedback }}" class="mt-1 w-full rounded border-gray-300"></label>
                    <button @if($peerReviewPending) :disabled="!overridePeer" @endif class="rounded bg-indigo-600 px-4 py-2 text-white disabled:cursor-not-allowed disabled:opacity-50">{{ __('Save result') }}</button>
                </div>
            </form>
            @foreach($submission->peerReviews as $review)<div class="mt-4 rounded border p-4"><p class="font-medium">{{ __('Peer feedback from') }} {{ $review->reviewer->name }} · {{ ucfirst($review->status) }}</p><p class="my-2 whitespace-pre-wrap">{{ $review->feedback ?: __('Awaiting feedback') }}</p>@if($review->feedback)<form method="POST" action="{{ route('peer-reviews.moderate', $review) }}" class="flex gap-2">@csrf @method('PATCH')<input name="instructor_note" placeholder="{{ __('Instructor note') }}" class="flex-1 rounded border-gray-300"><button name="status" value="approved" class="rounded bg-green-700 px-3 py-2 text-white">{{ __('Approve') }}</button><button name="status" value="rejected" class="rounded bg-red-700 px-3 py-2 text-white">{{ __('Reject') }}</button></form>@endif</div>@endforeach
        </section>
        @empty <p class="rounded bg-white p-6 text-gray-500">{{ __('No learner submissions yet.') }}</p> @endforelse
    </div></div>
</x-app-layout>
