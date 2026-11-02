{{--
    Learner journey timeline.

    A single rail starts at "you are here" and runs down through every course
    the learner has completed: one dot per course, newest first, so the top of
    the page always shows the current position and older courses continue
    below it.

    Expects:
      $rows     App\Services\LearningHistoryService::completedCourses()
      $compact  true on the profile page: fewer details, same timeline

    The drawing/animation lives in resources/css/app.css (.eec-timeline*) and
    honours prefers-reduced-motion. No image assets, no JavaScript.
--}}
@props([
    'rows' => collect(),
    'compact' => false,
])

@php
    // A row whose course was deleted has nothing to draw, so drop it.
    $courses = collect($rows)->filter(fn ($row) => isset($row['module']))->values();
@endphp

@if ($courses->isEmpty())
    <div class="mt-5 rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center">
        <p class="text-sm font-medium text-gray-700">{{ __('No completed courses yet') }}</p>
        <p class="text-xs text-gray-500 mt-1">
            {{ __('Courses appear here once your instructor approves your completion request.') }}
        </p>
        @if ($compact)
            <a href="{{ route('discover.index') }}" class="mt-3 inline-block text-sm text-indigo-600 hover:text-indigo-800">
                {{ __('Browse the catalogue') }} &rarr;
            </a>
        @endif
    </div>
@else
    <div class="eec-timeline mt-6" data-learning-timeline>
        {{-- Where the learner stands today: the head of the rail. --}}
        <div class="eec-timeline__now">
            <div class="eec-timeline__now-rail" aria-hidden="true">
                <span class="eec-timeline__now-dot"></span>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-orange-600">{{ __('You are here') }}</p>
                <p class="text-xs text-gray-500">{{ __('Newest completion first — earlier courses continue below.') }}</p>
            </div>
        </div>

        <ol class="eec-timeline__list">
            @foreach ($courses as $row)
                @php
                    $module = $row['module'];
                    $completedAt = $row['completed_at'] ?? null;
                    $completedDate = $completedAt instanceof \DateTimeInterface ? $completedAt : null;
                    $certificate = $row['certificate'] ?? null;
                    $prerequisites = collect($row['prerequisites'] ?? []);
                    $isLatest = $loop->first;
                @endphp

                <li class="eec-timeline__item" style="--eec-i: {{ $loop->index }}"
                    data-timeline-course="{{ $module->id }}">
                    <div class="eec-timeline__rail" aria-hidden="true">
                        <svg class="eec-timeline__wave" viewBox="0 0 64 100" preserveAspectRatio="none" focusable="false">
                            <path d="M32 0C48 16 48 24 32 40C16 56 16 64 32 80C42 90 42 96 32 100"
                                pathLength="100" vector-effect="non-scaling-stroke" />
                        </svg>
                        <span class="eec-timeline__dot{{ $isLatest ? ' eec-timeline__dot--latest' : '' }}"></span>
                    </div>


                    <div class="eec-timeline__card">
                        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <time datetime="{{ $completedDate?->toIso8601String() ?? '' }}"
                                    class="text-sm font-semibold text-gray-900">
                                    {{ $completedDate?->format('M d, Y') ?? __('Date not recorded') }}
                                </time>

                                @if ($isLatest)
                                    <span class="inline-flex items-center rounded-full bg-orange-100 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-orange-700">
                                        {{ __('Latest') }}
                                    </span>
                                @endif

                                <span class="text-xs text-gray-500">
                                    {{ $module->category?->name ?? __('Uncategorised') }}
                                </span>
                            </div>

                            <a href="{{ route('modules.show', $module) }}"
                                class="mt-1 block text-base font-semibold text-gray-900 hover:text-orange-600">
                                {{ $module->title }}
                            </a>

                            @unless ($compact)
                                <p class="mt-1 text-xs text-gray-500">
                                    @if (filled($row['approved_by'] ?? null))
                                        {{ __('Approved by :name', ['name' => $row['approved_by']]) }}
                                    @else
                                        {{ __('Completion recorded') }}
                                    @endif

                                    @if ($prerequisites->isNotEmpty())
                                        &bull; {{ __('prerequisite: :list', ['list' => $prerequisites->pluck('title')->implode(', ')]) }}
                                    @endif
                                </p>
                            @endunless

                            <div class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                                @if ($certificate)
                                    <a href="{{ route('certificates.view', $certificate) }}"
                                        class="font-medium text-indigo-600 hover:text-indigo-800">
                                        {{ __('View certificate') }}
                                    </a>
                                    <span class="text-gray-400">{{ $certificate->certificate_number }}</span>
                                @else
                                    <span class="text-gray-400">{{ __('Certificate not issued') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
@endif
