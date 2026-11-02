<x-app-layout>
    <x-slot name="header">
        <div class="flex w-full items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Learning history') }}</h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ __('Your completed courses, the courses you are working on, and the requests waiting for approval.') }}
                </p>
            </div>
            <a href="{{ route('profile.edit') }}" class="text-sm text-indigo-600 hover:text-indigo-800">
                {{ __('Back to profile') }} &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white shadow sm:rounded-lg p-6">
                @include('profile.partials.learning-history', ['history' => $history, 'compact' => false])
            </div>

            {{-- Waiting on an instructor --}}
            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Enrollment requests') }}</h3>
                <p class="text-sm text-gray-500 mt-1">{{ __('Courses you asked to join. They open once an instructor approves.') }}</p>

                @if(($history['requested'] ?? collect())->isEmpty())
                    <p class="mt-4 text-sm text-gray-500">{{ __('No requests waiting for approval.') }}</p>
                @else
                    <ul class="mt-4 divide-y divide-gray-100">
                        @foreach($history['requested'] as $request)
                            <li class="py-3 flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $request->module->title }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ $request->module->category?->name ?? __('Uncategorised') }}
                                        &bull; {{ __('requested :date', ['date' => $request->created_at->format('M d, Y')]) }}
                                    </p>
                                </div>
                                <span class="text-xs font-semibold uppercase tracking-wide px-2 py-0.5 rounded-full bg-amber-50 text-amber-700">
                                    {{ __('Pending') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- In progress --}}
            <div class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Courses in progress') }}</h3>
                <p class="text-sm text-gray-500 mt-1">{{ __('What you are working on right now.') }}</p>

                @if(($history['in_progress'] ?? collect())->isEmpty())
                    <p class="mt-4 text-sm text-gray-500">{{ __('Nothing in progress.') }}</p>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach($history['in_progress'] as $row)
                            @php $percentage = (float) ($row['progress']->percentage ?? 0); @endphp
                            <li class="border border-gray-200 rounded-lg p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <a href="{{ route('modules.show', $row['module']) }}"
                                        class="text-sm font-medium text-gray-900 hover:text-indigo-600">{{ $row['module']->title }}</a>
                                    <span class="text-sm font-semibold text-gray-900">{{ number_format($percentage, 0) }}%</span>
                                </div>
                                <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-indigo-600 h-2 rounded-full" style="width: {{ min($percentage, 100) }}%"></div>
                                </div>
                                <p class="mt-2 text-xs text-gray-500">
                                    @php
                                        // Progress is task-based: lessons and quizzes
                                        // both count, so the label must not lie.
                                        $doneTasks = (int) ($row['progress']->completed_lessons ?? 0)
                                            + (int) ($row['progress']->completed_quizzes ?? 0);
                                        $totalTasks = (int) ($row['progress']->total_lessons ?? 0)
                                            + (int) ($row['progress']->total_quizzes ?? 0);
                                    @endphp
                                    {{ __(':done of :total tasks done', [
                                        'done' => $doneTasks,
                                        'total' => $totalTasks,
                                    ]) }}
                                    @if($row['assignment']->due_date)
                                        &bull; {{ __('due :date', ['date' => $row['assignment']->due_date->format('M d, Y')]) }}
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
