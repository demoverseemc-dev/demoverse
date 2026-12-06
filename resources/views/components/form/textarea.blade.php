@props(['name', 'label', 'value' => null, 'rows' => 6, 'placeholder' => null, 'hint' => null, 'required' => false, 'maxlength' => null, 'tooltip' => null])

{{-- Multi-line text uses a native, fully accessible <textarea> (sakuga-input is single-line by design). --}}
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $error = $errors->first($name);
@endphp

<div {{ $attributes->only('class') }} @if ($maxlength) x-data="{ count: {{ mb_strlen((string) old($name, $value)) }} }" @endif>
    <label for="{{ $id }}" class="field-label">
        {{ $label }}
        @if ($required)
            <span class="text-brand-600" aria-hidden="true">*</span>
        @endif
        @if ($tooltip)
            <x-sk.tooltip :text="$tooltip" :label="'About '.$label" />
        @endif
    </label>
    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($required) required @endif
        @if ($maxlength) maxlength="{{ $maxlength }}" x-on:input="count = $el.value.length" @endif
        @if ($hint) aria-describedby="{{ $id }}-hint" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->except('class')->class('control resize-y') }}
    >{{ old($name, $value) }}</textarea>
    <div class="flex items-start justify-between gap-4">
        @if ($hint)
            <p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>
        @else
            <span></span>
        @endif
        @if ($maxlength)
            <p class="field-hint tabular-nums" aria-live="polite"><span x-text="count"></span>/{{ $maxlength }}</p>
        @endif
    </div>
    <p class="field-error" data-error-for="{{ $name }}" role="alert">{{ $error }}</p>
</div>
