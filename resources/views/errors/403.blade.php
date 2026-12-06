@php
    $reason = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $message = $reason !== '' && $reason !== 'This action is unauthorized.' && $reason !== 'Forbidden'
        ? $reason
        : "You don't have permission to view this page or perform this action. If you think this is a mistake, make sure you're signed in to the right account.";
@endphp

<x-layouts.public title="Access denied">
    <x-marketing.error-state code="403" icon="lock" title="This area is off-limits" :message="$message">
        <a href="{{ route('home') }}" class="btn btn-primary">
            <x-lucide-house class="size-4" aria-hidden="true" /> Back to home
        </a>
        @guest
            <a href="{{ route('login') }}" class="btn btn-outline">
                <x-lucide-log-in class="size-4" aria-hidden="true" /> Sign in
            </a>
        @else
            <a href="{{ route('dashboard') }}" class="btn btn-outline">Go to Dashboard</a>
        @endguest
    </x-marketing.error-state>
</x-layouts.public>
