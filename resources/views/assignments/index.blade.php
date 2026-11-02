<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('modules.show', $module) }}" class="text-sm font-medium text-indigo-600 hover:underline">{{ __('Courses') }} <span aria-hidden="true">/</span> {{ $module->title }}</a>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-900">{{ __('Learner assignments') }}</h1>
            </div>
            <a href="{{ route('modules.evaluations', $module) }}" class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:text-indigo-800">{{ __('View evaluations') }} <span aria-hidden="true">→</span></a>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
            @if (session('error'))<div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ session('error') }}</div>@endif

            <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-5 sm:px-8">
                    <h2 class="text-lg font-semibold text-gray-900">{{ __('Assign learners') }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ __('Choose one or more learners. Learners already enrolled in this course are removed from the selection list.') }}</p>
                </div>
                <form action="{{ route('modules.assign', $module) }}" method="POST" class="space-y-5 px-6 py-6 sm:px-8" x-data="{
                    query: '',
                    learners: @js($users->map(fn ($user) => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email])->values()),
                    selected: @js(array_map('intval', (array) old('user_ids', old('user_id') ? [old('user_id')] : []))),
                    visible() { const q = this.query.trim().toLocaleLowerCase(); return this.learners.filter(learner => (learner.name + ' ' + learner.email).toLocaleLowerCase().includes(q)); },
                    toggleVisible() { const ids = this.visible().map(learner => Number(learner.id)); this.selected = ids.every(id => this.selected.includes(id)) ? this.selected.filter(id => !ids.includes(id)) : [...new Set([...this.selected, ...ids])]; }
                }">
                    @csrf
                    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
                        <div>
                            <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <label for="learner-search" class="block text-sm font-medium text-gray-700">{{ __('Choose learners') }}</label>
                                <div class="flex items-center gap-3">
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700"><span x-text="selected.length"></span> {{ __('selected') }}</span>
                                    <button type="button" @click="toggleVisible()" class="text-xs font-medium text-indigo-600 hover:underline">{{ __('Select / clear visible') }}</button>
                                </div>
                            </div>
                            <div class="relative mb-3">
                                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke-width="2"/><path d="m16 16 4 4" stroke-width="2" stroke-linecap="round"/></svg>
                                <input id="learner-search" type="search" x-model="query" placeholder="{{ __('Search by learner name or email') }}" class="block w-full rounded-xl border-gray-300 py-2.5 pl-10 pr-3 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            @if($users->isEmpty())
                                <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-4 py-6 text-center text-sm text-gray-500">{{ __('All learners are already assigned to this course.') }}</div>
                            @else
                                <div class="max-h-72 space-y-1 overflow-y-auto rounded-xl border border-gray-200 p-2">
                                    <template x-for="learner in visible()" :key="learner.id">
                                        <label class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-indigo-50">
                                            <input type="checkbox" name="user_ids[]" :value="learner.id" x-model.number="selected" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                            <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium text-gray-800" x-text="learner.name"></span><span class="block truncate text-xs text-gray-500" x-text="learner.email"></span></span>
                                        </label>
                                    </template>
                                    <p x-show="visible().length === 0" class="px-3 py-5 text-center text-sm text-gray-500">{{ __('No learners match your search.') }}</p>
                                </div>
                            @endif
                            @error('user_ids')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                            @error('user_ids.*')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                            @error('user_id')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="due_date" class="mb-1.5 block text-sm font-medium text-gray-700">{{ __('Due date') }} <span class="font-normal text-gray-400">({{ __('Optional') }})</span></label>
                                <input id="due_date" type="date" name="due_date" value="{{ old('due_date') }}" class="block w-full rounded-xl border-gray-300 px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('due_date')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            @if($module->prerequisites()->exists())
                                <label class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                                    <input type="checkbox" name="override_prerequisites" value="1" @checked(old('override_prerequisites')) class="mt-0.5 rounded border-amber-300 text-amber-600 focus:ring-amber-500">
                                    <span><span class="font-semibold">{{ __('Override prerequisites') }}</span><span class="mt-1 block text-xs text-amber-800">{{ __('Allow selected learners to enroll before completing: :list', ['list' => $module->prerequisites()->orderBy('title')->pluck('title')->implode(', ')]) }}</span></span>
                                </label>
                                @error('override_prerequisites')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                            @endif
                            <button type="submit" @if($users->isEmpty()) disabled @endif class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-gray-300">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"/></svg>{{ __('Assign selected learners') }}
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="space-y-4">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                    <div><h2 class="text-lg font-semibold text-gray-900">{{ __('Learner overview') }}</h2><p class="text-sm text-gray-500">{{ __('Progress, course status, and quiz performance for assigned learners.') }}</p></div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">{{ __('Assigned learners') }}</p><p class="mt-2 text-3xl font-bold text-gray-900">{{ $overview['total'] }}</p></div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">{{ __('Completed') }}</p><p class="mt-2 text-3xl font-bold text-emerald-700">{{ $overview['completed'] }}</p></div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">{{ __('In progress') }}</p><p class="mt-2 text-3xl font-bold text-indigo-700">{{ $overview['in_progress'] }}</p></div>
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-sm text-gray-500">{{ __('Average progress') }}</p><p class="mt-2 text-3xl font-bold text-gray-900">{{ $overview['average_progress'] }}<span class="text-lg">%</span></p></div>
                </div>

                @if($assignments->isNotEmpty())
                    <div class="grid gap-4 xl:grid-cols-2">
                        @foreach($assignments as $assignment)
                            @php
                                $progress = $assignment->learning_progress;
                                $percentage = min(100, max(0, (float) ($progress?->percentage ?? 0)));
                                $completedTasks = (int) ($progress?->completed_lessons ?? 0) + (int) ($progress?->completed_quizzes ?? 0);
                                $totalTasks = (int) ($progress?->total_lessons ?? 0) + (int) ($progress?->total_quizzes ?? 0);
                                $status = $assignment->status === 'completed' || $percentage >= 100 ? 'completed' : ($percentage > 0 ? 'in_progress' : $assignment->status);
                            @endphp
                            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">{{ mb_substr($assignment->user->name, 0, 1) }}</span>
                                        <div class="min-w-0"><h3 class="truncate font-semibold text-gray-900">{{ $assignment->user->name }}</h3><p class="truncate text-sm text-gray-500">{{ $assignment->user->email }}</p></div>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($status === 'in_progress' ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-100 text-gray-700') }}">{{ __(ucfirst(str_replace('_', ' ', $status))) }}</span>
                                </div>

                                <div class="mt-5">
                                    <div class="mb-2 flex items-center justify-between text-sm"><span class="font-medium text-gray-700">{{ __('Course progress') }}</span><span class="font-semibold text-gray-900">{{ number_format($percentage, 0) }}%</span></div>
                                    <div class="h-2.5 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-indigo-600 transition-all" style="width: {{ $percentage }}%"></div></div>
                                    <p class="mt-2 text-xs text-gray-500">{{ $totalTasks > 0 ? __(':done of :total lessons and quizzes completed', ['done' => $completedTasks, 'total' => $totalTasks]) : __('No lessons or quizzes have been added yet.') }}</p>
                                </div>

                                <div class="mt-5 grid grid-cols-2 gap-3">
                                    <div class="rounded-xl bg-gray-50 p-3"><p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ __('Quiz performance') }}</p><p class="mt-1 text-lg font-bold text-gray-900">{{ $assignment->performance_score !== null ? number_format($assignment->performance_score, 1) . '%' : '—' }}</p><p class="text-xs text-gray-500">{{ __('Average best score') }}</p></div>
                                    <div class="rounded-xl bg-gray-50 p-3"><p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ __('Due date') }}</p><p class="mt-1 text-sm font-semibold text-gray-900">{{ $assignment->due_date?->format('M d, Y') ?? __('No due date') }}</p><p class="text-xs text-gray-500">{{ __('Assigned :date', ['date' => $assignment->created_at->format('M d, Y')]) }}</p></div>
                                </div>

                                <div class="mt-5 flex justify-end border-t border-gray-100 pt-4">
                                    <a href="{{ route('modules.user-evaluation', [$module, $assignment->user]) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-600 hover:text-indigo-800">{{ __('View learner details') }} <span aria-hidden="true">→</span></a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m16-11a4 4 0 11-8 0 4 4 0 018 0zm2 11v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></span>
                        <h3 class="mt-4 font-semibold text-gray-900">{{ __('No learners assigned yet') }}</h3>
                        <p class="mt-1 text-sm text-gray-500">{{ __('Select learners above to start tracking their course progress.') }}</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
