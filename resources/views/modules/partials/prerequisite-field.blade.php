{{-- Searchable multi-select shared by the manual builder, template wizard and editor. --}}
@php
    $options = collect($prerequisiteOptions ?? []);
    $chosen = collect(old('prerequisites', $selectedPrerequisites ?? []))->map(fn ($id) => (int) $id)->values()->all();
    $compact = $compact ?? false;
    $dynamicCourseType = $dynamicCourseType ?? false;
    $searchableOptions = $options->map(fn ($option) => [
        'id' => (int) $option->id,
        'title' => $option->title,
        'status' => $option->status ?? 'published',
    ])->values();
@endphp

<div x-data="{
    open: false,
    query: '',
    selected: @js($chosen),
    options: @js($searchableOptions),
    matches() {
        const query = this.query.trim().toLocaleLowerCase();
        return this.options.filter(option => option.title.toLocaleLowerCase().includes(query) && !this.selected.includes(Number(option.id)));
    },
    selectedOptions() { return this.options.filter(option => this.selected.includes(Number(option.id))); },
    toggle(id) {
        id = Number(id);
        this.selected = this.selected.includes(id) ? this.selected.filter(value => value !== id) : [...this.selected, id];
    }
}" @click.outside="open = false" class="relative">
    <label for="prerequisite-search" class="mb-1.5 flex items-center gap-2 text-sm font-medium text-gray-700">
        {{ __('Prerequisite courses') }}
        @if($compact)<x-field-help :text="__('Learners must complete every selected course before enrolling. Search and select one or more courses, or leave this empty for an open course.')" />@endif
    </label>

    @if ($options->isEmpty())
        <p class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-4 py-3 text-sm text-gray-500">
            {{ __('There are no other courses yet, so this course is open to every learner.') }}
        </p>
    @else
        <div class="rounded-xl border border-gray-300 bg-white shadow-sm focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500">
            <div class="flex min-h-12 flex-wrap items-center gap-2 px-3 py-2">
                <template x-for="option in selectedOptions()" :key="option.id">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 py-1 pl-3 pr-1.5 text-sm font-medium text-indigo-700">
                        <span x-text="option.title"></span>
                        <button type="button" @click="toggle(option.id)" :aria-label="'{{ __('Remove prerequisite') }}: ' + option.title" class="rounded-full p-0.5 hover:bg-indigo-100">&times;</button>
                        <input type="hidden" name="prerequisites[]" :value="option.id" @if($dynamicCourseType)x-bind:disabled="courseType === 'free'"@endif>
                    </span>
                </template>
                <input id="prerequisite-search" type="search" x-model="query" @focus="open = true" @input="open = true" @keydown.escape="open = false"
                    @if($dynamicCourseType)x-bind:disabled="courseType === 'free'"@endif
                    placeholder="{{ __('Search courses by name…') }}" :aria-expanded="open.toString()" aria-controls="prerequisite-options"
                    class="min-w-48 flex-1 border-0 p-1 text-sm shadow-none focus:ring-0 disabled:cursor-not-allowed disabled:bg-white">
            </div>
        </div>
        <div id="prerequisite-options" x-show="open" x-cloak class="absolute z-20 mt-2 max-h-60 w-full overflow-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg" role="listbox" aria-label="{{ __('Prerequisite courses') }}">
            <template x-for="option in matches()" :key="option.id">
                <button type="button" role="option" @click="toggle(option.id); query = ''; open = true" class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-700">
                    <span x-text="option.title"></span>
                    <span x-show="option.status !== 'published'" class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-500" x-text="option.status"></span>
                </button>
            </template>
            <p x-show="matches().length === 0" class="px-4 py-3 text-sm text-gray-500">{{ __('No matching courses found.') }}</p>
        </div>
        @unless($compact)
            <p class="mt-2 text-xs text-gray-500">{{ __('Search by course name and select any prerequisites. Learners must complete all selected courses before enrollment.') }}</p>
        @endunless
    @endif

    @error('prerequisites')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
    @error('prerequisites.*')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
