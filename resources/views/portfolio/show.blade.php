<x-layouts.app :title="$item->title.' by '.$artist->name" :description="$item->description">
    @php($profile = $artist->profile)

    <div class="space-y-10"
        x-data="{ followers: {{ (int) $artist->followers_count }} }"
        x-on:follow-changed.window="if ($event.detail.username === @js($artist->username)) followers = $event.detail.followers">

        <nav aria-label="Breadcrumb" class="text-sm text-ink-2">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ route('artists.index') }}" class="font-medium hover:text-brand-700">Artists</a></li>
                <li aria-hidden="true"><x-lucide-chevron-right class="size-4 text-ink-3" /></li>
                <li><a href="{{ $artist->profileUrl() }}" class="font-medium hover:text-brand-700">{{ $artist->name }}</a></li>
                <li aria-hidden="true"><x-lucide-chevron-right class="size-4 text-ink-3" /></li>
                <li aria-current="page" class="max-w-[16rem] truncate font-semibold text-ink">{{ $item->title }}</li>
            </ol>
        </nav>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:gap-8">
            <figure class="card flex items-center justify-center overflow-hidden bg-surface-2 p-2 sm:p-3 animate-fade-up">
                <img
                    src="{{ $item->imageUrl() }}"
                    alt="{{ $item->title }}"
                    @if ($item->image_width && $item->image_height) width="{{ $item->image_width }}" height="{{ $item->image_height }}" @endif
                    class="h-auto max-h-[78vh] w-auto max-w-full rounded-xl object-contain"
                    decoding="async"
                >
                <figcaption class="sr-only">{{ $item->title }} by {{ $artist->name }}</figcaption>
            </figure>

            <div class="space-y-6">
                <section class="card p-6" aria-labelledby="artwork-title">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($item->category)
                            <span class="badge badge-brand">{{ $item->category->name }}</span>
                        @endif
                        @unless ($item->is_public)
                            <span class="badge badge-neutral"><x-lucide-lock class="size-3" aria-hidden="true" /> Private — only you can see this</span>
                        @endunless
                    </div>
                    <h1 id="artwork-title" class="mt-3 font-display text-2xl font-extrabold tracking-tight text-ink">{{ $item->title }}</h1>
                    <p class="mt-2 flex items-center gap-1.5 text-sm text-ink-2">
                        <x-lucide-calendar class="size-4 text-ink-3" aria-hidden="true" />
                        @if ($item->created_on)
                            Created <time datetime="{{ $item->created_on->format('Y-m-d') }}">{{ $item->created_on->format('F j, Y') }}</time>
                        @else
                            Added <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->format('F j, Y') }}</time>
                        @endif
                    </p>
                    @if ($item->description)
                        <p class="mt-4 whitespace-pre-line text-[15px] leading-relaxed text-ink-2">{{ $item->description }}</p>
                    @endif

                    @if ($isOwner)
                        <div class="mt-6 flex flex-wrap gap-3 border-t border-line pt-5">
                            <a href="{{ route('portfolio.edit', $item) }}" class="btn btn-outline btn-sm"><x-lucide-pencil class="size-4" aria-hidden="true" /> Edit</a>
                            <form method="POST" action="{{ route('portfolio.destroy', $item) }}" data-dv-confirm="Delete this artwork?" data-dv-confirm-body="“{{ $item->title }}” will be removed from your portfolio. This can't be undone.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger-ghost btn-sm"><x-lucide-trash-2 class="size-4" aria-hidden="true" /> Delete</button>
                            </form>
                        </div>
                    @endif
                </section>

                {{-- Artist mini-card --}}
                <section class="card relative overflow-visible" aria-label="About the artist">
                    <x-profile.cover :profile="$profile" class="h-20 rounded-t-[var(--radius-card)]" />
                    <div class="px-6 pb-6">
                        <div class="-mt-8 flex items-end justify-between gap-3">
                            <a href="{{ $artist->profileUrl() }}" class="rounded-full focus-visible:ring-4 focus-visible:ring-brand-200" tabindex="-1" aria-hidden="true">
                                <x-ui.avatar :user="$artist" size="lg" ring />
                            </a>
                            <x-profile.follow-button :artist="$artist" :following="$isFollowing" size="sm" />
                        </div>
                        <h2 class="mt-3 flex items-center gap-1.5 font-display text-lg font-bold text-ink">
                            <a href="{{ $artist->profileUrl() }}" class="truncate hover:text-brand-700">{{ $artist->name }}</a>
                            <x-ui.verified-badge :user="$artist" />
                            <x-ui.premium-badge :user="$artist" />
                            <x-ui.demo-badge :user="$artist" />
                        </h2>
                        <p class="text-sm text-ink-2">{{ '@'.$artist->username }}</p>
                        <x-ui.role-badges :profile="$profile" :limit="3" class="mt-2" />
                        @if ($profile->bio)
                            <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-ink-2">{{ $profile->bio }}</p>
                        @endif
                        <p class="mt-4 text-sm text-ink-2">
                            <span class="font-display text-base font-extrabold text-ink" aria-live="polite" x-text="followers.toLocaleString()">{{ number_format($artist->followers_count) }}</span>
                            <span x-text="followers === 1 ? 'follower' : 'followers'">{{ Str::plural('follower', $artist->followers_count) }}</span>
                        </p>
                        <a href="{{ $artist->profileUrl() }}" class="link-arrow mt-4">View profile <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
                    </div>
                </section>
            </div>
        </div>

        <section aria-labelledby="more-heading">
            <x-ui.section-heading :title="'More from '.$artist->name" id="more-heading" :href="$more->isNotEmpty() ? $artist->profileUrl() : null" link-label="View portfolio" />
            @if ($more->isEmpty())
                <x-ui.empty-state compact icon="image" :title="$isOwner ? 'This is your only artwork so far' : 'No other artwork yet'" :description="$isOwner ? 'Add more pieces to build out your portfolio.' : 'Follow '.$artist->name.' to see new pieces when they\'re shared.'">
                    @if ($isOwner)
                        <x-sk.button :href="route('portfolio.create')">Add Artwork</x-sk.button>
                    @endif
                </x-ui.empty-state>
            @else
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($more as $other)
                        <x-cards.portfolio-tile :item="$other" />
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
