@props([
    'videos',
    'title' => null,
])

@php
    $items = collect($videos)->map(fn ($video) => [
        'title' => $video->displayTitle(),
        'url' => $video->url(),
        'size' => $video->humanSize(),
    ])->filter(fn ($item) => filled($item['url']))->values()->all();

    $count = count($items);
@endphp

@if ($count > 0)
    <div x-data="videoPlaylist(@js($items))" x-init="load()" class="space-y-3">
        <div class="flex items-baseline justify-between gap-3">
            <h3 class="text-lg font-semibold text-gray-900">{{ $title ?? __('Videos') }}</h3>
            <span class="text-xs text-gray-500">
                {{ __('Video') }} <span x-text="index + 1"></span> {{ __('of') }} {{ $count }}
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            {{-- Player --}}
            <div class="lg:col-span-2">
                <div class="relative bg-black rounded-lg overflow-hidden aspect-video">
                    <video x-ref="player" class="w-full h-full bg-black" controls preload="metadata" playsinline
                           @ended="onEnded()" x-on:error="failed = true" @loadeddata="failed = false"></video>

                    <div x-show="failed" x-cloak style="display: none;"
                         class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-gray-950/95 p-6 text-center text-white">
                        <p class="font-semibold">{{ __('This video could not be played') }}</p>
                        <p class="max-w-md text-sm text-gray-300">{{ __('Use MP4 (H.264 video with AAC audio) or WebM. Older AVI, WMV and some MOV files are not supported by browsers.') }}</p>
                        <template x-if="current">
                            <a :href="current.url" target="_blank" rel="noopener noreferrer"
                               class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium hover:bg-indigo-500">{{ __('Open video file') }}</a>
                        </template>
                    </div>

                    {{-- Shown once the current video reaches the end --}}
                    <div x-show="finished" x-cloak style="display: none;" x-transition.opacity
                         class="absolute inset-0 bg-black/80 flex flex-col items-center justify-center text-center px-6 gap-3">
                        <p class="text-xs uppercase tracking-widest text-gray-300">
                            <span x-text="hasNext ? '{{ __('Up next') }}' : '{{ __('All videos finished') }}'"></span>
                        </p>

                        <template x-if="hasNext">
                            <button type="button" @click="next()"
                                    class="inline-flex items-center px-5 py-3 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-500 shadow-lg">
                                <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M4 4l10 6-10 6V4z" />
                                </svg>
                                {{ __('Watch the next video') }}
                            </button>
                        </template>

                        <p class="text-sm text-gray-200 max-w-sm" x-text="current ? current.title : ''"></p>
                        <button type="button" @click="replay()" class="text-xs text-gray-300 hover:text-white underline">
                            {{ __('Watch this one again') }}
                        </button>
                    </div>
                </div>

                <div class="mt-2 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-900 truncate" x-text="current ? current.title : ''"></p>
                        <p class="text-xs text-gray-500" x-text="current && current.size ? current.size : ''"></p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="previous()" :disabled="index === 0"
                                class="px-3 py-1.5 text-xs font-medium rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed">
                            {{ __('Previous') }}
                        </button>
                        <button type="button" @click="next()" :disabled="! hasNext"
                                class="px-3 py-1.5 text-xs font-medium rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed">
                            {{ __('Next') }}
                        </button>
                    </div>
                </div>
            </div>

            {{-- Playlist --}}
            <aside class="lg:col-span-1">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">{{ __('Playlist') }}</p>
                <ol class="space-y-1 max-h-[22rem] overflow-y-auto pr-1">
                    <template x-for="(video, i) in items" :key="i">
                        <li>
                            <button type="button" @click="play(i)"
                                    class="w-full text-left flex items-start gap-2 rounded-md px-2 py-2 border"
                                    :class="i === index ? 'bg-indigo-50 border-indigo-200' : 'border-transparent hover:bg-gray-50'">
                                <span class="mt-0.5 flex items-center justify-center w-5 h-5 rounded-full text-[10px] font-bold shrink-0"
                                      :class="i === index ? 'bg-indigo-600 text-white' : (watched.includes(i) ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600')"
                                      x-text="i + 1"></span>
                                <span class="min-w-0">
                                    <span class="block text-sm truncate"
                                          :class="i === index ? 'text-indigo-800 font-medium' : 'text-gray-800'"
                                          x-text="video.title"></span>
                                    <span class="block text-xs text-gray-500" x-text="video.size || ''"></span>
                                </span>
                            </button>
                        </li>
                    </template>
                </ol>
            </aside>
        </div>
    </div>

    @once
        <script>
            if (!window.videoPlaylist) {
                window.videoPlaylist = function (items) {
                    return {
                        items: items,
                        index: 0,
                        finished: false,
                        failed: false,
                        watched: [],

                        get current() {
                            return this.items[this.index] || null;
                        },

                        get hasNext() {
                            return this.index < this.items.length - 1;
                        },

                        load(autoplay = false) {
                            const player = this.$refs.player;

                            if (!player || !this.current) {
                                return;
                            }

                            this.finished = false;
                            this.failed = false;
                            player.src = this.current.url;
                            player.load();

                            if (autoplay) {
                                player.play().catch(() => {});
                            }
                        },

                        play(moveTo) {
                            if (moveTo < 0 || moveTo >= this.items.length) {
                                return;
                            }

                            this.index = moveTo;
                            this.load(true);
                        },

                        next() {
                            if (!this.hasNext) {
                                return;
                            }

                            this.index += 1;
                            this.load(true);
                        },

                        previous() {
                            if (this.index === 0) {
                                return;
                            }

                            this.index -= 1;
                            this.load(true);
                        },

                        onEnded() {
                            this.finished = true;

                            if (!this.watched.includes(this.index)) {
                                this.watched.push(this.index);
                            }
                        },

                        replay() {
                            const player = this.$refs.player;

                            this.finished = false;

                            if (!player) {
                                return;
                            }

                            player.currentTime = 0;
                            player.play().catch(() => {});
                        },
                    };
                };
            }
        </script>
    @endonce
@endif
