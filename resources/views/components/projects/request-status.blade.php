@props(['status'])

{{-- Collaboration request status badge. --}}
@php
    $classes = match ($status) {
        \App\Enums\CollaborationRequestStatus::Accepted => 'badge-success',
        \App\Enums\CollaborationRequestStatus::Rejected => 'badge-danger',
        \App\Enums\CollaborationRequestStatus::Pending => 'badge-warning',
        default => 'badge-neutral',
    };
    $label = $status === \App\Enums\CollaborationRequestStatus::Rejected ? 'Declined' : $status->label();
@endphp

<span {{ $attributes->class(['badge', $classes]) }}>{{ $label }}</span>
