@php($counts = $adminDashboard['counts'])

<div class="min-w-0 py-6">
    <div class="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
        <section class="overflow-hidden rounded-2xl border border-[#d3eef0] border-l-4 border-l-[#28aeb8] bg-[#edf8f9] text-slate-900 shadow-sm">
            <div class="flex flex-col gap-6 p-6 sm:p-8 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#087c86]">EEC Learning Management</p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Admin overview</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">Manage your people and departments, then keep track of course activity and learner requests.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('users.create') }}" class="inline-flex items-center rounded-lg bg-[#087c86] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#066a73] focus:outline-none focus:ring-2 focus:ring-[#087c86] focus:ring-offset-2 focus:ring-offset-[#edf8f9]">Add user</a>
                    <a href="{{ route('departments.create') }}" class="inline-flex items-center rounded-lg border border-[#b7dfe2] bg-white/80 px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-[#75c4ca] hover:bg-white focus:outline-none focus:ring-2 focus:ring-[#28aeb8] focus:ring-offset-2 focus:ring-offset-[#edf8f9]">Add department</a>
                    <a href="{{ route('modules.create') }}" class="inline-flex items-center rounded-lg border border-[#b7dfe2] bg-white/80 px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-[#75c4ca] hover:bg-white focus:outline-none focus:ring-2 focus:ring-[#28aeb8] focus:ring-offset-2 focus:ring-offset-[#edf8f9]">Create course</a>
                </div>
            </div>
        </section>

        <section aria-label="Learning management summary" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @php($summaryCards = [
                ['label' => 'Total users', 'value' => $counts['users'], 'note' => number_format($counts['learners']) . ' learners', 'href' => route('users.index')],
                ['label' => 'Departments', 'value' => $counts['departments'], 'note' => 'Manage teams and departments', 'href' => route('departments.index')],
                ['label' => 'Published courses', 'value' => $counts['active_courses'], 'note' => 'Available in the catalogue', 'href' => route('modules.index')],
                ['label' => 'Learner enrollments', 'value' => $counts['enrollments'], 'note' => 'Across all courses', 'href' => route('reports.index')],
            ])
            @foreach($summaryCards as $card)
                <a href="{{ $card['href'] }}" class="group rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <p class="text-sm font-medium text-gray-500">{{ __($card['label']) }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900">{{ number_format($card['value']) }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ __($card['note']) }}</p>
                </a>
            @endforeach
            <a href="{{ route('admin.certificates.index') }}" class="group rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <p class="text-sm font-medium text-gray-500">Learner certificates</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-gray-900">{{ number_format($counts['certificates']) }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ number_format($counts['certified_learners']) }} users certified · View certificates</p>
            </a>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
                <p class="text-sm font-medium text-amber-900">Course requests</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-amber-950">{{ number_format($counts['pending_requests']) }}</p>
                <p class="mt-1 text-xs text-amber-800">Pending instructor review</p>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <div class="min-w-0 rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-gray-900">Course requests</h2>
                        <p class="mt-1 text-sm text-gray-500">Learner requests waiting for an instructor decision.</p>
                    </div>
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">{{ number_format($counts['pending_requests']) }} pending</span>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($adminDashboard['requests'] as $request)
                        <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-gray-900">{{ $request->user?->name ?? __('Unknown learner') }}</p>
                                <p class="mt-1 truncate text-sm text-gray-600">{{ $request->module?->title ?? __('Course unavailable') }}</p>
                                <p class="mt-1 text-xs text-gray-400">{{ $request->user?->department?->name ?? __('No department') }}</p>
                            </div>
                            <div class="shrink-0 sm:text-right">
                                <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">{{ __('Awaiting review') }}</span>
                                <p class="mt-1 text-xs text-gray-400">{{ $request->created_at?->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-gray-500">No pending course requests.</p>
                    @endforelse
                </div>
                @if($adminDashboard['requests']->hasPages())
                    <div class="border-t border-gray-100 px-5 py-3">{{ $adminDashboard['requests']->links() }}</div>
                @endif
            </div>

            <div class="min-w-0 rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-gray-900">Courses by enrollment</h2>
                        <p class="mt-1 text-sm text-gray-500">Courses with the most learner enrollments.</p>
                    </div>
                    <a href="{{ route('modules.index') }}" class="shrink-0 text-sm font-medium text-indigo-600 hover:text-indigo-800">All courses <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($adminDashboard['courses'] as $course)
                        <a href="{{ route('modules.show', $course) }}" class="flex items-center justify-between gap-4 px-5 py-4 hover:bg-gray-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-gray-900">{{ $course->title }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ ucfirst($course->status) }}</p>
                            </div>
                            <span class="shrink-0 rounded-lg bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700">{{ number_format($course->learner_enrollments_count) }} enrolled</span>
                        </a>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-gray-500">No courses have been created.</p>
                    @endforelse
                </div>
                @if($adminDashboard['courses']->hasPages())
                    <div class="border-t border-gray-100 px-5 py-3">{{ $adminDashboard['courses']->links() }}</div>
                @endif
            </div>
        </section>

        <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <div class="min-w-0 rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-gray-900">Recent enrollments</h2>
                        <p class="mt-1 text-sm text-gray-500">Learners currently taking courses.</p>
                    </div>
                    <a href="{{ route('reports.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Reports <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($adminDashboard['enrollments'] as $enrollment)
                        <div class="flex items-center justify-between gap-4 px-5 py-4">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-gray-900">{{ $enrollment->user?->name ?? __('Unknown learner') }}</p>
                                <p class="mt-1 truncate text-sm text-gray-600">{{ $enrollment->module?->title ?? __('Course unavailable') }}</p>
                                <p class="mt-1 text-xs text-gray-400">{{ $enrollment->user?->department?->name ?? __('No department') }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-gray-400">{{ $enrollment->created_at?->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-gray-500">No learner enrollments yet.</p>
                    @endforelse
                </div>
                @if($adminDashboard['enrollments']->hasPages())
                    <div class="border-t border-gray-100 px-5 py-3">{{ $adminDashboard['enrollments']->links() }}</div>
                @endif
            </div>

            <div class="min-w-0 rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-gray-900">Recently added learners</h2>
                        <p class="mt-1 text-sm text-gray-500">New learner accounts and their departments.</p>
                    </div>
                    <a href="{{ route('users.index', ['role' => 'learner']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Manage users <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($adminDashboard['learners'] as $learner)
                        <a href="{{ route('users.show', $learner) }}" class="flex items-center justify-between gap-4 px-5 py-4 hover:bg-gray-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-gray-900">{{ $learner->name }}</p>
                                <p class="mt-1 truncate text-xs text-gray-500">{{ $learner->email }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-1 text-xs text-gray-600">{{ $learner->department?->name ?? __('No department') }}</span>
                        </a>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-gray-500">No learner accounts yet.</p>
                    @endforelse
                </div>
                @if($adminDashboard['learners']->hasPages())
                    <div class="border-t border-gray-100 px-5 py-3">{{ $adminDashboard['learners']->links() }}</div>
                @endif
            </div>
        </section>

        <section class="min-w-0 rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-gray-900">Departments</h2>
                    <p class="mt-1 text-sm text-gray-500">Learner distribution by department.</p>
                </div>
                <a href="{{ route('departments.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Manage departments <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="grid grid-cols-1 divide-y divide-gray-100 sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-3 xl:grid-cols-5">
                @forelse($adminDashboard['departments'] as $department)
                    <a href="{{ route('departments.show', $department) }}" class="flex items-center justify-between gap-3 px-5 py-4 hover:bg-gray-50">
                        <span class="truncate text-sm font-medium text-gray-800">{{ $department->name }}</span>
                        <span class="shrink-0 text-sm font-semibold text-indigo-700">{{ number_format($department->learners_count) }}</span>
                    </a>
                @empty
                    <p class="px-5 py-8 text-sm text-gray-500">No departments have been created.</p>
                @endforelse
            </div>
            @if($adminDashboard['departments']->hasPages())
                <div class="border-t border-gray-100 px-5 py-3">{{ $adminDashboard['departments']->links() }}</div>
            @endif
        </section>
    </div>
</div>
