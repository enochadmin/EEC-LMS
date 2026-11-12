@props([
    'name' => 'pdf_files',
    'label' => null,
    'hint' => null,
    'accept' => '.pdf',
    'maxFileSize' => 10 * 1024 * 1024,
    'maxLabel' => '10MB',
    'kind' => 'document',
    'existing' => null,
    'removable' => true,
    'compact' => false,
    'showHint' => true,
    'help' => null,
])

@php
    $existing = collect($existing ?? []);
    $isVideo = $kind === 'video';
    $inputId = 'media-' . str_replace(['[', ']', '_'], '-', $name) . '-' . substr(md5($name . $kind), 0, 6);

    $toBytes = function ($value) {
        $value = trim((string) $value);
        $unit = strtolower(substr($value, -1));
        $number = (float) $value;

        return (int) match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    };
    $postMaxLabel = ini_get('post_max_size');
    $postMaxBytes = $toBytes($postMaxLabel);
@endphp

<div class="rounded-lg border border-gray-200 {{ $compact ? 'bg-white p-3' : 'bg-gray-50 p-4' }}"
     x-data="mediaPicker({ maxFileSize: {{ (int) $maxFileSize }}, maxLabel: '{{ $maxLabel }}', postMax: {{ (int) $postMaxBytes }} })">

    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="flex items-center gap-2 text-sm font-medium text-gray-700">
                {{ $label ?? ($isVideo ? __('Videos') : __('PDF files')) }}
                @if ($help)<x-field-help :text="$help" />@endif
            </p>
            @if ($showHint)<p class="mt-0.5 text-xs text-gray-500">
                {{ $hint ?? __('Add as many as you need. Each file can be up to :size.', ['size' => $maxLabel]) }}
            </p>@endif
        </div>
        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-white border border-gray-200 text-gray-600"
              x-show="files.length > 0" x-cloak>
            <span x-text="files.length"></span>&nbsp;{{ __('selected') }}
        </span>
    </div>
    @if ($isVideo)
        <p class="mt-1 text-xs text-gray-500">{{ __('For browser playback, use MP4 (H.264 video with AAC audio) or WebM.') }}</p>
    @endif

    {{-- The real input: one flat array so PHP receives pdf_files[] / video_files[] --}}
    <input type="file" id="{{ $inputId }}" name="{{ $name }}[]" multiple accept="{{ $accept }}"
           x-ref="input" @change="add($event)" class="sr-only">

    <div class="mt-3">
        <button type="button" @click="$refs.input.click()"
                class="inline-flex items-center px-3 py-2 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <svg class="w-4 h-4 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 4v16m8-8H4" />
            </svg>
            {{ $isVideo ? __('Add videos') : __('Add PDF files') }}
        </button>
        @unless($compact)<span class="ml-2 text-xs text-gray-500">{{ __('You can pick several files at once, and add more later.') }}</span>@endunless
    </div>

    {{-- Newly selected files (removable before saving) --}}
    <ul class="mt-3 space-y-2" x-show="files.length > 0" x-cloak>
        <template x-for="(file, index) in files" :key="file.key">
            <li class="flex items-center justify-between gap-3 rounded-md bg-white border border-gray-200 px-3 py-2">
                <div class="min-w-0 flex items-center gap-2">
                    <span class="text-xs font-semibold text-indigo-600" x-text="index + 1"></span>
                    <div class="min-w-0">
                        <p class="text-sm text-gray-800 truncate" x-text="file.name"></p>
                        <p class="text-xs text-gray-500" x-text="file.sizeLabel"></p>
                    </div>
                </div>
                <button type="button" @click="remove(index)"
                        class="text-xs text-red-600 hover:underline shrink-0">{{ __('Remove') }}</button>
            </li>
        </template>
    </ul>

    <p class="mt-2 text-xs text-red-600" x-show="error" x-cloak x-text="error"></p>
    <p class="mt-2 text-xs text-amber-700" x-show="totalWarning" x-cloak x-text="totalWarning"></p>

    {{-- Files already stored — tick to delete on save --}}
    @if ($existing->isNotEmpty())
        <div class="mt-4 border-t border-gray-200 pt-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">{{ __('Already uploaded') }}</p>
            <ul class="space-y-2">
                @foreach ($existing as $item)
                    <li class="rounded-md bg-white border border-gray-200 px-3 py-2">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex items-center gap-2">
                                <svg class="w-4 h-4 shrink-0 {{ $isVideo ? 'text-blue-600' : 'text-red-600' }}" fill="none"
                                     stroke="currentColor" viewBox="0 0 24 24">
                                    @if ($isVideo)
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    @else
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    @endif
                                </svg>
                                <div class="min-w-0">
                                    <a href="{{ $item->url() }}" target="_blank"
                                       class="text-sm text-indigo-600 hover:underline truncate block">{{ $item->displayTitle() }}</a>
                                    <p class="text-xs text-gray-500">
                                        {{ $isVideo ? __('Video') : __('Document') }} {{ $loop->iteration }}
                                        @if ($item->humanSize())
                                            &bull; {{ $item->humanSize() }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            @if ($removable)
                                <label class="flex items-center text-xs text-red-600 cursor-pointer shrink-0">
                                    <input type="checkbox" name="remove_media[]" value="{{ $item->id }}" class="mr-1">
                                    {{ __('Delete') }}
                                </label>
                            @endif
                        </div>

                        <div class="mt-2 pl-6">
                            <label class="block text-xs text-gray-500 mb-1">{{ __('Title shown to learners') }}</label>
                            <input type="text" name="media_titles[{{ $item->id }}]"
                                   value="{{ old('media_titles.' . $item->id, $item->title) }}"
                                   placeholder="{{ $item->displayTitle() }}"
                                   class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @error($name . '.*')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
    @error($name)
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

@once
    <script>
        if (!window.mediaPicker) {
            window.mediaPicker = function (config) {
                return {
                    files: [],
                    blobs: [],
                    error: '',
                    totalWarning: '',
                    maxFileSize: config.maxFileSize || 0,
                    maxLabel: config.maxLabel || '',
                    postMax: config.postMax || 0,

                    add(event) {
                        const input = event.target;
                        const incoming = Array.from(input.files || []);
                        const merged = this.blobs.slice();

                        this.error = '';

                        incoming.forEach((file) => {
                            if (this.maxFileSize && file.size > this.maxFileSize) {
                                this.error = '"' + file.name + '" is larger than the ' + this.maxLabel + ' limit and was skipped.';
                                return;
                            }

                            const duplicate = merged.some((existing) =>
                                existing.name === file.name &&
                                existing.size === file.size &&
                                existing.lastModified === file.lastModified
                            );

                            if (!duplicate) {
                                merged.push(file);
                            }
                        });

                        this.commit(input, merged);
                    },

                    remove(index) {
                        const input = this.$refs.input;
                        const merged = this.blobs.slice();

                        merged.splice(index, 1);
                        this.commit(input, merged);
                    },

                    commit(input, files) {
                        const dt = new DataTransfer();

                        files.forEach((file) => dt.items.add(file));

                        if (files.length > 0) {
                            input.files = dt.files;
                        } else {
                            input.value = '';
                        }

                        this.blobs = files;
                        this.files = files.map((file, index) => ({
                            key: file.name + '-' + file.size + '-' + index,
                            name: file.name,
                            sizeLabel: this.sizeLabel(file.size),
                        }));

                        const total = files.reduce((carry, file) => carry + file.size, 0);

                        this.totalWarning = this.postMax && total > this.postMax
                            ? 'The selected files total ' + this.sizeLabel(total) + ', which is more than the server accepts in one submission (' + this.sizeLabel(this.postMax) + '). Remove some or save in batches.'
                            : '';
                    },

                    sizeLabel(bytes) {
                        if (bytes < 1024) {
                            return bytes + ' B';
                        }

                        if (bytes < 1024 * 1024) {
                            return (bytes / 1024).toFixed(0) + ' KB';
                        }

                        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
                    },
                };
            };
        }
    </script>
@endonce
