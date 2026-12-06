@props(['user'])

{{-- Clearly labels seeded demonstration content. --}}
@if ($user?->is_demo)
    <span {{ $attributes->class('badge badge-neutral !px-2 !py-0.5 !text-[11px]') }} title="This is sample content created for demonstration.">
        Demo
    </span>
@endif
