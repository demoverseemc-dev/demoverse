@php
    $retryAfter = isset($exception) && method_exists($exception, 'getHeaders') ? (int) ($exception->getHeaders()['Retry-After'] ?? 0) : 0;
    $wait = $retryAfter > 90 ? 'about '.ceil($retryAfter / 60).' minutes' : ($retryAfter > 0 ? $retryAfter.' seconds' : 'a minute');
@endphp

<x-layouts.public title="Too many requests">
    <x-marketing.error-state code="429" icon="timer" title="Let's slow down for a moment"
        message="You've made a lot of requests in a short time, so we've paused things briefly to keep {{ config('demoverse.brand') }} fast and safe for everyone. Please try again in {{ $wait }}.">
        <a href="{{ route('home') }}" class="btn btn-primary">
            <x-lucide-house class="size-4" aria-hidden="true" /> Back to home
        </a>
        <a href="{{ route('faq') }}" class="btn btn-outline">Read the FAQ</a>
    </x-marketing.error-state>
</x-layouts.public>
