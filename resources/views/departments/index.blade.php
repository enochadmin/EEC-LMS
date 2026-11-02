<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Departments') }}</h2>
                <p class="mt-1 text-sm text-gray-500">Manage department leads, locations, and aligned courses.</p>
            </div>
            <a href="{{ route('departments.create') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Create department</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-5 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('departments.index') }}" class="flex flex-col gap-3 sm:flex-row">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search department or location" class="w-full rounded-lg border-gray-300 shadow-sm sm:max-w-sm">
                <button class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Search</button>
                @if(request('search'))
                    <a href="{{ route('departments.index') }}" class="self-center text-sm text-gray-500 hover:text-gray-800">Clear</a>
                @endif
            </form>

            @if(session('status'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Department</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Location</th>
                                <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Department head</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">People</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Courses</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($departments as $department)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-4">
                                        <a href="{{ route('departments.show', $department) }}" class="font-medium text-gray-900 hover:text-indigo-700">{{ $department->name }}</a>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-gray-600">{{ $department->location ?: __('Not set') }}</td>
                                    <td class="px-5 py-4">
                                        <p class="text-sm font-medium text-gray-800">{{ $department->head?->name ?? __('Not assigned') }}</p>
                                        @if($department->head?->email)<p class="mt-0.5 text-xs text-gray-500">{{ $department->head->email }}</p>@endif
                                    </td>
                                    <td class="px-5 py-4 text-right text-sm text-gray-700">{{ number_format($department->users_count) }}</td>
                                    <td class="px-5 py-4 text-right text-sm text-gray-700">{{ number_format($department->courses_count) }}</td>
                                    <td class="px-5 py-4 text-right text-sm">
                                        <div class="inline-flex items-center gap-3">
                                            <a href="{{ route('departments.show', $department) }}" class="font-medium text-indigo-600 hover:text-indigo-800">View</a>
                                            <a href="{{ route('departments.edit', $department) }}" class="font-medium text-gray-600 hover:text-gray-900">Edit</a>
                                            <form action="{{ route('departments.destroy', $department) }}" method="POST" onsubmit="return confirm('Delete this department? Courses and users will be unassigned.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-medium text-red-600 hover:text-red-800">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-12 text-center text-sm text-gray-500">No departments found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-5 py-4">{{ $departments->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
