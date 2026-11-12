@php
    $tabs = [
        'all' => __('All courses'),
        'ready' => __('Ready to start'),
        'requested' => __('Requested'),
        'locked' => __('Prerequisite needed'),
    ];

    $queryFor = fn (array $overrides = []) => array_filter(
        array_merge(request()->except(['tab', 'page']), $overrides),
        fn ($value) => $value !== null && $value !== ''
    );

    $statusFor = function ($module) use ($pendingIds, $prerequisiteState) {
        if (in_array((int) $module->id, $pendingIds, true)) {
            return ['label' => __('Request pending'), 'class' => 'bg-warning-50 text-warning-700', 'tone' => 'warning'];
        }

        if (($prerequisiteState[$module->id]['locked'] ?? false)) {
            return ['label' => __('Enrollment locked'), 'class' => 'bg-gray-100 text-gray-600', 'tone' => 'locked'];
        }

        return ['label' => __('Open'), 'class' => 'bg-success-50 text-success-600', 'tone' => 'open'];
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Discover courses') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto w-full max-w-[1400px] space-y-4 px-4 sm:px-6 md:space-y-6 lg:px-8">

            {{-- Heading ---------------------------------------------------- --}}
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-600">{{ __('Course catalogue') }}</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-800">{{ __('Find your next course') }}</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ trans_choice(':count course available to you|:count courses available to you', $counts['all'], ['count' => $counts['all']]) }}
                        · {{ __('open a course to see the syllabus, then request a place.') }}
                    </p>
                </div>

                <a href="{{ route('my.enrollments') }}"
                   class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-theme-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-gray-800">
                    {{ __('My enrolments') }}
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
            </div>

            @if(session('status'))
                <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-theme-sm text-success-700">{{ session('status') }}</div>
            @endif
            @if(session('error'))
                <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-theme-sm text-error-700">{{ session('error') }}</div>
            @endif

            {{-- Search + filters -------------------------------------------- --}}
            <x-dash.card>
                <form method="GET" action="{{ route('discover.index') }}" class="p-4 sm:p-5">
                    @if($tab !== 'all')
                        <input type="hidden" name="tab" value="{{ $tab }}">
                    @endif

                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
                                </svg>
                            </span>
                            <input type="search" name="q" value="{{ request('q') }}"
                                   placeholder="{{ __('Search courses by name or description…') }}"
                                   class="w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-10 pr-3 text-theme-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20" />
                        </div>

                        <select name="category"
                                class="rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-theme-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 lg:w-52">
                            <option value="">{{ __('All categories') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>

                        <select name="department"
                                class="rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-theme-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 lg:w-52">
                            <option value="">{{ __('All departments') }}</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" @selected((string) request('department') === (string) $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>

                        <button type="submit" class="rounded-lg bg-brand-600 px-5 py-2.5 text-theme-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-700">
                            {{ __('Search') }}
                        </button>
                    </div>

                    @if(request()->hasAny(['q', 'category', 'department']))
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-theme-xs text-gray-500">
                            <span>{{ __('Filters:') }}</span>
                            @if(request('q'))
                                <span class="rounded-full bg-gray-100 px-2 py-0.5">"{{ request('q') }}"</span>
                            @endif
                            @if(request('category'))
                                <span class="rounded-full bg-gray-100 px-2 py-0.5">{{ $categories->firstWhere('id', (int) request('category'))?->name }}</span>
                            @endif
                            @if(request('department'))
                                <span class="rounded-full bg-gray-100 px-2 py-0.5">{{ $departments->firstWhere('id', (int) request('department'))?->name }}</span>
                            @endif
                            <a href="{{ route('discover.index') }}" class="font-medium text-brand-600 hover:text-brand-700">{{ __('Clear all') }}</a>
                        </div>
                    @endif
                </form>

                {{-- Status tabs + view switch --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 px-4 py-2 sm:px-5">
                    <div class="flex gap-1 overflow-x-auto">
                    @foreach($tabs as $key => $label)
                        <a href="{{ route('discover.index', $queryFor(['tab' => $key === 'all' ? null : $key])) }}"
                           class="inline-flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-theme-sm font-medium transition
                                  {{ $tab === $key ? 'bg-brand-50 text-brand-700' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-800' }}">
                            {{ $label }}
                            <span class="rounded-full px-1.5 py-0.5 text-[11px] font-semibold {{ $tab === $key ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600' }}">
                                {{ $counts[$key] }}
                            </span>
                        </a>
                    @endforeach
                    </div>

                    <div class="flex items-center gap-1 rounded-lg bg-gray-100 p-0.5" role="group" aria-label="{{ __('Catalogue layout') }}">
                        <a href="{{ route('discover.index', $queryFor(['view' => 'list'])) }}"
                           title="{{ __('List view') }}" aria-label="{{ __('List view') }}"
                           aria-pressed="{{ $view === 'list' ? 'true' : 'false' }}"
                           class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-theme-xs font-medium transition {{ $view === 'list' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-500 hover:text-gray-800' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <span class="hidden sm:inline">{{ __('List') }}</span>
                        </a>
                        <a href="{{ route('discover.index', $queryFor(['view' => 'grid'])) }}"
                           title="{{ __('Card view') }}" aria-label="{{ __('Card view') }}"
                           aria-pressed="{{ $view === 'grid' ? 'true' : 'false' }}"
                           class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-theme-xs font-medium transition {{ $view === 'grid' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-500 hover:text-gray-800' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5h6v6H4V5zm10 0h6v6h-6V5zM4 13h6v6H4v-6zm10 0h6v6h-6v-6z" />
                            </svg>
                            <span class="hidden sm:inline">{{ __('Cards') }}</span>
                        </a>
                    </div>
                </div>
            </x-dash.card>
            {{-- Results ------------------------------------------------------ --}}
            @if($modules->isEmpty())
                <x-dash.card>
                    <div class="px-6 py-16 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5S19.8 5.5 21 6.25v13C19.8 18.5 18.2 18 16.5 18s-3.3.5-4.5 1.25" />
                            </svg>
                        </span>
                        <p class="mt-3 text-theme-sm font-semibold text-gray-800">{{ __('Nothing here yet') }}</p>
                        <p class="mt-1 text-theme-sm text-gray-500">
                            @if($tab === 'requested')
                                {{ __('You have no enrolment requests waiting for approval.') }}
                            @elseif($tab === 'locked')
                                {{ __('No course is waiting on a prerequisite — everything is open to you.') }}
                            @else
                                {{ __('Try a different search term, or clear the filters to see the whole catalogue.') }}
                            @endif
                        </p>
                        <a href="{{ route('discover.index') }}" class="mt-4 inline-block text-theme-sm font-medium text-brand-600 hover:text-brand-700">{{ __('Reset the catalogue') }}</a>
                    </div>
                </x-dash.card>
            @elseif($view === 'grid')
                {{-- Card view: same data, laid out for browsing rather than scanning. --}}
                <x-dash.card class="overflow-hidden">
                    <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-3">
                        @foreach($modules as $module)
                            @php
                                $status = $statusFor($module);
                                $prereq = $prerequisiteState[$module->id] ?? null;
                                $isLocked = $prereq['locked'] ?? false;
                                $missing = $prereq['missing'] ?? collect();
                            @endphp

                            <a href="{{ route('discover.show', $module) }}"
                               class="group flex h-full flex-col rounded-xl border border-gray-200 bg-white p-4 transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-theme-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="truncate rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-medium text-brand-700">
                                        {{ $module->category->name ?? __('Uncategorised') }}
                                    </span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $status['class'] }}">{{ $status['label'] }}</span>
                                </div>

                                <h3 class="mt-3 line-clamp-2 text-theme-sm font-semibold text-gray-800 group-hover:text-brand-700">{{ $module->title }}</h3>

                                <p class="mt-1 line-clamp-2 text-theme-xs text-gray-500">
                                    {{ $module->description ?: __('No description provided.') }}
                                </p>

                                <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-theme-xs text-gray-500">
                                    <span>{{ trans_choice(':count lesson|:count lessons', $module->lessons_count, ['count' => $module->lessons_count]) }}</span>
                                    @if($module->quizzes_count > 0)
                                        <span class="text-gray-300">·</span>
                                        <span>{{ trans_choice(':count quiz|:count quizzes', $module->quizzes_count, ['count' => $module->quizzes_count]) }}</span>
                                    @endif
                                    @if($module->duration_minutes)
                                        <span class="text-gray-300">·</span>
                                        <span>{{ $module->duration_minutes }} {{ __('min') }}</span>
                                    @endif
                                </div>

                                @if($isLocked && $missing->isNotEmpty())
                                    <p class="mt-2 flex items-start gap-1 text-theme-xs text-warning-700">
                                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        <span>{{ __('Finish first:') }} <span class="font-medium">{{ $missing->pluck('title')->implode(', ') }}</span></span>
                                    </p>
                                @endif

                                <div class="mt-auto flex items-center justify-between gap-2 border-t border-gray-100 pt-3">
                                    <span class="truncate text-theme-xs text-gray-500">{{ $module->creator?->name ?? __('Unknown instructor') }}</span>
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-brand-50 px-2.5 py-1.5 text-theme-xs font-medium text-brand-700 transition group-hover:bg-brand-600 group-hover:text-white">
                                        {{ __('View course') }}
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                        </svg>
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <x-dash.pager :paginator="$modules" />
                </x-dash.card>
            @else
                <x-dash.card class="overflow-hidden">
                    <div class="divide-y divide-gray-100">
                        @foreach($modules as $module)
                            @php
                                $status = $statusFor($module);
                                $prereq = $prerequisiteState[$module->id] ?? null;
                                $isLocked = $prereq['locked'] ?? false;
                                $missing = $prereq['missing'] ?? collect();
                            @endphp

                            <a href="{{ route('discover.show', $module) }}"
                               class="group flex items-start gap-4 px-4 py-4 transition hover:bg-gray-50 sm:items-center sm:px-6">
                                {{-- Category tile --}}
                                <span class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 sm:flex">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 6.25v13m0-13C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5S19.8 5.5 21 6.25v13C19.8 18.5 18.2 18 16.5 18s-3.3.5-4.5 1.25" />
                                    </svg>
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="truncate text-theme-sm font-semibold text-gray-800 group-hover:text-brand-700">{{ $module->title }}</h3>
                                        <span class="inline-flex shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $status['class'] }}">{{ $status['label'] }}</span>
                                    </div>

                                    <p class="mt-0.5 line-clamp-1 text-theme-sm text-gray-500">
                                        {{ $module->description ?: __('No description provided.') }}
                                    </p>

                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-theme-xs text-gray-500">
                                        <span>{{ $module->category->name ?? __('Uncategorised') }}</span>
                                        <span class="text-gray-300">·</span>
                                        <span>{{ trans_choice(':count lesson|:count lessons', $module->lessons_count, ['count' => $module->lessons_count]) }}</span>
                                        @if($module->quizzes_count > 0)
                                            <span class="text-gray-300">·</span>
                                            <span>{{ trans_choice(':count quiz|:count quizzes', $module->quizzes_count, ['count' => $module->quizzes_count]) }}</span>
                                        @endif
                                        @if($module->duration_minutes)
                                            <span class="text-gray-300">·</span>
                                            <span>{{ $module->duration_minutes }} {{ __('min') }}</span>
                                        @endif
                                        <span class="text-gray-300">·</span>
                                        <span>{{ $module->creator?->name ?? __('Unknown instructor') }}</span>
                                    </div>

                                    @if($isLocked && $missing->isNotEmpty())
                                        <p class="mt-1.5 flex flex-wrap items-center gap-1 text-theme-xs text-warning-700">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                            </svg>
                                            {{ __('Finish first:') }}
                                            <span class="font-medium">{{ $missing->pluck('title')->implode(', ') }}</span>
                                        </p>
                                    @endif
                                </div>

                                <div class="hidden shrink-0 items-center gap-2 text-theme-sm font-medium text-gray-500 group-hover:text-brand-700 sm:flex">
                                    {{ __('View course') }}
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    <x-dash.pager :paginator="$modules" />
                </x-dash.card>
            @endif
        </div>
    </div>
</x-app-layout>
