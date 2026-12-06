@props(['status'])

{{-- Badge for a CommissionRequestStatus or an OfferingStatus. --}}
@php
    [$class, $icon] = match ($status) {
        \App\Enums\CommissionRequestStatus::Pending => ['badge-warning', 'hourglass'],
        \App\Enums\CommissionRequestStatus::Accepted => ['badge-brand', 'circle-check'],
        \App\Enums\CommissionRequestStatus::InProgress => ['badge-solid', 'brush'],
        \App\Enums\CommissionRequestStatus::Completed => ['badge-success', 'circle-check-big'],
        \App\Enums\CommissionRequestStatus::Cancelled => ['badge-neutral', 'circle-slash'],
        \App\Enums\CommissionRequestStatus::Rejected => ['badge-danger', 'circle-x'],
        \App\Enums\OfferingStatus::Open => ['badge-success', 'circle-dot'],
        \App\Enums\OfferingStatus::Paused => ['badge-warning', 'hourglass'],
        default => ['badge-neutral', 'lock'],
    };
@endphp

<span {{ $attributes->class(['badge', $class]) }}>
    <x-dynamic-component :component="'lucide-'.$icon" class="size-3.5" aria-hidden="true" />
    {{ $status->label() }}
</span>
