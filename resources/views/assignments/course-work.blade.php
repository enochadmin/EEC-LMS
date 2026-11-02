<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold text-gray-800">{{ __('Course assignments') }}: {{ $module->title }}</h2></x-slot>
    <div class="py-8"><div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <a class="text-indigo-600 hover:underline" href="{{ route('modules.show', $module) }}">&larr; {{ __('Back to course') }}</a>
        @if (session('status'))<div class="rounded bg-green-50 p-3 text-green-800">{{ session('status') }}</div>@endif
        @can('assign modules')
        <section class="bg-white rounded-lg shadow p-6">
            <h3 class="font-semibold text-lg mb-4">{{ __('Create assignment') }}</h3>
            <form method="POST" action="{{ route('coursework.store', $module) }}" class="space-y-4">@csrf
                <div><label class="block text-sm font-medium">{{ __('Title') }}</label><input name="title" required class="mt-1 w-full rounded border-gray-300">@error('title')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror</div>
                <div><label class="block text-sm font-medium">{{ __('Instructions') }}</label><textarea name="instructions" rows="4" class="mt-1 w-full rounded border-gray-300"></textarea></div>
                <div class="grid sm:grid-cols-2 gap-4"><div><label class="block text-sm font-medium">{{ __('Due date') }}</label><input type="datetime-local" name="due_at" class="mt-1 w-full rounded border-gray-300"></div>
                    @if($module->peer_feedback_required && $module->assignment_submission_required)<div><label class="block text-sm font-medium">{{ __('Peer reviews needed') }}</label><input type="number" name="peer_reviews_required" min="1" max="5" value="1" class="mt-1 w-full rounded border-gray-300"><label class="mt-2 inline-flex gap-2 text-sm"><input type="checkbox" name="peer_review_enabled" value="1" checked>{{ __('Enable peer review for this assignment') }}</label></div>@endif
                </div>
                <button class="rounded bg-indigo-600 px-4 py-2 text-white">{{ __('Create assignment') }}</button>
            </form>
        </section>
        @endcan
        <section class="bg-white rounded-lg shadow divide-y">
            @forelse($module->courseAssignments as $assignment)
                <article class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"><div><h3 class="font-semibold">{{ $assignment->title }}</h3><p class="text-sm text-gray-500">{{ __('Due') }}: {{ $assignment->due_at?->format('M d, Y H:i') ?? __('No due date') }} · {{ $assignment->submissions_count }} {{ __('submissions') }}</p></div><a class="text-indigo-600 hover:underline" href="{{ route(auth()->user()->can('assign modules') ? 'coursework.review' : 'coursework.show', $assignment) }}">{{ auth()->user()->can('assign modules') ? __('Review submissions') : __('Open assignment') }} &rarr;</a></article>
            @empty <p class="p-5 text-gray-500">{{ __('No assignments have been created yet.') }}</p> @endforelse
        </section>
    </div></div>
</x-app-layout>
