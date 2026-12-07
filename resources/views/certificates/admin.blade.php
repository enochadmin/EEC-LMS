<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Manage Certificates') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="bg-green-100 border border-green-200 text-green-800 px-4 py-3 rounded mb-4">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if($isAdmin)
                        <form method="GET" action="{{ route('admin.certificates.index') }}" class="mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                            <label class="text-sm text-gray-700 lg:col-span-2">{{ __('Learner name or course') }}
                                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search certificates...') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            </label>
                            <label class="text-sm text-gray-700">{{ __('Course') }}
                                <select name="module_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"><option value="">{{ __('All courses') }}</option>@foreach($modules as $module)<option value="{{ $module->id }}" @selected(($filters['module_id'] ?? '') == $module->id)>{{ $module->title }}</option>@endforeach</select>
                            </label>
                            <label class="text-sm text-gray-700">{{ __('Department') }}
                                <select name="department_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"><option value="">{{ __('All departments') }}</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(($filters['department_id'] ?? '') == $department->id)>{{ $department->name }}</option>@endforeach</select>
                            </label>
                            <label class="text-sm text-gray-700">{{ __('From') }}<input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></label>
                            <label class="text-sm text-gray-700">{{ __('To') }}<input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></label>
                            <div class="flex gap-2 lg:col-span-6"><button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">{{ __('Filter') }}</button><a href="{{ route('admin.certificates.index') }}" class="px-4 py-2 text-gray-600 hover:underline">{{ __('Clear') }}</a></div>
                        </form>
                    @else
                        <x-search-form :route="route('admin.certificates.index')" placeholder="Search by student or module..." />
                    @endif
                    
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">
                        @if($isAdmin)
                            {{ __('All Certificates') }}
                        @else
                            {{ __('Certificates Issued By Me') }}
                        @endif
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left font-semibold text-gray-600">
                                <tr>
                                    <th class="px-4 py-2">{{ __('Certificate #') }}</th>
                                    <th class="px-4 py-2">{{ __('Student') }}</th>
                                    <th class="px-4 py-2">{{ __('Module') }}</th>
                                    @if($isAdmin)
                                        <th class="px-4 py-2">{{ __('Department') }}</th>
                                    @endif
                                    @if($isAdmin)
                                        <th class="px-4 py-2">{{ __('Issued By') }}</th>
                                    @endif
                                    <th class="px-4 py-2">{{ __('Issued Date') }}</th>
                                    <th class="px-4 py-2 text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($certificates as $certificate)
                                    <tr>
                                        <td class="px-4 py-2 font-mono text-xs">{{ $certificate->certificate_number }}</td>
                                        <td class="px-4 py-2 font-medium text-gray-900">{{ $certificate->user->name }}</td>
                                        <td class="px-4 py-2 text-gray-600">{{ $certificate->module->title }}</td>
                                        @if($isAdmin)
                                            <td class="px-4 py-2 text-gray-600">{{ $certificate->user->department?->name ?? __('Unassigned') }}</td>
                                        @endif
                                        @if($isAdmin)
                                            <td class="px-4 py-2 text-gray-600">
                                                {{ $certificate->issuer?->name ?? __('System') }}
                                            </td>
                                        @endif
                                        <td class="px-4 py-2 text-gray-500">
                                            {{ $certificate->issued_at->format('M d, Y') }}
                                        </td>
                                        <td class="px-4 py-2">
                                            <div class="flex items-center justify-end gap-2">
                                                @if($certificate->isRevoked())
                                                    <span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/20">
                                                        {{ __('Revoked') }} · {{ $certificate->revoked_at->format('M d, Y') }}
                                                    </span>
                                                @else
                                                    <a href="{{ route('certificates.view', $certificate) }}" target="_blank" rel="noopener"
                                                        class="text-gray-900 hover:underline text-sm font-medium">
                                                        {{ __('View') }}
                                                    </a>
                                                    <a href="{{ route('certificates.download', $certificate) }}"
                                                        class="text-indigo-600 hover:underline text-sm">
                                                        {{ __('Download') }}
                                                    </a>
                                                    <form action="{{ route('admin.certificates.destroy', $certificate) }}" 
                                                          method="POST" class="inline"
                                                          onsubmit="return confirm('{{ __('Are you sure you want to revoke this certificate? This action cannot be undone.') }}');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="text-red-600 hover:underline text-sm">
                                                            {{ __('Revoke') }}
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $isAdmin ? 7 : 5 }}" class="px-4 py-6 text-center text-gray-500">
                                            {{ __('No certificates found.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $certificates->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
