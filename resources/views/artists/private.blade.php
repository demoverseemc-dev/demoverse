{{-- Shown (HTTP 403) when a profile is private. Deliberately reveals nothing about the account. --}}
<x-layouts.app title="Private profile">
    <div class="mx-auto max-w-2xl py-6 sm:py-12">
        <x-ui.empty-state icon="lock" title="This profile is private" description="The artist has chosen to keep their profile private, so only they can see it.">
            <x-sk.button :href="route('artists.index')">Discover Artists</x-sk.button>
            <a href="{{ route('explore') }}" class="btn btn-outline">Explore</a>
        </x-ui.empty-state>
    </div>
</x-layouts.app>
