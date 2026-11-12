<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50 text-left font-semibold text-gray-600">
            <tr>
                <th class="px-4 py-2">{{ __('Title') }}</th>
                @if($showCreator ?? false)<th class="px-4 py-2">{{ __('Created by') }}</th>@endif
                <th class="px-4 py-2">{{ __('Category') }}</th>
                <th class="px-4 py-2">{{ __('Status') }}</th>
                <th class="px-4 py-2">{{ __('Lessons') }}</th>
                <th class="px-4 py-2">{{ __('Quizzes') }}</th>
                <th class="px-4 py-2 text-right">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($items as $module)
                @php($mayEdit = $canManageAllModules || (int) $module->created_by === (int) auth()->id())
                <tr>
                    <td class="px-4 py-2"><a href="{{ route('modules.show', $module) }}" class="font-medium text-indigo-600 hover:underline">{{ $module->title }}</a></td>
                    @if($showCreator ?? false)<td class="px-4 py-2 text-gray-600">{{ $module->creator?->name ?? __('Unknown') }}</td>@endif
                    <td class="px-4 py-2">{{ $module->category?->name ?? __('Uncategorized') }}</td>
                    <td class="px-4 py-2 capitalize"><span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold @class(['bg-yellow-100 text-yellow-800' => $module->status === 'draft', 'bg-green-100 text-green-800' => $module->status === 'published', 'bg-gray-100 text-gray-800' => $module->status === 'archived'])">{{ $module->status }}</span></td>
                    <td class="px-4 py-2">{{ $module->lessons_count }}</td>
                    <td class="px-4 py-2">{{ $module->quizzes_count }}</td>
                    <td class="px-4 py-2"><div class="flex items-center justify-end gap-3"><a href="{{ route('modules.show', $module) }}" class="text-indigo-600 hover:underline">{{ __('View') }}</a>@if(auth()->user()->can('manage modules') && $mayEdit)<a href="{{ route('modules.edit', $module) }}" class="text-gray-600 hover:underline">{{ __('Edit') }}</a>@endif</div></td>
                </tr>
            @empty
                <tr><td colspan="{{ ($showCreator ?? false) ? 7 : 6 }}" class="px-4 py-8 text-center text-gray-500">{{ __('No modules found.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $items->links() }}</div>
