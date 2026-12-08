@php
    use App\Support\Entitlements;

    /** @var \App\Models\Project $project */
    /** @var array{used: int, limit: int, premium: bool} $galleryUsage */
    /** @var \App\Support\Entitlements $galleryLimits */
    $config = [
        'items' => $project->media->map(fn ($media) => $media->toClientArray($project->title))->values(),
        'usage' => $galleryUsage,
        'limits' => [
            'max_edge' => (int) config('demoverse.uploads.kinds.gallery.max_edge'),
            'max_image_bytes' => (int) config('demoverse.uploads.max_kb') * 1024,
            'video_max_bytes' => $galleryLimits->videoMaxBytes(),
            'video_max_seconds' => $galleryLimits->videoMaxSeconds(),
            'premium_photos' => (int) config('premium.plans.premium.photos_per_project'),
            'premium_video_bytes' => (int) config('premium.plans.premium.video_max_bytes'),
            'premium_video_seconds' => (int) config('premium.plans.premium.video_max_seconds'),
            'upgrade_url' => route('premium.show'),
        ],
        'endpoints' => [
            'photos' => route('projects.media.photos.store', $project),
            'uploads' => route('uploads.store'),
            'videoStart' => route('projects.videos.start', $project),
            'videoBase' => route('projects.videos.start', $project),
            'order' => route('projects.media.reorder', $project),
            'mediaBase' => \Illuminate\Support\Str::beforeLast(route('projects.media.reorder', $project), '/order'),
        ],
    ];
    $videoRule = Entitlements::duration($galleryLimits->videoMaxSeconds()).' · '.Entitlements::bytes($galleryLimits->videoMaxBytes());
@endphp

<section id="gallery" class="card scroll-mt-24 p-6 sm:p-8" aria-labelledby="gallery-heading" x-data="dvMediaManager(@js($config))">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <h2 id="gallery-heading" class="font-display text-lg font-bold text-ink">Gallery</h2>
            <p class="mt-1 text-sm text-ink-2">Photos and videos shown on the project page. Drag to reorder — changes save instantly.</p>
        </div>
        <div class="shrink-0 sm:text-right">
            <p class="text-sm font-semibold text-ink">
                <span x-text="photoCount">{{ $galleryUsage['used'] }}</span> of <span x-text="usage.limit">{{ $galleryUsage['limit'] }}</span> photos
            </p>
            <div class="mt-1.5 h-1.5 w-40 overflow-hidden rounded-full bg-line sm:ml-auto" role="progressbar" aria-label="Photos used"
                :aria-valuenow="photoCount" aria-valuemin="0" :aria-valuemax="usage.limit">
                <div class="h-full rounded-full bg-brand-600 transition-[width]" :style="`width: ${Math.min(100, photoCount / Math.max(1, usage.limit) * 100)}%`"
                    style="width: {{ min(100, $galleryUsage['used'] / max(1, $galleryUsage['limit']) * 100) }}%"></div>
            </div>
            <p class="mt-1.5 text-xs text-ink-2">
                @if ($galleryUsage['premium'])
                    <span class="dv-premium-text font-semibold">Premium</span> gallery · videos up to {{ $videoRule }}
                @else
                    Free plan · videos up to {{ $videoRule }} · <a href="{{ route('premium.show') }}" class="font-semibold text-brand-700 hover:underline">Premium: {{ config('premium.plans.premium.photos_per_project') }} photos</a>
                @endif
            </p>
        </div>
    </div>

    {{-- Drop zone --}}
    <input type="file" x-ref="picker" class="sr-only" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/quicktime,video/webm" x-on:change="pick($event)" tabindex="-1" aria-hidden="true">
    <div role="button" tabindex="0" aria-describedby="gallery-drop-hint"
        x-on:click="openPicker()" x-on:keydown.enter.prevent="openPicker()" x-on:keydown.space.prevent="openPicker()"
        x-on:dragover.prevent="if (dragId === null) dragging = true" x-on:dragleave.prevent="dragging = false" x-on:drop.prevent="drop($event)"
        :class="dragging ? 'border-brand-500 bg-brand-50' : 'border-line-strong hover:border-brand-300'"
        class="mt-6 flex cursor-pointer flex-col items-center gap-2 rounded-2xl border-2 border-dashed bg-surface-2 px-6 py-8 text-center transition-colors">
        <span class="grid size-12 place-items-center rounded-2xl bg-white text-brand-600 shadow-soft ring-1 ring-brand-100">
            <x-lucide-images class="size-5" aria-hidden="true" />
        </span>
        <span class="text-sm font-semibold text-ink">Add photos or videos</span>
        <span id="gallery-drop-hint" class="text-xs text-ink-2">Click or drop files · JPG, PNG, WebP, GIF (optimized before upload) · MP4, MOV, WebM up to {{ $videoRule }}</span>
    </div>

    {{-- Items + uploads in progress --}}
    <ol class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4" aria-label="Gallery items" x-show="items.length || pending.length" x-cloak>
        <template x-for="(item, index) in items" :key="item.id">
            <li class="group relative flex flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-soft transition"
                :data-media-id="item.id"
                :class="dragId === item.id ? 'opacity-40 ring-2 ring-brand-400' : ''"
                draggable="true"
                x-on:dragstart="dragStart($event, item.id)" x-on:dragenter.prevent="dragEnter(item.id)" x-on:dragover.prevent x-on:dragend="dragEnd()">
                <div class="relative aspect-[4/3] cursor-grab bg-surface-2 active:cursor-grabbing">
                    <img :src="item.thumbnail_url" :alt="item.alt" class="absolute inset-0 size-full object-cover" loading="lazy" decoding="async" x-show="item.thumbnail_url">
                    <div class="absolute inset-0 grid place-items-center text-ink-3" x-show="!item.thumbnail_url"><x-lucide-film class="size-8" aria-hidden="true" /></div>
                    <span class="absolute left-2 top-2 rounded-full bg-black/60 px-2 py-0.5 text-[11px] font-semibold text-white" x-text="index + 1" aria-hidden="true"></span>
                    <template x-if="item.type === 'video'">
                        <span class="absolute bottom-2 left-2 inline-flex items-center gap-1 rounded-full bg-black/65 px-2 py-0.5 text-[11px] font-semibold text-white">
                            <x-lucide-play class="size-3" aria-hidden="true" /><span x-text="item.duration"></span>
                        </span>
                    </template>
                    <span class="absolute right-2 top-2 grid size-7 place-items-center rounded-full bg-white/90 text-ink-2 shadow-sm" aria-hidden="true"><x-lucide-grip class="size-4" /></span>
                </div>
                <div class="flex flex-1 flex-col gap-2 p-2.5">
                    <label class="sr-only" :for="`caption-${item.id}`">Caption (also used as alt text)</label>
                    <input :id="`caption-${item.id}`" type="text" maxlength="200" :value="item.caption ?? ''" placeholder="Add a caption"
                        class="control !rounded-lg !px-2.5 !py-1.5 !text-[13px]" x-on:change="saveCaption(item, $event.target.value)" x-on:keydown.enter.prevent="$event.target.blur()">
                    <div class="flex items-center justify-between gap-1">
                        <div class="flex gap-1">
                            <button type="button" data-move="left" class="icon-btn size-8" x-on:click="move(index, -1)" :disabled="index === 0" :aria-label="`Move item ${index + 1} earlier`">
                                <x-lucide-arrow-left class="size-4" aria-hidden="true" />
                            </button>
                            <button type="button" data-move="right" class="icon-btn size-8" x-on:click="move(index, 1)" :disabled="index === items.length - 1" :aria-label="`Move item ${index + 1} later`">
                                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                        <button type="button" class="icon-btn size-8 text-danger-ink hover:bg-red-50" x-on:click="remove(item)" :aria-label="`Remove item ${index + 1}`">
                            <x-lucide-trash-2 class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            </li>
        </template>

        <template x-for="entry in pending" :key="entry.key">
            <li class="relative flex flex-col overflow-hidden rounded-2xl border border-dashed border-brand-200 bg-white">
                <div class="relative aspect-[4/3] bg-surface-2">
                    <img :src="entry.previewUrl" alt="" class="absolute inset-0 size-full object-cover opacity-60" x-show="entry.previewUrl">
                    <div class="absolute inset-0 grid place-items-center" x-show="entry.status !== 'error'">
                        <span class="flex items-center gap-2 rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-brand-800 shadow-sm" role="status">
                            <span class="size-3.5 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600" aria-hidden="true"></span>
                            <span x-text="entry.status === 'processing' ? 'Preparing…' : (entry.status === 'saving' ? 'Checking video…' : `Uploading ${Math.round(entry.progress * 100)}%`)"></span>
                        </span>
                    </div>
                    <div class="absolute inset-0 grid place-items-center bg-red-50/90 p-3 text-center" x-show="entry.status === 'error'" x-cloak>
                        <p class="text-xs font-semibold text-danger-ink" x-text="entry.error" role="alert"></p>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-2 p-2.5">
                    <p class="min-w-0 truncate text-xs text-ink-2" x-text="entry.name"></p>
                    <button type="button" class="btn btn-ghost btn-sm shrink-0" x-on:click="cancelEntry(entry)" x-text="entry.status === 'error' ? 'Dismiss' : 'Cancel'"></button>
                </div>
                <div class="h-1 bg-line" x-show="entry.status === 'uploading'" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="Math.round(entry.progress * 100)">
                    <div class="h-full bg-brand-600 transition-[width]" :style="`width: ${entry.progress * 100}%`"></div>
                </div>
            </li>
        </template>
    </ol>

    <p class="mt-6 rounded-xl bg-surface-2 px-4 py-3 text-sm text-ink-2" x-show="!items.length && !pending.length" @if ($project->media->isNotEmpty()) x-cloak @endif>
        No photos or videos yet. The cover image stays the project’s main picture; the gallery appears below it on the project page.
    </p>

    <p class="sr-only" aria-live="polite" x-text="announcement"></p>
</section>
