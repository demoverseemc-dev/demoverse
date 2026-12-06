@props([
    'name',
    'label',
    'type' => 'text',          // text | email | search | url | tel | password (the types sakuga-input supports)
    'value' => null,
    'placeholder' => null,
    'autocomplete' => 'off',
    'hint' => null,
    'tooltip' => null,
    'required' => false,
    'hideLabel' => false,
    'inputClass' => null,      // classes for the <sakuga-input> element itself (e.g. "sk-search")
])

{{--
    Original <sakuga-input> (public/sakuga/input.js). It is form-associated, so `name` submits with the form.
    Its <input> lives in a shadow root: the visible label below is mirrored into the inner aria-label,
    and errors are rendered in [data-error-for] (filled by the server or by the AJAX bridge).
--}}
@php
    app(\App\Support\Sakuga::class)->use('input');
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $current = $type === 'password' ? '' : old($dotName, $value);
    $error = $errors->first($dotName);
@endphp

<div {{ $attributes->only('class')->class('min-w-0') }}>
    <div class="field-label {{ $hideLabel ? 'sr-only' : '' }}">
        <span class="cursor-default" onclick="this.closest('div').parentElement.querySelector('sakuga-input')?.focus()">{{ $label }}</span>
        @if ($required)
            <span class="text-brand-600" aria-hidden="true">*</span>
        @endif
        @if ($tooltip)
            <x-sk.tooltip :text="$tooltip" :label="'About '.$label" />
        @endif
    </div>
    <sakuga-input
        name="{{ $name }}"
        label="{{ $label }}{{ $required ? ' (required)' : '' }}"
        type="{{ $type }}"
        value="{{ $current }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        autocomplete="{{ $autocomplete }}"
        @class([$inputClass, 'is-invalid' => $error])
        {{ $attributes->except('class') }}
    ></sakuga-input>
    @if ($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif
    <p class="field-error" data-error-for="{{ $dotName }}" role="alert">{{ $error }}</p>
</div>
