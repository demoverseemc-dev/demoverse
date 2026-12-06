<x-layouts.public title="Page not found">
    <x-marketing.error-state code="404" icon="compass" title="This page wandered off"
        message="We couldn't find the page you were looking for. It may have been moved, made private, or never existed. Let's get you back on track.">
        <a href="{{ route('home') }}" class="btn btn-primary">
            <x-lucide-house class="size-4" aria-hidden="true" /> Back to home
        </a>
        <a href="{{ route('explore') }}" class="btn btn-outline">
            <x-lucide-compass class="size-4" aria-hidden="true" /> Explore projects and artists
        </a>
    </x-marketing.error-state>
</x-layouts.public>
