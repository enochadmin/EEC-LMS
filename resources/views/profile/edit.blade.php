@php
    $pct = fn ($value) => rtrim(rtrim(number_format((float) $value, 1), '0'), '.');
    $stats = $history['stats'];
    $maxWeek = max(array_column($weeklyActivity, 'minutes') ?: [1]);
    $initials = function (?string $name): string {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];

        return mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Profile') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto w-full max-w-[1400px] space-y-4 px-4 sm:px-6 md:space-y-6 lg:px-8">

            {{-- Identity ---------------------------------------------------- --}}
            <x-dash.card>
                <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div class="flex items-center gap-4">
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-xl font-bold text-brand-700">
                            {{ $initials($user->name) }}
                        </span>
                        <div class="min-w-0">
                            <h1 class="truncate text-xl font-bold text-gray-900">{{ $user->name }}</h1>
                            <p class="truncate text-theme-sm text-gray-500">{{ $user->email }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                @foreach($user->getRoleNames() as $role)
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-theme-xs font-medium text-gray-600">{{ ucfirst(str_replace('_', ' ', $role)) }}</span>
                                @endforeach
                                @if($user->department)
                                    <span class="rounded-full bg-brand-50 px-2 py-0.5 text-theme-xs font-medium text-brand-700">{{ $user->department->name }}</span>
                                @endif
                                <span class="text-theme-xs text-gray-400">{{ __('Member since :date', ['date' => $user->created_at?->format('M Y')]) }}</span>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('profile.history') }}"
                       class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                        {{ __('Full learning record') }}
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                </div>
            </x-dash.card>

            {{-- Learning totals --------------------------------------------- --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:gap-6 xl:grid-cols-4">
                <x-dash.metric :label="__('Courses completed')" :value="number_format($stats['completed'])" :footnote="__('Signed off by an instructor')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12.75l2.25 2.25L15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric :label="__('In progress')" :value="number_format($stats['in_progress'])" :footnote="__('Courses currently open')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric :label="__('Certificates')" :value="number_format($stats['certificates'])" :footnote="__('Ready to download')">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12l2 2 4-4m5.6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>
                </x-dash.metric>

                <x-dash.metric :label="__('Time learning')" :value="$pct($stats['learning_hours']) . ' h'" :footnote="__(':minutes minutes tracked', ['minutes' => number_format($stats['learning_minutes'])])">
                    <x-slot name="icon">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 17l5-5 4 4 8-8M15 8h6v6" />
                        </svg>
                    </x-slot>
                </x-dash.metric>
            </div>

            {{-- Time split + weekly activity --------------------------------- --}}
            <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-12">
                <x-dash.card class="xl:col-span-7">
                    <x-dash.card-head
                        :title="__('Where your time goes')"
                        :subtitle="__('Minutes tracked per course, largest first.')"
                    />

                    <div class="px-5 pb-5 pt-4 sm:px-6">
                        @forelse($timePerCourse as $entry)
                            <div class="border-b border-gray-100 py-3 last:border-0">
                                <div class="flex items-center justify-between gap-3">
                                    <a href="{{ route('modules.show', $entry['module']) }}" class="min-w-0 truncate text-theme-sm font-medium text-gray-800 hover:text-brand-700">
                                        {{ $entry['module']->title }}
                                    </a>
                                    <span class="shrink-0 text-theme-sm text-gray-500">
                                        {{ trans_choice(':count min|:count min', $entry['minutes'], ['count' => number_format($entry['minutes'])]) }}
                                    </span>
                                </div>
                                <div class="mt-2 h-2 w-full rounded-sm bg-gray-100">
                                    <div class="h-full rounded-sm bg-brand-500" style="width: {{ max(2, min(100, $entry['share'])) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="py-10 text-center text-theme-sm text-gray-500">{{ __('No study time tracked yet — open a lesson and the timer starts.') }}</p>
                        @endforelse
                    </div>
                </x-dash.card>

                <x-dash.card class="xl:col-span-5">
                    <x-dash.card-head
                        :title="__('Weekly activity')"
                        :subtitle="__('Minutes studied over the last :weeks weeks.', ['weeks' => count($weeklyActivity)])"
                    />

                    <div class="px-5 pb-5 pt-6 sm:px-6">
                        {{-- Heights are in pixels: a percentage height inside a
                             shrink-to-fit flex column collapses to zero. --}}
                        <div class="flex items-end justify-between gap-2">
                            @foreach($weeklyActivity as $week)
                                @php $height = $maxWeek > 0 ? max(3, (int) round(($week['minutes'] / $maxWeek) * 120)) : 3; @endphp
                                <div class="flex flex-1 flex-col items-center justify-end gap-1">
                                    <span class="text-[10px] font-medium text-gray-500">{{ $week['minutes'] > 0 ? $week['minutes'] : '' }}</span>
                                    <div class="w-full rounded-t-md {{ $week['minutes'] > 0 ? 'bg-brand-500' : 'bg-gray-100' }}" style="height: {{ $height }}px"></div>
                                    <span class="text-[10px] text-gray-400">{{ $week['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </x-dash.card>
            </div>
            {{-- Certificates ------------------------------------------------- --}}
            <x-dash.card>
                <x-dash.card-head
                    :title="__('Certificates')"
                    :subtitle="__('Every certificate issued to you, newest first.')"
                >
                    <x-slot name="actions">
                        <a href="{{ route('certificates.index') }}" class="text-theme-sm font-medium text-brand-600 transition hover:text-brand-700">{{ __('Open gallery') }}</a>
                    </x-slot>
                </x-dash.card-head>

                <div class="px-5 pb-5 pt-3 sm:px-6">
                    @forelse($certificates as $certificate)
                        <div class="flex items-center justify-between gap-3 border-b border-gray-100 py-3 last:border-0">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-success-50 text-success-600">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12l2 2 4-4M7 21h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-theme-sm font-medium text-gray-800">{{ $certificate->module->title ?? __('Course removed') }}</p>
                                    <p class="text-theme-xs text-gray-500">
                                        {{ $certificate->certificate_number }}
                                        · {{ $certificate->issued_at?->format('j M Y') }}
                                    </p>
                                </div>
                            </div>
                            <a href="{{ route('certificates.download', $certificate) }}"
                               class="shrink-0 rounded-lg border border-gray-300 px-2.5 py-1.5 text-theme-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                {{ __('PDF') }}
                            </a>
                        </div>
                    @empty
                        <p class="py-8 text-center text-theme-sm text-gray-500">{{ __('No certificates yet — they appear when a course is signed off.') }}</p>
                    @endforelse
                </div>
            </x-dash.card>

            {{-- Learning history -------------------------------------------- --}}
            <x-dash.card>
                <x-dash.card-head
                    :title="__('Learning history')"
                    :subtitle="__('Every course you completed, newest first, and the certificates that came with them.')"
                >
                    <x-slot name="actions">
                        <a href="{{ route('profile.history') }}" class="text-theme-sm font-medium text-brand-600 transition hover:text-brand-700">{{ __('Full record') }}</a>
                    </x-slot>
                </x-dash.card-head>

                <div class="px-5 pb-6 pt-2 sm:px-6">
                    @if($history['completed']->isEmpty())
                        <p class="py-10 text-center text-theme-sm text-gray-500">{{ __('No completed courses yet — finish a course and it will be recorded here.') }}</p>
                    @else
                        <x-learning-timeline :rows="$history['completed']" :compact="true" />
                    @endif
                </div>
            </x-dash.card>

            {{-- Open now ----------------------------------------------------- --}}
            @if($history['in_progress']->isNotEmpty() || $history['requested']->isNotEmpty())
                <x-dash.card>
                    <x-dash.card-head
                        :title="__('Open now')"
                        :subtitle="__('Courses in progress and requests still waiting for approval.')"
                    />

                    <div class="px-5 pb-5 pt-3 sm:px-6">
                        @foreach($history['in_progress'] as $row)
                            @php
                                $percentage = (float) ($row['progress']->percentage ?? 0);
                                $doneTasks = (int) ($row['progress']->completed_lessons ?? 0) + (int) ($row['progress']->completed_quizzes ?? 0);
                                $totalTasks = (int) ($row['progress']->total_lessons ?? 0) + (int) ($row['progress']->total_quizzes ?? 0);
                            @endphp
                            <div class="border-b border-gray-100 py-3 last:border-0">
                                <div class="flex items-center justify-between gap-3">
                                    <a href="{{ route('modules.show', $row['module']) }}" class="min-w-0 truncate text-theme-sm font-medium text-gray-800 hover:text-brand-700">
                                        {{ $row['module']->title }}
                                    </a>
                                    <span class="shrink-0 text-theme-sm font-semibold text-gray-800">{{ $pct($percentage) }}%</span>
                                </div>
                                <div class="mt-2 h-2 w-full rounded-sm bg-gray-100">
                                    <div class="h-full rounded-sm bg-brand-500" style="width: {{ max(2, min(100, $percentage)) }}%"></div>
                                </div>
                                <p class="mt-1.5 text-theme-xs text-gray-500">
                                    {{ __(':done of :total tasks done', ['done' => $doneTasks, 'total' => $totalTasks]) }}
                                    @if($row['assignment']->due_date)
                                        · {{ __('due :date', ['date' => $row['assignment']->due_date->format('j M Y')]) }}
                                    @endif
                                </p>
                            </div>
                        @endforeach

                        @foreach($history['requested'] as $request)
                            <div class="flex items-center justify-between gap-3 border-b border-gray-100 py-3 last:border-0">
                                <div class="min-w-0">
                                    <p class="truncate text-theme-sm font-medium text-gray-800">{{ $request->module->title }}</p>
                                    <p class="text-theme-xs text-gray-500">
                                        {{ __('Requested :date', ['date' => $request->created_at->format('j M Y')]) }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full bg-warning-50 px-2 py-0.5 text-theme-xs font-medium text-warning-700">{{ __('Pending') }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-dash.card>
            @endif

            {{-- Account settings -------------------------------------------- --}}
            <div class="grid grid-cols-1 gap-4 md:gap-6 xl:grid-cols-2">
                <x-dash.card>
                    <div class="p-5 sm:p-6">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </x-dash.card>

                <x-dash.card>
                    <div class="p-5 sm:p-6">
                        @include('profile.partials.update-password-form')
                    </div>
                </x-dash.card>
            </div>

            <x-dash.card>
                <div class="p-5 sm:p-6">
                    @include('profile.partials.delete-user-form')
                </div>
            </x-dash.card>
        </div>
    </div>
</x-app-layout>
