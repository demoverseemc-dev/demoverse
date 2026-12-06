@props(['artist', 'following' => false, 'size' => null, 'block' => false])

{{--
    Follow / Following toggle for an artist.
    - Guests: navigates to sign in.  - Own profile: renders nothing.
    - Signed in: <sakuga-button data-dv-action> POSTs artists.follow; the bridge calls done() only after a 2xx,
      then fires `dv:action` with {following, followers_count}. We update the label and re-broadcast
      `follow-changed` (window) so follower counts elsewhere on the page stay in sync.
--}}
@php($viewer = auth()->user())

@if (! $viewer)
    <x-sk.button :href="route('login')" :size="$size" :block="$block" {{ $attributes }}>
        <x-lucide-user-plus class="mr-1.5 inline size-[1.05em] align-[-0.15em]" aria-hidden="true" />Follow
    </x-sk.button>
@elseif (! $viewer->is($artist))
    <div {{ $attributes->only('class') }}
        x-data="{ following: @js((bool) $following) }"
        x-on:dv:action="if ('following' in $event.detail) { following = $event.detail.following; $dispatch('follow-changed', { username: @js($artist->username), following, followers: $event.detail.followers_count }) }"
    >
        <x-sk.button
            :action="route('artists.follow', $artist)"
            method="POST"
            :size="$size"
            :block="$block"
            {{-- Blade directives don't compile inside component tags, so the name is encoded with Js::from via an echo. --}}
            x-bind:aria-label="(following ? 'Unfollow ' : 'Follow ') + {{ \Illuminate\Support\Js::from($artist->name) }}"
            :aria-label="($following ? 'Unfollow ' : 'Follow ').$artist->name"
        >
            <x-lucide-user-check x-show="following" class="mr-1.5 inline size-[1.05em] align-[-0.15em]" style="{{ $following ? '' : 'display: none;' }}" aria-hidden="true" />
            <x-lucide-user-plus x-show="!following" class="mr-1.5 inline size-[1.05em] align-[-0.15em]" style="{{ $following ? 'display: none;' : '' }}" aria-hidden="true" />
            <span x-text="following ? 'Following' : 'Follow'">{{ $following ? 'Following' : 'Follow' }}</span>
        </x-sk.button>
    </div>
@endif
