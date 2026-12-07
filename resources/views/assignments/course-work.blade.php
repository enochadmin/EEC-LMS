<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('Course assignments') }}: {{ $module->title }}</h2></x-slot>
    <div class="py-8"><div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <a class="text-indigo-600 hover:underline" href="{{ route('modules.show', $module) }}">&larr; {{ __('Back to course') }}</a>
        @if (session('status'))<div class="rounded bg-green-50 p-3 text-green-800">{{ session('status') }}</div>@endif
        @if (session('error'))<div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">{{ session('error') }}</div>@endif
        @if ($canManage && ($module->assignment_submission_required || $module->peer_feedback_required))
        <section class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-lg mb-4">{{ __('Create assignment') }}</h3>
            <form method="POST" enctype="multipart/form-data" action="{{ route('coursework.store', $module) }}" class="space-y-4">@csrf
                <div><label class="block text-sm font-medium">{{ __('Assignment title') }} <span class="text-red-500">*</span></label><input name="title" value="{{ old('title') }}" required class="mt-1 w-full rounded-xl border-gray-300">@error('title')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror</div>
                <div><label class="block text-sm font-medium">{{ __('Questions and instructions') }}</label><textarea name="instructions" rows="5" class="mt-1 w-full rounded-xl border-gray-300">{{ old('instructions') }}</textarea>@error('instructions')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror</div>
                <div><label class="block text-sm font-medium">{{ __('Question sheet attachment (optional)') }}</label><input type="file" name="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx" class="mt-1 block w-full text-sm">@error('attachment')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror<p class="mt-1 text-xs text-gray-500">{{ __('PDF, Word, Excel, or PowerPoint; maximum 20 MB.') }}</p></div>
                <div class="grid sm:grid-cols-2 gap-4"><div><label class="block text-sm font-medium">{{ __('Submission deadline') }} <span class="text-red-500">*</span></label><input type="datetime-local" name="due_at" value="{{ old('due_at') }}" required min="{{ now()->format('Y-m-d\\TH:i') }}" class="mt-1 w-full rounded-xl border-gray-300">@error('due_at')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror</div>
                    @if($module->peer_feedback_required && $module->assignment_submission_required)<div><label class="block text-sm font-medium">{{ __('Peer reviews needed') }}</label><input type="number" name="peer_reviews_required" min="1" max="5" value="1" class="mt-1 w-full rounded border-gray-300"><input type="hidden" name="peer_review_enabled" value="1"><p class="mt-2 text-xs font-medium text-brand-700">{{ __('Peer review is mandatory because it is enabled on this course.') }}</p></div>@endif
                </div>
                <button class="rounded-xl bg-indigo-600 px-5 py-2.5 font-semibold text-white hover:bg-indigo-700">{{ __('Publish assignment') }}</button>
            </form>
        </section>
        @elseif ($canManage)
        <section class="rounded-lg border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <h3 class="font-semibold">{{ __('Assignment settings are off for this course') }}</h3>
            <p class="mt-1">{{ __('Edit the course and enable assignment submissions or peer feedback before creating learner assignments.') }}</p>
            <a class="mt-3 inline-flex font-medium text-indigo-700 hover:underline" href="{{ route('modules.edit', $module) }}">{{ __('Edit course settings') }} &rarr;</a>
        </section>
        @endif
        <section class="bg-white rounded-lg shadow divide-y">
            @forelse($module->courseAssignments as $assignment)
                <article class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"><div><h3 class="font-semibold">{{ $assignment->title }}</h3><p class="text-sm text-gray-500">{{ __('Due') }}: {{ $assignment->due_at?->format('M d, Y H:i') ?? __('No due date') }} · {{ $assignment->submissions_count }} {{ __('submissions') }}</p></div><a class="text-indigo-600 hover:underline" href="{{ route(auth()->user()->can('assign modules') ? 'coursework.review' : 'coursework.show', $assignment) }}">{{ auth()->user()->can('assign modules') ? __('Review submissions') : __('Open assignment') }} &rarr;</a></article>
            @empty <p class="p-5 text-gray-500">{{ __('No assignments have been created yet.') }}</p> @endforelse
        </section>
    </div></div>
</x-app-layout>
