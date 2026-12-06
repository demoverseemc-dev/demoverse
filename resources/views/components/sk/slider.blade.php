@props(['name', 'label', 'value' => 50, 'min' => 0, 'max' => 100, 'step' => 1, 'unit' => '', 'hint' => null, 'tooltip' => null])

{{-- Original <sakuga-slider>. Form-associated. Read el.value; fires input while moving and change on release. --}}
@php
    app(\App\Support\Sakuga::class)->use('slider');
    $current = old($name, $value);
    $error = $errors->first($name);
@endphp

<div {{ $attributes->only('class') }}>
    <p class="field-label">
        {{ $label }}
        @if ($tooltip)
            <x-sk.tooltip :text="$tooltip" :label="'About '.$label" />
        @endif
    </p>
    <sakuga-slider
        name="{{ $name }}"
        label="{{ $label }}"
        value="{{ $current }}"
        min="{{ $min }}"
        max="{{ $max }}"
        step="{{ $step }}"
        unit="{{ $unit }}"
        {{ $attributes->except('class') }}
    ></sakuga-slider>
    @if ($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif
    <p class="field-error" data-error-for="{{ $name }}" role="alert">{{ $error }}</p>
</div>
