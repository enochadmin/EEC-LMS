<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Training Modules') }}
            </h2>
            @can('manage modules')
                <a href="{{ route('modules.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-500">
                    {{ __('Create Module') }}
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-100 border border-green-200 text-green-800 px-4 py-3 rounded">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <x-search-form :route="route('modules.index')" placeholder="Search by title or description..." />
                    
                    @if($isInstructorView)
                        <section class="mb-8 rounded-xl border border-indigo-100 bg-indigo-50/50 p-4 sm:p-5">
                            <div class="mb-4 flex items-start justify-between gap-3">
                                <div><h3 class="text-lg font-semibold text-gray-900">{{ __('Modules created by you') }}</h3><p class="mt-1 text-sm text-gray-500">{{ __('You own these courses and can edit their details.') }}</p></div>
                                <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">{{ $myModules->total() }}</span>
                            </div>
                            @include('modules.partials.table', ['items' => $myModules, 'canManageAllModules' => $canManageAllModules])
                        </section>

                        <section class="rounded-xl border border-gray-200 p-4 sm:p-5">
                            <div class="mb-4 flex items-start justify-between gap-3">
                                <div><h3 class="text-lg font-semibold text-gray-900">{{ __('Available modules') }}</h3><p class="mt-1 text-sm text-gray-500">{{ $canManageAllModules ? __('Courses created by other instructors. Your instructor manager role lets you manage these courses as well.') : __('Other courses in the system. You can view these, but only their creator can edit them.') }}</p></div>
                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">{{ $availableModules->total() }}</span>
                            </div>
                            @include('modules.partials.table', ['items' => $availableModules, 'canManageAllModules' => $canManageAllModules, 'showCreator' => true])
                        </section>
                    @else
                        <h3 class="mb-4 text-lg font-semibold text-gray-900">{{ __('All Modules') }}</h3>
                        @include('modules.partials.table', ['items' => $modules, 'canManageAllModules' => $canManageAllModules])
                    @endif
                </div>
            </div>

            @if (isset($assignments) && $assignments->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">{{ __('Your assignments') }}</h3>
                        <ul class="space-y-3">
                            @foreach ($assignments as $assignment)
                                <li class="flex items-center justify-between text-sm">
                                    <div>
                                        <p class="font-medium text-gray-900">
                                            {{ $assignment->module?->title ?? __('Unknown module') }}
                                        </p>
                                        <p class="text-gray-500">
                                            {{ __('Due :date', ['date' => optional($assignment->due_date)->format('M d, Y') ?? __('TBD')]) }}
                                        </p>
                                    </div>
                                    <span class="text-xs uppercase tracking-wide text-gray-500">
                                        {{ $assignment->status }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

