@php
    $isLocked = $prerequisite['locked'] ?? false;
    $missing = $prerequisite['missing'] ?? collect();
    $hasPrerequisites = ($prerequisite['prerequisites'] ?? collect())->isNotEmpty();
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Course details') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto w-full max-w-[1200px] space-y-4 px-4 sm:px-6 md:space-y-6 lg:px-8">

            <nav class="flex items-center gap-1.5 text-theme-xs text-gray-500">
                <a href="{{ route('discover.index') }}" class="font-medium text-brand-600 hover:text-brand-700">{{ __('Catalogue') }}</a>
                <span class="text-gray-300">/</span>
                <span class="truncate text-gray-600">{{ $module->title }}</span>
            </nav>

            <x-dash.card class="overflow-hidden">
                <div class="border-b border-gray-100 bg-gradient-to-br from-brand-25 to-white px-5 py-6 sm:px-8 sm:py-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 text-theme-xs font-semibold uppercase tracking-[0.12em] text-brand-700">
                            {{ $module->category->name ?? __('Uncategorised') }}
                        </span>
                        @if($module->difficulty_level)
                            <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-theme-xs font-medium text-gray-600">{{ $module->difficulty_level }}</span>
                        @endif
                        @if($module->modality)
                            <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-1 text-theme-xs font-medium text-gray-600">{{ $module->modality }}</span>
                        @endif
                    </div>

                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">{{ $module->title }}</h1>

                    <p class="mt-2 max-w-3xl text-theme-sm text-gray-600">
                        {{ $module->description ?: __('This course does not have a description yet.') }}
                    </p>

                    <div class="mt-5 flex flex-wrap items-center gap-x-6 gap-y-2 text-theme-sm text-gray-600">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25" />
                            </svg>
                            {{ trans_choice(':count lesson|:count lessons', $module->lessons->count(), ['count' => $module->lessons->count()]) }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.6a1 1 0 01.7.3l5.4 5.4a1 1 0 01.3.7V19a2 2 0 01-2 2z" />
                            </svg>
                            {{ trans_choice(':count quiz|:count quizzes', $module->quizzes->count(), ['count' => $module->quizzes->count()]) }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            {{ $minutes > 0 ? __(':minutes min of material', ['minutes' => $minutes]) : __('Self-paced') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-1a4 4 0 00-3-3.87M9 20H4v-1a4 4 0 013-3.87m6-4.13a3 3 0 100-6 3 3 0 000 6z" />
                            </svg>
                            {{ trans_choice(':count learner enrolled|:count learners enrolled', $learnerCount, ['count' => $learnerCount]) }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 px-5 py-4 text-theme-sm text-gray-600 sm:px-8">
                    <span class="font-medium text-gray-800">{{ $module->creator?->name ?? __('Unknown instructor') }}</span>
                    @if($module->creator?->department)
                        <span class="text-gray-300">·</span>
                        <span>{{ $module->creator->department->name }}</span>
                    @endif
                    @if($module->provider_name)
                        <span class="text-gray-300">·</span>
                        <span>{{ $module->provider_name }}</span>
                    @endif
                </div>
            </x-dash.card>

            <div class="grid grid-cols-1 gap-4 md:gap-6 lg:grid-cols-12">
                <div class="space-y-4 md:space-y-6 lg:col-span-8">

                    @if($module->learning_outcomes || $module->training_topics)
                        <x-dash.card>
                            <x-dash.card-head :title="__('What you will learn')" :subtitle="__('The outcomes this course is built around.')" />
                            <div class="px-5 pb-5 pt-3 sm:px-6">
                                @if($module->learning_outcomes)
                                    <p class="text-theme-sm leading-relaxed text-gray-700">{!! nl2br(e($module->learning_outcomes)) !!}</p>
                                @endif
                                @if($module->training_topics)
                                    <p class="mt-3 text-theme-sm leading-relaxed text-gray-600">{!! nl2br(e($module->training_topics)) !!}</p>
                                @endif
                            </div>
                        </x-dash.card>
                    @endif

                    <x-dash.card>
                        <x-dash.card-head :title="__('Syllabus')" :subtitle="__('Lessons in the order you will take them.')" />

                        <div class="mt-4 divide-y divide-gray-100">
                            @forelse($module->lessons as $lesson)
                                <div class="flex items-start gap-3 px-5 py-3 sm:px-6">
                                    <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-theme-xs font-semibold text-gray-700">
                                        {{ $lesson->order }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-theme-sm font-medium text-gray-800">{{ $lesson->title }}</p>
                                        @if($lesson->content)
                                            <p class="mt-0.5 line-clamp-1 text-theme-xs text-gray-500">{{ \Illuminate\Support\Str::limit(strip_tags($lesson->content), 120) }}</p>
                                        @endif
                                    </div>
                                    <div class="shrink-0 text-right text-theme-xs text-gray-500">
                                        @if($lesson->estimated_minutes)
                                            {{ $lesson->estimated_minutes }} {{ __('min') }}
                                        @endif
                                        @php $lessonQuizzes = $module->quizzes->where('lesson_id', $lesson->id)->count(); @endphp
                                        @if($lessonQuizzes > 0)
                                            <span class="ml-2 inline-flex rounded-full bg-brand-50 px-2 py-0.5 font-medium text-brand-700">{{ $lessonQuizzes }} {{ __('quiz') }}</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="px-6 py-8 text-center text-theme-sm text-gray-500">{{ __('The syllabus has not been published yet.') }}</p>
                            @endforelse
                        </div>
                    </x-dash.card>

                    @if($module->target_audience || $module->methodology)
                        <x-dash.card>
                            <x-dash.card-head :title="__('How this course runs')" />
                            <div class="space-y-4 px-5 pb-5 pt-3 sm:px-6">
                                @if($module->target_audience)
                                    <div>
                                        <p class="text-theme-xs font-semibold uppercase tracking-[0.12em] text-gray-500">{{ __('Who it is for') }}</p>
                                        <p class="mt-1 text-theme-sm text-gray-700">{{ $module->target_audience }}</p>
                                    </div>
                                @endif
                                @if($module->methodology)
                                    <div>
                                        <p class="text-theme-xs font-semibold uppercase tracking-[0.12em] text-gray-500">{{ __('Methodology') }}</p>
                                        <p class="mt-1 text-theme-sm text-gray-700">{{ $module->methodology }}</p>
                                    </div>
                                @endif
                            </div>
                        </x-dash.card>
                    @endif

                    @if($hasPrerequisites)
                        <x-dash.card>
                            <x-dash.card-head
                                :title="__('Before you start')"
                                :subtitle="__('Complete these courses first — the enrolment gate checks them.')"
                            />
                            <div class="px-5 pb-5 pt-3 sm:px-6">
                                @foreach($prerequisite['prerequisites'] as $requirement)
                                    @php $isMet = ! $missing->contains('id', $requirement->id); @endphp
                                    <div class="flex items-center justify-between gap-3 border-b border-gray-100 py-3 last:border-0">
                                        <div class="min-w-0">
                                            <p class="truncate text-theme-sm font-medium text-gray-800">{{ $requirement->title }}</p>
                                            <p class="text-theme-xs text-gray-500">{{ $requirement->description ? \Illuminate\Support\Str::limit($requirement->description, 90) : __('No description') }}</p>
                                        </div>
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-theme-xs font-medium {{ $isMet ? 'bg-success-50 text-success-600' : 'bg-warning-50 text-warning-700' }}">
                                            {{ $isMet ? __('Completed') : __('Not yet') }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </x-dash.card>
                    @endif
                </div>

                <div class="lg:col-span-4">
                    <div class="space-y-4 lg:sticky lg:top-24">
                        <x-dash.card>
                            <div class="px-5 pb-5 pt-5 sm:px-6">
                                <h2 class="mb-3 text-lg font-semibold text-gray-800">{{ __('Enrolment') }}</h2>

                                @if($isPending)
                                    <div class="rounded-xl border border-warning-200 bg-warning-50 p-4">
                                        <p class="text-theme-sm font-semibold text-warning-800">{{ __('Request pending') }}</p>
                                        <p class="mt-1 text-theme-sm text-warning-700">
                                            {{ __('Your instructor has your request. You will be enrolled as soon as it is approved.') }}
                                        </p>
                                    </div>
                                @elseif($isLocked)
                                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                        <p class="text-theme-sm font-semibold text-gray-800">{{ __('Prerequisites required') }}</p>
                                        <p class="mt-1 text-theme-sm text-gray-600">{{ __('Finish these courses before you can request a place:') }}</p>
                                        <ul class="mt-2 space-y-1">
                                            @foreach($missing as $requirement)
                                                <li>
                                                    <a href="{{ route('discover.show', $requirement) }}" class="text-theme-sm font-medium text-brand-600 hover:text-brand-700">{{ $requirement->title }}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <button type="button" disabled
                                            class="mt-4 w-full cursor-not-allowed rounded-lg bg-gray-200 px-4 py-2.5 text-theme-sm font-medium text-gray-500">
                                        {{ __('Enrolment locked') }}
                                    </button>
                                @else
                                    <form action="{{ route('modules.enroll', $module) }}" method="POST"
                                          data-confirm="{{ __('Send an enrolment request for this course to the instructor?') }}"
                                          data-confirm-title="{{ __('Request enrolment') }}"
                                          data-confirm-button="{{ __('Send request') }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full rounded-lg bg-brand-600 px-4 py-2.5 text-theme-sm font-semibold text-white shadow-theme-xs transition hover:bg-brand-700">
                                            {{ __('Request enrolment') }}
                                        </button>
                                    </form>
                                    <p class="mt-2 text-center text-theme-xs text-gray-500">{{ __('Your instructor approves the request before the lessons unlock.') }}</p>
                                @endif

                                <dl class="mt-5 space-y-3 border-t border-gray-100 pt-4 text-theme-sm">
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-gray-500">{{ __('Lessons') }}</dt>
                                        <dd class="font-medium text-gray-800">{{ $module->lessons->count() }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-gray-500">{{ __('Quizzes') }}</dt>
                                        <dd class="font-medium text-gray-800">{{ $module->quizzes->count() }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-gray-500">{{ __('Estimated time') }}</dt>
                                        <dd class="font-medium text-gray-800">{{ $minutes > 0 ? $minutes . ' ' . __('min') : __('Self-paced') }}</dd>
                                    </div>
                                    @if($module->start_date_description)
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="text-gray-500">{{ __('Starts') }}</dt>
                                            <dd class="text-right font-medium text-gray-800">{{ $module->start_date_description }}</dd>
                                        </div>
                                    @endif
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-gray-500">{{ __('Certificate') }}</dt>
                                        <dd class="text-right font-medium text-gray-800">{{ $module->certificate_description ?: __('On completion') }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </x-dash.card>

                        @if($related->isNotEmpty())
                            <x-dash.card>
                                <x-dash.card-head :title="__('Related courses')" />
                                <div class="divide-y divide-gray-100">
                                    @foreach($related as $suggestion)
                                        <a href="{{ route('discover.show', $suggestion) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-gray-50 sm:px-6">
                                            <div class="min-w-0">
                                                <p class="truncate text-theme-sm font-medium text-gray-800">{{ $suggestion->title }}</p>
                                                <p class="text-theme-xs text-gray-500">{{ trans_choice(':count lesson|:count lessons', $suggestion->lessons_count, ['count' => $suggestion->lessons_count]) }}</p>
                                            </div>
                                            <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </a>
                                    @endforeach
                                </div>
                            </x-dash.card>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>