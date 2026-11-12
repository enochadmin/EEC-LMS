<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    {{--
        One shell, three role views. Every dashboard starts with the same
        greeting block, four metric cards, a trend chart beside a gauge and a
        pair of detail cards — only the data and the wording change.
    --}}
    @if($isAdminDashboard ?? false)
        @include('dashboard.admin')
    @elseif(!empty($instructorInsights))
        @include('dashboard.instructor')
    @else
        @include('dashboard.learner')
    @endif
</x-app-layout>