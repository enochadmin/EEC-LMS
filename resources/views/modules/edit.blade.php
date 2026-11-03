<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('modules.show', $module) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">{{ __('Courses') }} <span aria-hidden="true">/</span> {{ $module->title }}</a>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-gray-900">{{ __('Edit course') }}</h1>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold capitalize text-indigo-700">
                <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>{{ $module->status }}
            </span>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <p class="mb-4 text-right text-xs text-gray-500"><span class="font-semibold text-red-500">*</span> {{ __('Required field') }}</p>
            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                    <p class="font-semibold">{{ __('A few details need your attention') }}</p>
                    <p class="mt-1">{{ __('Review the fields marked below and save again.') }}</p>
                </div>
            @endif

            <form action="{{ route('modules.update', $module) }}" method="POST" enctype="multipart/form-data"
                class="space-y-6" x-data="{ courseType: @js(old('course_type', $module->course_type ?? 'free')) }">
                @csrf
                @method('PUT')

                <section class="overflow-visible rounded-2xl border border-gray-200 bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-6 py-5 sm:px-8">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6.75A2.75 2.75 0 016.75 4h10.5A2.75 2.75 0 0120 6.75v10.5A2.75 2.75 0 0117.25 20H6.75A2.75 2.75 0 014 17.25V6.75zM8 8h8M8 12h8M8 16h5"/></svg>
                            </span>
                            <div><h2 class="text-lg font-semibold text-gray-900">{{ __('Course details') }}</h2><p class="text-sm text-gray-500">{{ __('Set the core information learners will see.') }}</p></div>
                        </div>
                    </div>

                    <div class="grid gap-5 px-6 py-6 sm:grid-cols-2 sm:px-8">
                        <div class="sm:col-span-2">
                            <label for="title" class="mb-1.5 flex items-center gap-2 text-sm font-medium text-gray-700">{{ __('Course title') }} <span class="text-red-500" aria-label="{{ __('Required') }}">*</span><x-field-help :text="__('Use a short, descriptive title learners can quickly recognize.')" /></label>
                            <input id="title" name="title" value="{{ old('title', $module->title) }}" required maxlength="255" autocomplete="off"
                                class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm placeholder:text-gray-400 focus:border-indigo-500 focus:ring-indigo-500" />
                            @error('title')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="category_id" class="mb-1.5 flex items-center gap-2 text-sm font-medium text-gray-700">{{ __('Category') }} <span class="text-red-500" aria-label="{{ __('Required') }}">*</span><x-field-help :text="__('Choose the category learners should use to find this course.')" /></label>
                            <select id="category_id" name="category_id" required class="block w-full rounded-xl border-gray-300 px-3 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($categories as $id => $name)
                                    <option value="{{ $id }}" @selected(old('category_id', $module->category_id) == $id)>{{ $name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="department_id" class="mb-1.5 flex items-center gap-2 text-sm font-medium text-gray-700">{{ __('Department') }} <span class="text-xs font-normal text-gray-400">{{ __('Optional') }}</span><x-field-help :text="__('Set a department to support department-level course reporting.')" /></label>
                            <select id="department_id" name="department_id" class="block w-full rounded-xl border-gray-300 px-3 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ __('No department') }}</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected(old('department_id', $module->department_id) == $department->id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                            @error('department_id')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2" x-data="{
                            open: false,
                            query: '',
                            items: @js($advisorOptions->map(fn ($advisor) => ['id' => $advisor->id, 'name' => $advisor->name])->values()),
                            selected: @js(array_map('intval', (array) old('advisors', $selectedAdvisors))),
                            matches() { return this.items.filter(item => item.name.toLowerCase().includes(this.query.toLowerCase()) && !this.selected.includes(Number(item.id))); },
                            selectedItems() { return this.items.filter(item => this.selected.includes(Number(item.id))); },
                            toggle(id) { id = Number(id); this.selected = this.selected.includes(id) ? this.selected.filter(value => value !== id) : [...this.selected, id]; }
                        }" @click.outside="open = false">
                            <label for="advisor-search" class="mb-1.5 flex items-center gap-2 text-sm font-medium text-gray-700">{{ __('Advisors') }} <span class="text-xs font-normal text-gray-400">{{ __('Optional') }}</span><x-field-help :text="__('Search for instructors who can support learners in this course. Select more than one if needed.')" /></label>
                            <div class="relative">
                                <div class="flex min-h-12 flex-wrap items-center gap-2 rounded-xl border border-gray-300 bg-white px-3 py-2 shadow-sm focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500">
                                    <template x-for="advisor in selectedItems()" :key="advisor.id">
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 py-1 pl-3 pr-1.5 text-sm font-medium text-indigo-700">
                                            <span x-text="advisor.name"></span>
                                            <button type="button" @click="toggle(advisor.id)" :aria-label="'{{ __('Remove') }} ' + advisor.name" class="rounded-full p-0.5 hover:bg-indigo-100">&times;</button>
                                            <input type="hidden" name="advisors[]" :value="advisor.id">
                                        </span>
                                    </template>
                                    <input id="advisor-search" type="search" x-model="query" @focus="open = true" @input="open = true" @keydown.escape="open = false"
                                        placeholder="{{ __('Search instructors by name…') }}" class="min-w-48 flex-1 border-0 p-1 text-sm shadow-none focus:ring-0">
                                </div>
                                <div x-show="open" x-cloak class="absolute z-20 mt-2 max-h-56 w-full overflow-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                                    <template x-for="advisor in matches()" :key="advisor.id">
                                        <button type="button" @click="toggle(advisor.id); query = ''; open = true" class="block w-full px-4 py-2.5 text-left text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-700" x-text="advisor.name"></button>
                                    </template>
                                    <p x-show="matches().length === 0" class="px-4 py-3 text-sm text-gray-500">{{ __('No matching instructors found.') }}</p>
                                </div>
                            </div>
                            @error('advisors')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                            @error('advisors.*')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="description" class="mb-1.5 flex items-center gap-2 text-sm font-medium text-gray-700">{{ __('Description') }} <span class="text-xs font-normal text-gray-400">{{ __('Optional') }}</span><x-field-help :text="__('Give learners a quick overview of the course and what they will learn.')" /></label>
                            <textarea id="description" name="description" rows="4" class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $module->description) }}</textarea>
                            @error('description')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                @include('modules.partials.catalog-details-fields', ['module' => $module])

                <section class="overflow-visible rounded-2xl border border-gray-200 bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-6 py-5 sm:px-8">
                        <h2 class="text-lg font-semibold text-gray-900">{{ __('Learning setup') }}</h2>
                        <p class="text-sm text-gray-500">{{ __('Choose how learners move through the course.') }}</p>
                    </div>
                    <div class="space-y-5 px-6 py-6 sm:px-8">
                        <div>
                            <label for="course_type" class="mb-1.5 flex items-center gap-2 text-sm font-medium text-gray-700">{{ __('Course type') }} <span class="text-red-500" aria-label="{{ __('Required') }}">*</span><x-field-help :text="__('Sequential courses unlock lessons in order after approval. Free courses make lessons available after enrollment approval.')" /></label>
                            <select id="course_type" name="course_type" required x-model="courseType" class="block w-full rounded-xl border-gray-300 px-3 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="sequential" @selected(old('course_type', $module->course_type ?? 'free') === 'sequential')>{{ __('Sequential — lessons unlock in order') }}</option>
                                <option value="free" @selected(old('course_type', $module->course_type ?? 'free') === 'free')>{{ __('Free — all lessons available after enrollment') }}</option>
                            </select>
                            @error('course_type')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div x-show="courseType === 'sequential'" x-cloak x-transition.opacity>
                            @include('modules.partials.prerequisite-field', [
                                'prerequisiteOptions' => $prerequisiteOptions,
                                'selectedPrerequisites' => $selectedPrerequisites,
                                'compact' => true,
                                'dynamicCourseType' => true,
                            ])
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="duration_minutes" class="mb-1.5 flex items-center gap-2 text-sm font-medium text-gray-700">{{ __('Duration (minutes)') }} <span class="text-xs font-normal text-gray-400">{{ __('Optional') }}</span><x-field-help :text="__('Enter the estimated time learners need to complete the course.')" /></label>
                                <input id="duration_minutes" type="number" min="1" name="duration_minutes" value="{{ old('duration_minutes', $module->duration_minutes) }}" class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('duration_minutes')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="status" class="mb-1.5 flex items-center gap-2 text-sm font-medium text-gray-700">{{ __('Status') }} <span class="text-red-500" aria-label="{{ __('Required') }}">*</span><x-field-help :text="__('Draft courses stay private. Published courses are available to learners. Archived courses are retired.')" /></label>
                                <select id="status" name="status" required class="block w-full rounded-xl border-gray-300 px-3 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach (['draft', 'published', 'archived'] as $status)
                                        <option value="{{ $status }}" @selected(old('status', $module->status) === $status)>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select>
                                @error('status')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="border-t border-gray-100 pt-5">@include('modules.partials.assignment-settings')</div>
                    </div>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
                    <div class="mb-5 flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v4.25A1.75 1.75 0 006.75 20h10.5A1.75 1.75 0 0019 18.25V14"/></svg>
                        </span>
                        <div><h2 class="text-lg font-semibold text-gray-900">{{ __('Files, videos and links') }}</h2><p class="text-sm text-gray-500">{{ __('Keep course resources together. Add or remove materials before saving.') }}</p></div>
                    </div>

                    <div class="grid gap-4 lg:grid-cols-2">
                        <x-media-uploads name="pdf_files" kind="document" accept=".pdf" :label="__('PDF documents')"
                            :existing="$module->documents()" :max-file-size="10 * 1024 * 1024" max-label="10MB"
                            :compact="true" :show-hint="false" :help="__('Add one or more PDF handouts. Each file can be up to 10MB.')" />
                        <x-media-uploads name="video_files" kind="video" accept=".mp4,.mov,.avi,.wmv,.webm" :label="__('Videos')"
                            :existing="$module->videos()" :max-file-size="30 * 1024 * 1024" max-label="30MB"
                            :compact="true" :show-hint="false" :help="__('Add course videos in the order learners should watch them. Each video can be up to 30MB.')" />
                        <div class="rounded-xl border border-gray-200 bg-white p-4 lg:col-span-2">
                            <label for="youtube_link" class="mb-1.5 flex items-center gap-2 text-sm font-medium text-gray-700">{{ __('Video link') }} <span class="text-xs font-normal text-gray-400">{{ __('Optional') }}</span><x-field-help :text="__('Paste a YouTube video link. It will appear with the uploaded course videos.')" /></label>
                            @if($module->youtube_link)
                                <p class="mb-2 truncate text-xs text-gray-500">{{ __('Current link') }}: <a href="{{ $module->youtube_link }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline">{{ $module->youtube_link }}</a></p>
                            @endif
                            <input id="youtube_link" type="url" name="youtube_link" value="{{ old('youtube_link', $module->youtube_link) }}" placeholder="https://www.youtube.com/watch?v=…" class="block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('youtube_link')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                <div class="flex flex-col-reverse gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <button type="submit" form="delete-module-form" onclick="return confirm('{{ __('Delete this module?') }}');" class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50">{{ __('Delete course') }}</button>
                    <div class="flex flex-col-reverse gap-3 sm:flex-row">
                        <a href="{{ route('modules.show', $module) }}" class="inline-flex items-center justify-center rounded-xl border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">{{ __('Cancel') }}</a>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>{{ __('Save changes') }}
                        </button>
                    </div>
                </div>
            </form>

            <form id="delete-module-form" action="{{ route('modules.destroy', $module) }}" method="POST" class="hidden">@csrf @method('DELETE')</form>
        </div>
    </div>
</x-app-layout>
