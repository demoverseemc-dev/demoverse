@php
    $previous = url()->previous();
    $back = $previous !== url()->current() ? $previous : route('home');
@endphp

<x-layouts.public title="Page expired">
    <x-marketing.error-state code="419" icon="timer" title="This page has expired"
        message="For your security, forms expire after a while. Go back, refresh the page and try again. Anything you typed may need to be entered again.">
        <a href="{{ $back }}" class="btn btn-primary">
            <x-lucide-refresh-cw class="size-4" aria-hidden="true" /> Go back and try again
        </a>
        <a href="{{ route('home') }}" class="btn btn-outline">Back to home</a>
    </x-marketing.error-state>
</x-layouts.public>
