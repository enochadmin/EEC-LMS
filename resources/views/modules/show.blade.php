<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $module->title }}
                </h2>
                <p class="text-sm text-gray-500">
                    {{ $module->category?->name ?? __('Uncategorized') }} &bull;
                    {{ __('Duration: :minutes mins', ['minutes' => $module->duration_minutes ?? __('N/A')]) }} &bull;
                    {{ __(':lessons lessons', ['lessons' => $module->lessons->count()]) }} &bull;
                    {{ __(':quizzes quizzes', ['quizzes' => $module->quizzes->count()]) }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold capitalize
                    @class([
                        'bg-yellow-100 text-yellow-800' => $module->status === 'draft',
                        'bg-green-100 text-green-800' => $module->status === 'published',
                        'bg-gray-100 text-gray-800' => $module->status === 'archived',
                    ])">
                    {{ $module->status }}
                </span>
                @can('manage modules')
                    <a href="{{ route('modules.edit', $module) }}" class="text-indigo-600 hover:underline text-sm">
                        {{ __('Edit') }}
                    </a>
                    @if ($module->status !== 'published')
                        <form action="{{ route('modules.publish', $module) }}" method="POST">
                            @csrf
                            <button class="text-sm text-green-600 hover:underline">{{ __('Publish') }}</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('modules.partials.completion-card')

            @if($module->advisors->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-sm font-semibold text-gray-900">{{ __('Course support') }}</h3>
                    <p class="text-xs text-gray-500 mt-1">{{ __('Contact an advisor if you need help with this course.') }}</p>
                    <ul class="mt-3 divide-y divide-gray-100">
                        @foreach($module->advisors as $advisor)
                            <li class="py-2 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">{{ $advisor->name }}</p>
                                    <p class="text-xs text-gray-500 truncate">{{ $advisor->job_title ?: __('Instructor') }}</p>
                                </div>
                                <div class="flex items-center gap-3 text-xs">
                                    @if($advisor->phone)<span class="text-gray-500">{{ $advisor->phone }}</span>@endif
                                    @if($advisor->email)<a href="mailto:{{ $advisor->email }}" class="text-indigo-600 hover:text-indigo-800">{{ __('Email') }}</a>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if (session('status'))
                <div class="bg-green-100 border border-green-200 text-green-800 px-4 py-3 rounded">
                    {{ session('status') }}
                </div>
            @endif
            @if (session('error'))
                <div class="bg-red-100 border border-red-200 text-red-800 px-4 py-3 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                        <!-- Module introduction: videos, documents and written overview -->
                        @if ($module->youtube_link)
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ __('Introduction video') }}</h3>
                                @php
                                    preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $module->youtube_link, $matches);
                                    $youtubeId = $matches[1] ?? null;
                                @endphp
                                <div class="w-full aspect-video rounded-md overflow-hidden bg-black">
                                    @if ($youtubeId)
                                        <iframe src="https://www.youtube.com/embed/{{ $youtubeId }}"
                                            class="w-full h-full"
                                            frameborder="0"
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                            allowfullscreen>
                                        </iframe>
                                    @else
                                        <div class="p-4">
                                            <a href="{{ $module->youtube_link }}" target="_blank" class="text-indigo-600 hover:underline">
                                                {{ __('Open intro video') }}
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif

                        {{-- Several uploaded videos: the first one plays, then the player
                             offers "Watch the next video" until the list is done. --}}
                        @if ($module->hasVideos())
                            <x-video-playlist :videos="$module->videos()" :title="__('Module videos')" />
                        @endif

                        @if ($module->hasDocuments())
                            <x-document-list :documents="$module->documents()" :title="__('Module documents')" />
                        @endif
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">{{ __('Overview') }}</h3>
                            <p class="text-gray-700 whitespace-pre-line">{{ $module->description ?? __('No description yet.') }}</p>
                        </div>

                        @if ($module->training_topics || $module->learning_outcomes || $module->methodology || $module->target_audience || $module->modality || $module->start_date_description || $module->difficulty_level || $module->certificate_description || $module->provider_name)
                            <section class="rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50 to-white p-6">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">{{ __('Course guide') }}</p>
                                        <h3 class="mt-1 text-xl font-bold text-gray-900">{{ __('What to expect') }}</h3>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ([$module->modality, $module->difficulty_level, $module->provider_name] as $badge)
                                            @if ($badge)<span class="rounded-full border border-indigo-100 bg-white px-3 py-1 text-xs font-medium text-indigo-700">{{ $badge }}</span>@endif
                                        @endforeach
                                    </div>
                                </div>

                                @if ($module->start_date_description || $module->certificate_description)
                                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                        @if ($module->start_date_description)
                                            <div class="rounded-xl bg-white p-4"><p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ __('Schedule') }}</p><p class="mt-1 text-sm font-semibold text-gray-900">{{ $module->start_date_description }}</p></div>
                                        @endif
                                        @if ($module->certificate_description)
                                            <div class="rounded-xl bg-white p-4"><p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ __('Recognition') }}</p><p class="mt-1 text-sm font-semibold text-gray-900">{{ $module->certificate_description }}</p></div>
                                        @endif
                                    </div>
                                @endif

                                <div class="mt-5 grid gap-6 md:grid-cols-2">
                                    @foreach ([__('Training topics') => $module->training_topics, __('Learning outcomes') => $module->learning_outcomes] as $heading => $lines)
                                        @if ($lines)
                                            <div>
                                                <h4 class="font-semibold text-gray-900">{{ $heading }}</h4>
                                                <ul class="mt-2 space-y-2 text-sm text-gray-700">
                                                    @foreach (preg_split('/\r\n|\r|\n/', $lines) as $line)
                                                        @if (trim($line))<li class="flex gap-2"><span class="mt-1 text-indigo-500">•</span><span>{{ ltrim(trim($line), '•- ') }}</span></li>@endif
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                    @endforeach
                                    @foreach ([__('Methodology') => $module->methodology, __('Target learners') => $module->target_audience] as $heading => $text)
                                        @if ($text)
                                            <div><h4 class="font-semibold text-gray-900">{{ $heading }}</h4><p class="mt-2 whitespace-pre-line text-sm leading-6 text-gray-700">{{ $text }}</p></div>
                                        @endif
                                    @endforeach
                                </div>
                            </section>
                        @endif
                    </div>

                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-lg font-semibold text-gray-900">{{ __('Lessons') }}</h3>
                            @can('manage lessons')
                                <a href="{{ route('lessons.create', ['module_id' => $module->id]) }}"
                                    class="text-indigo-600 hover:underline text-sm">
                                    {{ __('Add Lesson') }}
                                </a>
                            @endcan
                        </div>
                        <div class="space-y-3">
                            @forelse ($module->lessons as $lesson)
                                @php
                                    $completionStatus = $lessonCompletions[$lesson->id]->status ?? null;
                                    $previousLessons = $module->lessons->takeWhile(fn ($item) => $item->id !== $lesson->id);
                                    $lessonUnlocked = $module->course_type !== 'sequential' || $previousLessons->every(function ($previous) use ($lessonCompletions) {
                                        return ($lessonCompletions[$previous->id]->status ?? null) === 'approved'
                                            && $previous->quizzes->every(fn ($quiz) => $quiz->attempts->contains(fn ($attempt) => $attempt->user_id === auth()->id() && $attempt->status === 'passed'));
                                    });
                                @endphp
                                <div class="border border-gray-200 rounded-md p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div>
                                        <h4 class="font-medium text-gray-900">
                                            <a @if($lessonUnlocked) href="{{ route('modules.lessons.show', [$module, $lesson]) }}" @endif
                                                class="{{ $lessonUnlocked ? 'hover:underline' : 'text-gray-400 cursor-not-allowed' }}">
                                                {{ $lesson->title }}
                                            </a>
                                        </h4>
                                        <p class="text-xs text-gray-500">
                                            {{ __('Estimated :minutes mins', ['minutes' => $lesson->estimated_minutes ?? __('N/A')]) }}
                                            @if ($lesson->content)
                                                &bull; {{ Str::limit(strip_tags($lesson->content), 90) }}
                                            @endif
                                        </p>
                                        @if ($completionStatus)
                                            <span class="inline-flex mt-1 px-2 py-0.5 text-xs font-semibold rounded-full
                                                @class([
                                                    'bg-yellow-100 text-yellow-800' => $completionStatus === 'pending',
                                                    'bg-green-100 text-green-800' => $completionStatus === 'approved',
                                                    'bg-red-100 text-red-800' => $completionStatus === 'rejected',
                                                ])">
                                                {{ $completionStatus === 'pending' ? __('Pending review') : ($completionStatus === 'approved' ? __('Approved') : __('Sent back')) }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-3 text-sm">
                                        @if($lessonUnlocked)
                                            <a href="{{ route('modules.lessons.show', [$module, $lesson]) }}" class="text-indigo-600 hover:underline">{{ $completionStatus === 'approved' ? __('Review') : ($completionStatus === 'pending' ? __('View status') : __('Open lesson')) }}</a>
                                        @else
                                            <span class="text-gray-400">{{ __('Locked') }}</span>
                                        @endif
                                        @can('manage lessons')
                                            <a href="{{ route('lessons.edit', $lesson) }}"
                                                class="text-gray-600 hover:underline">
                                                {{ __('Edit') }}
                                            </a>
                                            <form action="{{ route('lessons.destroy', $lesson) }}" method="POST"
                                                onsubmit="return confirm('{{ __('Delete this lesson?') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="text-red-600 hover:underline">{{ __('Delete') }}</button>
                                            </form>
                                        @endcan
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">{{ __('No lessons added yet.') }}</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-lg font-semibold text-gray-900">{{ __('Quizzes') }}</h3>
                            @can('manage quizzes')
                                <a href="{{ route('quizzes.create', ['module_id' => $module->id]) }}"
                                    class="text-indigo-600 hover:underline text-sm">
                                    {{ __('Create Quiz') }}
                                </a>
                            @endcan
                        </div>
                        <div class="space-y-3">
                            @forelse ($module->quizzes as $quiz)
                                @php
                                    $finalQuizUnlocked = $module->course_type !== 'sequential' || $quiz->lesson_id || $module->lessons->every(fn ($lesson) => ($lessonCompletions[$lesson->id]->status ?? null) === 'approved' && $lesson->quizzes->every(fn ($lessonQuiz) => $lessonQuiz->attempts->contains(fn ($attempt) => $attempt->user_id === auth()->id() && $attempt->status === 'passed')));
                                @endphp
                                <div class="border border-gray-200 rounded-md p-4 flex items-center justify-between">
                                    <div>
                                        <h4 class="font-medium text-gray-900">{{ $quiz->title }}</h4>
                                        <p class="text-xs text-gray-500">
                                            {{ __('Passing Score: :score%', ['score' => $quiz->passing_score]) }}
                                            @if($quiz->lesson) &bull; {{ $quiz->lesson->title }} @endif
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-3 text-sm">
                                        @if($finalQuizUnlocked)
                                            <a href="{{ route('quizzes.take', $quiz) }}" class="text-indigo-600 hover:underline">{{ __('Take Quiz') }}</a>
                                        @else
                                            <span class="text-gray-400">{{ __('Locked') }}</span>
                                        @endif
                                        @can('manage quizzes')
                                            <a href="{{ route('quizzes.edit', $quiz) }}"
                                                class="text-gray-600 hover:underline">
                                                {{ __('Edit') }}
                                            </a>
                                        @endcan
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">{{ __('No quizzes created for this module.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    @if(auth()->user()->can('assign modules') || ($isEnrolled && ($module->assignment_submission_required || $module->peer_feedback_required)))
                        <div class="rounded-lg bg-white p-5 shadow-sm">
                            <h3 class="font-semibold text-gray-900">{{ __('Assignments and peer feedback') }}</h3>
                            <p class="mt-1 text-sm text-gray-500">{{ __('Submit coursework, review classmates, and discuss assignments.') }}</p>
                            <a href="{{ route('coursework.index', $module) }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">{{ auth()->user()->can('assign modules') ? __('Manage course assignments') : __('View assignments') }} &rarr;</a>
                        </div>
                    @endif
                    @role('learner')
                        @php
                            $approval = \App\Models\ModuleCompletionApproval::where('training_module_id', $module->id)
                                ->where('user_id', auth()->id())
                                ->first();

                            $nextLesson = $module->lessons->first(function ($lesson) use ($lessonCompletions) {
                                return ($lessonCompletions[$lesson->id]->status ?? null) !== 'approved';
                            });
                        @endphp
                        @if($prerequisiteState && $prerequisiteState['prerequisites']->isNotEmpty())
                            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                                <h3 class="text-lg font-semibold text-gray-900">{{ __('Prerequisites') }}</h3>
                                <p class="text-sm text-gray-500 mt-1">
                                    {{ __('Finish these courses first. Your history decides whether this course is open to you.') }}
                                </p>

                                <ul class="mt-4 space-y-2">
                                    @foreach($prerequisiteState['prerequisites'] as $prerequisite)
                                        @php
                                            $prerequisiteDone = in_array((int) $prerequisite->id, $prerequisiteState['completed_ids'], true);
                                        @endphp
                                        <li class="flex items-center justify-between gap-3 border border-gray-200 rounded-md px-3 py-2">
                                            <span class="flex items-center gap-2 min-w-0">
                                                @if($prerequisiteDone)
                                                    <svg class="h-4 w-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                                @else
                                                    <svg class="h-4 w-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                                @endif
                                                <a href="{{ route('modules.show', $prerequisite) }}"
                                                    class="text-sm font-medium text-gray-900 hover:text-indigo-600 truncate">
                                                    {{ $prerequisite->title }}
                                                </a>
                                            </span>
                                            <span class="text-[11px] font-semibold uppercase tracking-wide px-2 py-0.5 rounded-full whitespace-nowrap
                                                {{ $prerequisiteDone ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                                {{ $prerequisiteDone ? __('Completed') : __('Required') }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>

                                @if($missingPrerequisites->isEmpty())
                                    <p class="mt-3 text-xs text-emerald-700">{{ __('You have completed every prerequisite — this course is open to you.') }}</p>
                                @endif
                            </div>
                        @endif

                        @if($module->status === 'published')
                            @if(!$isEnrolled)
                                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                                    <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ __('Enroll in Module') }}</h3>

                                    @if($missingPrerequisites->isNotEmpty())
                                        <p class="text-sm text-gray-600 mb-3">
                                            {{ __('Complete the following before you can enroll:') }}
                                        </p>
                                        <ul class="mb-4 space-y-1">
                                            @foreach($missingPrerequisites as $missingPrerequisite)
                                                <li class="text-sm">
                                                    <a href="{{ route('modules.show', $missingPrerequisite) }}"
                                                        class="font-medium text-indigo-600 hover:text-indigo-800">{{ $missingPrerequisite->title }}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                        <button type="button" disabled
                                            class="w-full inline-flex justify-center px-4 py-2 bg-gray-200 text-gray-500 text-sm font-medium rounded-md cursor-not-allowed">
                                            {{ __('Enrollment locked') }}
                                        </button>
                                    @else
                                        <p class="text-sm text-gray-600 mb-4">{{ __('Enroll yourself in this module to start learning.') }}</p>
                                        <form action="{{ route('modules.enroll', $module) }}" method="POST">
                                            @csrf
                                            <button type="submit"
                                                class="w-full inline-flex justify-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-500">
                                                {{ __('Enroll Now') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                                    <div class="flex items-center justify-between">
                                        <h3 class="text-lg font-semibold text-gray-900">{{ __('Your progress') }}</h3>
                                        <span class="text-sm font-semibold text-gray-900">
                                            {{ number_format($progress['percentage'] ?? 0, 0) }}%
                                        </span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-indigo-600 h-2 rounded-full" style="width: {{ $progress['percentage'] ?? 0 }}%"></div>
                                    </div>
                                    <p class="text-xs text-gray-500">
                                        {{ __(':done of :total tasks done', ['done' => $progress['completed_tasks'] ?? 0, 'total' => $progress['total_tasks'] ?? 0]) }}
                                    </p>

                                    @if ($nextLesson)
                                        <a href="{{ route('modules.lessons.show', [$module, $nextLesson]) }}"
                                            class="w-full inline-flex justify-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-500">
                                            {{ ($lessonCompletions[$nextLesson->id] ?? null) ? __('Continue learning') : __('Start learning') }}
                                        </a>
                                    @endif

                                    <p class="text-sm font-medium text-green-800">✓ {{ __('You are enrolled in this module') }}</p>

                                    @if($approval && $approval->status === 'pending')
                                        <p class="text-xs text-yellow-700 bg-yellow-50 border border-yellow-200 rounded-md px-3 py-2">
                                            {{ __('Your completion request is pending instructor approval.') }}
                                        </p>
                                    @elseif($approval && $approval->status === 'approved')
                                        <p class="text-xs text-green-700 bg-green-50 border border-green-200 rounded-md px-3 py-2">
                                            {{ __('This module has been approved and completed.') }}
                                        </p>
                                    @else
                                        @if($approval && $approval->status === 'rejected' && $approval->notes)
                                            <p class="text-xs text-red-700 bg-red-50 border border-red-200 rounded-md px-3 py-2">
                                                {{ __('Your last completion request was sent back: :reason', ['reason' => $approval->notes]) }}
                                            </p>
                                        @endif
                                        <form action="{{ route('modules.complete', $module) }}" method="POST" class="pt-3 border-t border-gray-200">
                                            @csrf
                                            <button type="submit"
                                                class="w-full inline-flex justify-center px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-md hover:bg-emerald-500">
                                                {{ __('Complete Module (Request Approval)') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        @endif
                    @endrole

                    @can('assign modules')
                        <div class="flex items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-sm sm:px-5">
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold text-gray-900">{{ __('Module assignments') }}</h3>
                                <p class="mt-0.5 text-xs text-gray-500">{{ __('Manage learners, progress, and performance.') }}</p>
                            </div>
                            <a href="{{ route('modules.assign.index', $module) }}" class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                {{ __('Manage Module Assignment') }}
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                        </div>
                    @endcan

                    @can('assign modules')
                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ __('Assignments') }}</h3>
                        <div class="space-y-4 text-sm">
                            @forelse ($module->assignments as $assignment)
                                <div class="border border-gray-100 rounded-md p-3">
                                    <p class="font-medium text-gray-900">{{ $assignment->user?->name ?? __('Unknown user') }}</p>
                                    <p class="text-gray-500">
                                        {{ __('Due :date', ['date' => optional($assignment->due_date)->format('M d, Y') ?? __('TBD')]) }}
                                    </p>
                                    <span class="inline-flex mt-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-100 text-gray-700">
                                        {{ ucfirst($assignment->status) }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-gray-500">{{ __('This module has not been assigned yet.') }}</p>
                            @endforelse
                        </div>
                    </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
    <x-time-tracker :module-id="$module->id" />
</x-app-layout>
