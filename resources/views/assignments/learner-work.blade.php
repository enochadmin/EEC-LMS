<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ $assignment->title }}</h2></x-slot>
    <div class="py-8"><div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <a class="text-indigo-600 hover:underline" href="{{ route('modules.show', $assignment->module) }}">&larr; {{ $assignment->module->title }}</a>
        @if (session('status'))<div class="rounded bg-green-50 p-3 text-green-800">{{ session('status') }}</div>@endif
        <section class="bg-white rounded-lg shadow p-6"><p class="whitespace-pre-wrap text-gray-700">{{ $assignment->instructions ?: __('No additional instructions.') }}</p>@if($assignment->attachment_path)<a class="mt-4 inline-flex items-center gap-2 rounded-lg bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100" href="{{ route('coursework.brief.download', $assignment) }}">{{ __('Download question sheet') }} · {{ $assignment->attachment_name }}</a>@endif<p class="mt-3 text-sm {{ $assignment->due_at && now()->greaterThan($assignment->due_at) ? 'text-red-600' : 'text-gray-500' }}">{{ __('Due') }}: {{ $assignment->due_at?->format('M d, Y H:i') ?? __('No due date') }} @if($assignment->due_at && now()->greaterThan($assignment->due_at)) · {{ __('Deadline passed') }} @endif</p></section>
        @if($assignment->module->assignment_submission_required)
        <section class="bg-white rounded-lg shadow p-6"><h3 class="font-semibold text-lg">{{ __('Your submission') }}</h3>
            @if($submission)<p class="mt-2 text-sm">{{ __('Submitted file') }}: <a class="text-indigo-600 underline" href="{{ route('submissions.download', $submission) }}">{{ $submission->original_filename }}</a> · {{ __('Status') }}: {{ ucfirst(str_replace('_', ' ', $submission->status)) }}</p><p class="mt-1 text-xs text-gray-500">{{ __('Submitted :date', ['date' => $submission->created_at->format('M d, Y H:i')]) }}</p>@endif
            @if(!$submission || $submission->status !== 'passed')
            <form method="POST" enctype="multipart/form-data" action="{{ route('coursework.submit', $assignment) }}" class="mt-4 space-y-3">@csrf
                <label class="block text-sm font-medium">{{ __('Your answer file: PDF, Word, Excel, or PowerPoint (max 20 MB)') }}<input type="file" name="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx" class="mt-1 block w-full text-sm"></label>
                @error('file')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                <label class="block text-sm font-medium">{{ __('Note for your instructor') }}<textarea name="learner_note" rows="2" class="mt-1 w-full rounded border-gray-300">{{ old('learner_note', $submission?->learner_note) }}</textarea></label>
                <button class="rounded bg-indigo-600 px-4 py-2 text-white">{{ $submission ? ($submission->status === 'failed' ? __('Resubmit assignment') : __('Replace submission')) : __('Submit assignment') }}</button>
            </form>@endif
            @if($submission && $submission->peerReviews->isNotEmpty())
                <div class="mt-5 border-t pt-4"><h4 class="font-semibold">{{ __('Peer feedback on your submission') }}</h4>@foreach($submission->peerReviews as $review)<article class="mt-3 rounded-lg border bg-gray-50 p-4"><p class="text-xs font-medium uppercase text-gray-500">{{ __('Peer review') }} · {{ ucfirst($review->status) }}</p><p class="mt-2 whitespace-pre-wrap text-sm text-gray-800">{{ $review->feedback ?: __('Feedback is still pending.') }}</p>@if($review->instructor_note)<p class="mt-2 text-sm text-indigo-700">{{ __('Instructor note') }}: {{ $review->instructor_note }}</p>@endif</article>@endforeach</div>
            @endif
            @if($submission?->result)<div class="mt-4 rounded-lg {{ $submission->result === 'pass' ? 'bg-green-50 text-green-900' : 'bg-amber-50 text-amber-900' }} p-4"><strong>{{ __('Instructor result') }}: {{ strtoupper($submission->result) }}</strong>@if($submission->instructor_feedback)<p class="mt-1">{{ $submission->instructor_feedback }}</p>@endif</div>@endif
        </section>@endif
        @foreach($peerReviews as $review)
        <section class="bg-white rounded-lg shadow p-6"><h3 class="font-semibold">{{ __('Peer review requested') }}</h3><p class="mt-2 text-sm">{{ __('Review') }}: {{ $review->submission->learner->name }} · <a class="text-indigo-600 underline" href="{{ route('submissions.download', $review->submission) }}">{{ $review->submission->original_filename }}</a></p>
            @if($review->status === 'assigned')<form method="POST" action="{{ route('peer-reviews.submit', $review) }}" class="mt-3 space-y-3">@csrf<textarea name="feedback" required minlength="5" rows="4" placeholder="{{ __('Share specific, constructive feedback') }}" class="w-full rounded border-gray-300"></textarea><button class="rounded bg-indigo-600 px-4 py-2 text-white">{{ __('Send feedback') }}</button></form>@else<p class="mt-3 whitespace-pre-wrap">{{ $review->feedback }}</p>@endif
        </section>@endforeach
        @if($assignment->module->peer_feedback_required)
        <section class="bg-white rounded-lg shadow p-6"><h3 class="font-semibold text-lg">{{ __('Assignment discussion and feedback') }}</h3>
            @foreach($discussions as $discussion)<article class="mt-4 border-b pb-4"><p class="font-medium">{{ $discussion->creator->name }}</p><p class="whitespace-pre-wrap">{{ $discussion->body }}</p>@foreach($discussion->comments as $comment)<div class="ml-4 mt-2 border-l-2 pl-3"><span class="font-medium text-sm">{{ $comment->creator->name }}</span><p>{{ $comment->body }}</p></div>@endforeach
                <form method="POST" action="{{ route('coursework.comments.store', $discussion) }}" class="mt-3 flex gap-2">@csrf<input name="body" required placeholder="{{ __('Write a comment') }}" class="flex-1 rounded border-gray-300"><button class="text-indigo-600">{{ __('Comment') }}</button></form>
            </article>@endforeach
            <form method="POST" action="{{ route('coursework.discuss', $assignment) }}" class="mt-5 space-y-2">@csrf<textarea name="body" required rows="3" placeholder="{{ __('Start a discussion or share feedback') }}" class="w-full rounded border-gray-300"></textarea><button class="rounded bg-indigo-600 px-4 py-2 text-white">{{ __('Post') }}</button></form>
        </section>@endif
    </div></div>
</x-app-layout>
