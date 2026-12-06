@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'hint' => null, 'required' => false])

@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $selected = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $error = $errors->first($name);
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="field-label">
        {{ $label }}
        @if ($required)
            <span class="text-brand-600" aria-hidden="true">*</span>
        @endif
    </label>
    <select id="{{ $id }}" name="{{ $name }}" @if ($required) required @endif @if ($error) aria-invalid="true" @endif {{ $attributes->except('class')->class('control') }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif
    <p class="field-error" data-error-for="{{ $name }}" role="alert">{{ $error }}</p>
</div>
