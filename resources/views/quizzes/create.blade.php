<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Create Quiz') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('quizzes.store') }}" method="POST" class="space-y-6">
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Training Module') }}</label>
                        <select name="training_module_id" required onchange="if(this.value) window.location='{{ route('quizzes.create') }}?module_id='+this.value"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Select module') }}</option>
                            @foreach ($modules as $id => $title)
                                <option value="{{ $id }}" @selected(old('training_module_id', $selectedModule) == $id)>
                                    {{ $title }}
                                </option>
                            @endforeach
                        </select>
                        @error('training_module_id')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    @if($lessons->isNotEmpty())
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Attach to lesson (optional)') }}</label>
                            <select name="lesson_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="">{{ __('Course final quiz') }}</option>
                                @foreach($lessons as $lesson)
                                    <option value="{{ $lesson->id }}" @selected(old('lesson_id') == $lesson->id)>{{ $lesson->title }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">{{ __('Attach quizzes to lessons for lesson-by-lesson assessment. Leave blank for a final course quiz.') }}</p>
                            @error('lesson_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Quiz Title') }}</label>
                        <input name="title" value="{{ old('title') }}" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        @error('title')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Passing Score (%)') }}</label>
                        <input type="number" name="passing_score" min="1" max="100" value="{{ old('passing_score', 70) }}"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        @error('passing_score')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('quizzes.index') }}" class="text-gray-600 hover:underline">
                            {{ __('Cancel') }}
                        </a>
                        <button type="submit"
                            class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-500">
                            {{ __('Create Quiz') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

