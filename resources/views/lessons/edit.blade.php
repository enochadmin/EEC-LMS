<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Lesson') }} — {{ $lesson->title }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('lessons.update', $lesson) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Training Module') }}</label>
                        <select name="training_module_id" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($modules as $id => $title)
                                <option value="{{ $id }}" @selected(old('training_module_id', $lesson->training_module_id) == $id)>
                                    {{ $title }}
                                </option>
                            @endforeach
                        </select>
                        @error('training_module_id')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Title') }}</label>
                        <input name="title" value="{{ old('title', $lesson->title) }}" required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        @error('title')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Content') }}</label>
                        <textarea name="content" rows="6"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('content', $lesson->content) }}</textarea>
                        @error('content')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Media: any number of videos and PDFs, plus what is already stored -->
                    <div class="border-t border-gray-200 pt-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-1">{{ __('Media & Attachments') }}</h3>
                        <p class="text-sm text-gray-500 mb-4">
                            {{ __('Anything you add here is appended to the lesson. Tick "Delete" to remove a file that is already stored; the first video in the list plays first.') }}
                        </p>

                        <div class="space-y-4">
                            <x-media-uploads name="video_files" kind="video" accept=".mp4,.mov,.avi,.wmv,.webm"
                                :label="__('Videos')"
                                :hint="__('Add the videos in the order they should be watched. Up to 30MB each; one save can carry about :limit in total.', ['limit' => ini_get('post_max_size')])"
                                :existing="$lesson->videos()"
                                :max-file-size="30 * 1024 * 1024"
                                max-label="30MB" />

                            <!-- YouTube Links (multiple) -->
                            @php
                                $existingLinks = [];
                                if ($lesson->youtube_links) {
                                    $existingLinks = json_decode($lesson->youtube_links, true) ?: [];
                                } elseif ($lesson->youtube_link) {
                                    $existingLinks = [$lesson->youtube_link];
                                }
                                $oldLinks = collect(old('youtube_links', []))->filter()->values()->all();
                                if ($oldLinks) {
                                    $existingLinks = $oldLinks;
                                }
                            @endphp
                            <div x-data="{ links: @json($existingLinks ?: ['']) }">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    {{ __('YouTube Links') }}
                                    <span class="text-xs text-gray-500">(You can add multiple links)</span>
                                </label>
                                <template x-for="(link, index) in links" :key="index">
                                    <div class="flex items-center gap-2 mb-2">
                                        <input x-model="links[index]" type="url" name="youtube_links[]"
                                            placeholder="https://www.youtube.com/watch?v=..."
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                        <button type="button" @click="links.splice(index,1)" class="text-xs text-red-600 hover:underline">
                                            {{ __('Remove') }}
                                        </button>
                                    </div>
                                </template>
                                <button type="button" @click="links.push('')" class="text-xs text-indigo-600 hover:underline">
                                    + {{ __('Add Video') }}
                                </button>
                                <p class="mt-1 text-xs text-gray-500">You can upload video files OR provide one or more YouTube links.</p>
                                @error('youtube_links.*')
                                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <x-media-uploads name="pdf_files" kind="document" accept=".pdf"
                                :label="__('PDF documents')"
                                :hint="__('Add as many PDFs as this lesson needs. Up to 10MB per file.')"
                                :existing="$lesson->documents()"
                                :max-file-size="10 * 1024 * 1024"
                                max-label="10MB" />
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Display Order') }}</label>
                            <input type="number" name="order" value="{{ old('order', $lesson->order) }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            @error('order')
                                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Estimated Minutes') }}</label>
                            <input type="number" name="estimated_minutes"
                                value="{{ old('estimated_minutes', $lesson->estimated_minutes) }}"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                            @error('estimated_minutes')
                                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <a href="{{ route('modules.show', $lesson->module) }}" class="text-gray-600 hover:underline">
                            {{ __('Back') }}
                        </a>
                        <button type="submit"
                            class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-500">
                            {{ __('Update Lesson') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

