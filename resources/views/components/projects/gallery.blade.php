@props(['project'])

{{--
    Project gallery on the project page: a thumbnail grid that opens a fullscreen viewer (dvGallery).
    Images lazy-load; videos load nothing until opened (preload="none" with a poster frame).
--}}
@php
    $items = $project->media->map(fn ($media) => $media->toClientArray($project->title))->values();
    $photos = $items->where('type', 'image')->count();
    $videos = $items->where('type', 'video')->count();
@endphp

@if ($items->isNotEmpty())
    <section class="card p-6 sm:p-8" aria-labelledby="gallery-heading" x-data="dvGallery(@js($items))" x-on:keydown.window="keydown($event)">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <h2 id="gallery-heading" class="section-title">Gallery</h2>
            <p class="text-sm text-ink-2">
                @if ($photos) {{ $photos }} {{ \Illuminate\Support\Str::plural('photo', $photos) }} @endif
                @if ($photos && $videos) · @endif
                @if ($videos) {{ $videos }} {{ \Illuminate\Support\Str::plural('video', $videos) }} @endif
            </p>
        </div>

        <ul class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3" aria-label="Gallery">
            @foreach ($items as $index => $item)
                <li @class(['col-span-2 row-span-2' => $index === 0 && $items->count() >= 5])>
                    <button type="button" x-on:click="show({{ $index }}, $event)"
                        class="group relative block aspect-[4/3] size-full overflow-hidden rounded-2xl bg-surface-2 ring-1 ring-line focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-brand-200"
                        aria-label="Open {{ $item['type'] === 'video' ? 'video' : 'photo' }} {{ $index + 1 }} of {{ $items->count() }}: {{ $item['alt'] }}">
                        @if ($item['thumbnail_url'])
                            <img src="{{ $item['thumbnail_url'] }}" alt="" loading="lazy" decoding="async"
                                class="absolute inset-0 size-full object-cover transition duration-300 group-hover:scale-[1.03] motion-reduce:transition-none motion-reduce:group-hover:scale-100">
                        @else
                            <span class="absolute inset-0 grid place-items-center text-ink-3"><x-lucide-film class="size-8" aria-hidden="true" /></span>
                        @endif
                        @if ($item['type'] === 'video')
                            <span class="absolute inset-0 grid place-items-center" aria-hidden="true">
                                <span class="grid size-12 place-items-center rounded-full bg-black/55 text-white backdrop-blur-sm transition group-hover:bg-brand-600">
                                    <x-lucide-play class="ml-0.5 size-5" />
                                </span>
                            </span>
                            <span class="absolute bottom-2 right-2 rounded-full bg-black/65 px-2 py-0.5 text-[11px] font-semibold text-white" aria-hidden="true">{{ $item['duration'] }}</span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>

        {{-- Fullscreen viewer --}}
        <template x-teleport="body">
            <div x-show="open" x-cloak data-gallery-viewer
                class="fixed inset-0 z-[80] flex flex-col bg-[#0b0914]/95 text-white backdrop-blur-sm"
                role="dialog" aria-modal="true" aria-label="{{ $project->title }} gallery" x-trap.noscroll="open"
                x-transition.opacity.duration.150ms x-ref="viewer" tabindex="-1">
                <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <p class="text-sm font-semibold text-white/85" aria-live="polite" x-text="counter"></p>
                    <button type="button" x-on:click="close()" class="grid size-11 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-white/40" aria-label="Close gallery">
                        <x-lucide-x class="size-5" aria-hidden="true" />
                    </button>
                </div>

                <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16"
                    x-on:touchstart.passive="touchStart($event)" x-on:touchmove.passive="touchMove($event)" x-on:touchend="touchEnd()">
                    <template x-for="(item, i) in items" :key="item.id">
                        <figure x-show="i === index" class="flex size-full flex-col items-center justify-center"
                            :style="{ transform: i === index && dragX ? `translateX(${dragX}px)` : '' }">
                            <template x-if="item.type === 'image' && Math.abs(i - index) <= 1">
                                <img :src="item.url" :alt="item.alt" class="max-h-[calc(100dvh-170px)] max-w-full rounded-lg object-contain shadow-2xl" decoding="async">
                            </template>
                            <template x-if="item.type === 'video' && i === index">
                                <video :src="item.url" :poster="item.thumbnail_url" controls playsinline preload="none"
                                    class="max-h-[calc(100dvh-170px)] max-w-full rounded-lg bg-black shadow-2xl" :aria-label="item.alt"></video>
                            </template>
                            <figcaption class="mt-3 max-w-2xl px-4 text-center text-sm text-white/85" x-show="item.caption" x-text="item.caption"></figcaption>
                        </figure>
                    </template>

                    <button type="button" x-show="items.length > 1" x-on:click="go(-1)"
                        class="absolute left-2 top-1/2 hidden size-12 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-white/40 sm:grid sm:left-4"
                        aria-label="Previous">
                        <x-lucide-chevron-left class="size-6" aria-hidden="true" />
                    </button>
                    <button type="button" x-show="items.length > 1" x-on:click="go(1)"
                        class="absolute right-2 top-1/2 hidden size-12 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-white/40 sm:grid sm:right-4"
                        aria-label="Next">
                        <x-lucide-chevron-right class="size-6" aria-hidden="true" />
                    </button>
                </div>

                {{-- Phones: thumb-friendly controls under the media (swiping also works). --}}
                <div class="flex items-center justify-center gap-4 px-4 pb-[max(1rem,env(safe-area-inset-bottom))] pt-3 sm:hidden" x-show="items.length > 1">
                    <button type="button" x-on:click="go(-1)" class="grid size-12 place-items-center rounded-full bg-white/10" aria-label="Previous"><x-lucide-chevron-left class="size-6" aria-hidden="true" /></button>
                    <span class="text-xs text-white/70">Swipe to browse</span>
                    <button type="button" x-on:click="go(1)" class="grid size-12 place-items-center rounded-full bg-white/10" aria-label="Next"><x-lucide-chevron-right class="size-6" aria-hidden="true" /></button>
                </div>
            </div>
        </template>
    </section>
@endif
