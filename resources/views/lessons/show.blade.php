<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-gray-500 uppercase tracking-wide">
                    <a href="{{ route('modules.show', $module) }}" class="text-indigo-600 hover:underline">
                        {{ $module->title }}
                    </a>
                    / {{ __('Lesson') }}
                </p>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $lesson->title }}
                </h2>
            </div>
            @can('manage lessons')
                <a href="{{ route('lessons.edit', $lesson) }}" class="text-indigo-600 hover:underline text-sm">
                    {{ __('Edit Lesson') }}
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @if(isset($completion) && $completion && $completion->status === 'approved')
                    <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded text-sm">
                        <span class="font-medium">{{ __('Approved') }}</span>
                        @if($completion->reviewed_at)
                            {{ __('on :date by your instructor.', ['date' => $completion->reviewed_at->format('M d, Y')]) }}
                        @else
                            {{ __('by your instructor.') }}
                        @endif
                    </div>
                @elseif(isset($completion) && $completion && $completion->status === 'rejected')
                    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded text-sm space-y-1">
                        <p class="font-medium">{{ __('Your completion was sent back.') }}</p>
                        <p>{{ $completion->rejection_reason }}</p>
                        <p class="text-xs text-red-700">{{ __('Address the note above, then submit the lesson again.') }}</p>
                    </div>
                @endif

                <div class="flex items-center gap-4 text-sm text-gray-500">
                    <span>{{ __('Order #:order', ['order' => $lesson->order]) }}</span>
                    <span>•</span>
                    <span>{{ __('Estimated: :minutes mins', ['minutes' => $lesson->estimated_minutes ?? __('N/A')]) }}</span>
                </div>

                <article class="prose max-w-none">
                    {!! nl2br(e($lesson->content)) !!}
                </article>

                <!-- YouTube Video -->
                @if ($lesson->youtube_link)
                    <div class="mt-6">
                        <h3 class="font-semibold text-gray-900 mb-2">{{ __('Video') }}</h3>
                        <div class="w-full aspect-video rounded-md overflow-hidden">
                            @php
                                // Extract YouTube video ID
                                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $lesson->youtube_link, $matches);
                                $youtubeId = $matches[1] ?? null;
                            @endphp
                            @if($youtubeId)
                                <iframe src="https://www.youtube.com/embed/{{ $youtubeId }}" 
                                    class="w-full h-full" 
                                    frameborder="0" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                    allowfullscreen>
                                </iframe>
                            @else
                                <a href="{{ $lesson->youtube_link }}" target="_blank" class="text-indigo-600 hover:underline">
                                    {{ __('Open YouTube Video') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Uploaded videos: the first one plays, then "Watch the next video" -->
                @if ($lesson->hasVideos())
                    <x-video-playlist :videos="$lesson->videos()" :title="__('Videos')" />
                @endif

                <!-- Every PDF / handout uploaded for this lesson -->
                @if ($lesson->hasDocuments())
                    <x-document-list :documents="$lesson->documents()" :title="__('Documents')" />
                @endif
                <!-- Legacy Attachment Path -->
                @if ($lesson->attachment_path)
                    <div class="mt-4">
                        <a href="{{ $lesson->attachment_path }}" target="_blank"
                            class="text-indigo-600 hover:underline text-sm">
                            {{ __('Open attachment') }}
                        </a>
                    </div>
                @endif
            </div>

            @php
                $lessonQuizzes = $lesson->quizzes;
                $allLessonQuizzesPassed = $lessonQuizzes->isEmpty()
                    || $lessonQuizzes->every(fn ($lq) => $lq->attempts->contains('status', 'passed'));
            @endphp

            @if($lessonQuizzes->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6 border border-gray-100 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">{{ __('Lesson Quiz') }}</h3>
                            <p class="text-xs text-gray-500">
                                {{ __('Pass the quiz below before marking this lesson as completed.') }}
                            </p>
                        </div>
                        @if($allLessonQuizzesPassed)
                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                                {{ __('Quiz requirement met') }}
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                {{ __('Required to complete lesson') }}
                            </span>
                        @endif
                    </div>

                    <div class="space-y-3">
                        @foreach($lessonQuizzes as $quiz)
                            @php
                                $latestAttempt = $quiz->attempts->first();
                                $passedAttempt = $quiz->attempts->firstWhere('status', 'passed');
                            @endphp
                            <div class="rounded-xl border border-gray-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="font-semibold text-gray-900">{{ $quiz->title }}</h4>
                                        @if($passedAttempt)
                                            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                                {{ __('Passed') }} ({{ round((float) $passedAttempt->score) }}%)
                                            </span>
                                        @elseif($latestAttempt && $latestAttempt->status === 'pending_review')
                                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                                {{ __('Pending Instructor Review') }}
                                            </span>
                                        @elseif($latestAttempt && $latestAttempt->status === 'failed')
                                            <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">
                                                {{ __('Not Passed') }} ({{ round((float) $latestAttempt->score) }}%)
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $quiz->questions->count() }} {{ trans_choice('question|questions', $quiz->questions->count()) }}
                                        · {{ __('Passing Score: :score%', ['score' => $quiz->passing_score]) }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2.5 shrink-0">
                                    @if(auth()->user()->hasRole('learner'))
                                        <a href="{{ route('quizzes.take', $quiz) }}"
                                           class="inline-flex items-center whitespace-nowrap rounded-lg px-4 py-2 text-xs font-semibold transition
                                               {{ $passedAttempt ? 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50' : 'bg-brand-600 text-white hover:bg-brand-700 shadow-sm' }}">
                                            {{ $passedAttempt ? __('Retake / View') : ($latestAttempt ? __('Retake Quiz') : __('Take Quiz')) }}
                                        </a>
                                    @endif
                                    @can('manage quizzes')
                                        <a href="{{ route('quizzes.edit', $quiz) }}"
                                           class="text-xs font-medium text-gray-600 hover:text-gray-900 hover:underline whitespace-nowrap">
                                            {{ __('Edit Quiz') }}
                                        </a>
                                    @endcan
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-between text-sm">
                <a href="{{ route('modules.show', $module) }}" class="text-gray-600 hover:underline">
                    {{ __('Back to module') }}
                </a>
                @if(auth()->check() && auth()->user()->hasRole('learner') && (!isset($completion) || !$completion || $completion->status !== 'approved'))
                    @if($allLessonQuizzesPassed)
                        <form action="{{ route('modules.lessons.complete', ['module' => $module, 'lesson' => $lesson]) }}" method="POST" onsubmit="return confirm('Are you sure you want to mark this lesson completed? This will request approval from your instructor.');">
                            @csrf
                            <input type="hidden" name="client_active_seconds" id="client-active-seconds" value="0">
                            <button type="submit" class="ml-4 inline-flex items-center px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-md hover:bg-green-500">
                                {{ isset($completion) && $completion && $completion->status === 'rejected' ? __('Resubmit for approval') : __('Mark as completed') }}
                            </button>
                        </form>
                    @else
                        <span class="ml-4 inline-flex items-center px-4 py-2 bg-gray-200 text-gray-500 text-sm font-medium rounded-md cursor-not-allowed"
                              title="{{ __('Pass the lesson quiz above first') }}">
                            {{ __('Pass Quiz to Complete Lesson') }}
                        </span>
                    @endif
                @endif
                @can('manage lessons')
                    <form action="{{ route('lessons.destroy', $lesson) }}" method="POST"
                        onsubmit="return confirm('{{ __('Delete this lesson?') }}');">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-600 hover:underline">{{ __('Delete lesson') }}</button>
                    </form>
                @endcan
            </div>
        </div>
    </div>
    <x-time-tracker :module-id="$module->id" :lesson-id="$lesson->id" />
</x-app-layout>

