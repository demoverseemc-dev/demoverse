@props(['name' => null, 'label', 'description' => null, 'checked' => false, 'disabled' => false, 'tooltip' => null])

{{--
    Original <sakuga-toggle> (role="switch"). Form-associated: sends name=1 only when on (missing = off).
    Read el.checked and listen for `change`. The drawing extends above the switch, so the row keeps overflow visible.
--}}
@php
    app(\App\Support\Sakuga::class)->use('toggle');
    if ($tooltip) {
        app(\App\Support\Sakuga::class)->use('tooltip');
    }
@endphp

<div {{ $attributes->only('class')->class('flex items-center justify-between gap-6 py-4') }}>
    <div class="min-w-0">
        <p class="flex items-center text-[15px] font-semibold text-ink">
            {{ $label }}
            @if ($tooltip)
                <x-sk.tooltip :text="$tooltip" :label="'About '.$label" />
            @endif
        </p>
        @if ($description)
            <p class="mt-1 text-sm leading-relaxed text-ink-2">{{ $description }}</p>
        @endif
    </div>
    <sakuga-toggle
        @if ($name) name="{{ $name }}" value="1" @endif
        label="{{ $label }}"
        @if ($checked) checked @endif
        @if ($disabled) disabled @endif
        {{ $attributes->except('class') }}
    ></sakuga-toggle>
</div>
