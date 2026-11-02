<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('departments.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; Departments</a>
                <h2 class="mt-1 text-xl font-semibold leading-tight text-gray-800">{{ $department->name }}</h2>
            </div>
            <a href="{{ route('departments.edit', $department) }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Edit department</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Department head</p>
                    <p class="mt-2 text-lg font-semibold text-gray-900">{{ $department->head?->name ?? __('Not assigned') }}</p>
                    @if($department->head?->email)<p class="mt-1 text-sm text-gray-500">{{ $department->head->email }}</p>@endif
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Location</p>
                    <p class="mt-2 text-lg font-semibold text-gray-900">{{ $department->location ?: __('Not set') }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">People in department</p>
                    <p class="mt-2 text-lg font-semibold text-gray-900">{{ number_format($department->users_count) }}</p>
                </div>
            </section>

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                    <div>
                        <h3 class="font-semibold text-gray-900">Courses aligned with {{ $department->name }}</h3>
                        <p class="mt-1 text-sm text-gray-500">Courses assigned to this department.</p>
                    </div>
                    <a href="{{ route('modules.create') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Create course</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Course</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Enrollments</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($courses as $course)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-gray-900">{{ $course->title }}</p>
                                        <p class="mt-1 text-xs text-gray-500">{{ $course->category?->name ?? __('Uncategorized') }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $course->status === 'published' ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-700' }}">{{ ucfirst($course->status) }}</span>
                                    </td>
                                    <td class="px-5 py-4 text-right text-sm text-gray-700">{{ number_format($course->assignments_count) }}</td>
                                    <td class="px-5 py-4 text-right"><a href="{{ route('modules.show', $course) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">View course</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-12 text-center text-sm text-gray-500">No courses are aligned with this department yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($courses->hasPages())
                    <div class="border-t border-gray-200 px-5 py-4">{{ $courses->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
