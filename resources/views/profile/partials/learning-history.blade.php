{{--
    Learner history block — completed courses with the date they were signed
    off, the certificate if one was issued, and the course they came from.

    $history  comes from App\Services\LearningHistoryService::summary()
    $compact  true on the profile page, false on the full history page
--}}
@php
    $compact = $compact ?? false;
    $completed = $history['completed'] ?? collect();
    $stats = $history['stats'] ?? [];
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <h3 class="text-lg font-medium text-gray-900">{{ __('Learning history') }}</h3>
        <p class="text-sm text-gray-500 mt-1">
            {{ __('Every course you completed, kept on your profile and used to unlock the courses that build on it.') }}
        </p>
    </div>

    @if($compact)
        <a href="{{ route('profile.history') }}" class="text-sm text-indigo-600 hover:text-indigo-800">
            {{ __('View full history') }} &rarr;
        </a>
    @endif
</div>

{{-- Counters --}}
<div class="mt-5 grid grid-cols-2 sm:grid-cols-4 gap-3">
    <div class="rounded-lg border border-gray-200 px-4 py-3">
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ __('Completed') }}</p>
        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $stats['completed'] ?? 0 }}</p>
    </div>
    <div class="rounded-lg border border-gray-200 px-4 py-3">
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ __('In progress') }}</p>
        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $stats['in_progress'] ?? 0 }}</p>
    </div>
    <div class="rounded-lg border border-gray-200 px-4 py-3">
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ __('Certificates') }}</p>
        <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $stats['certificates'] ?? 0 }}</p>
    </div>
    <div class="rounded-lg border border-gray-200 px-4 py-3">
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ __('Learning time') }}</p>
        <p class="mt-1 text-2xl font-semibold text-gray-900">
            {{ $stats['learning_hours'] ?? 0 }}<span class="text-sm font-normal text-gray-500"> h</span>
        </p>
    </div>
</div>

{{-- Completed courses: drawn as the learner's journey, newest first. --}}
<x-learning-timeline :rows="$completed" :compact="$compact" />
