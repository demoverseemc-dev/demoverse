@props([
    'name',
    'label',                 // accessible group label
    'options' => [],         // value => label
    'value' => null,         // selected value
    'inline' => false,
    'showLabel' => true,
    'tooltip' => null,
])

{{-- Original <sakuga-radio>. Form-associated: sends the selected value. Read el.value / listen for change. --}}
@php
    app(\App\Support\Sakuga::class)->use('radio');
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $selected = (string) old($dotName, $value instanceof \BackedEnum ? $value->value : $value);
    $error = $errors->first($dotName);
@endphp

<div {{ $attributes->only('class') }}>
    @if ($showLabel)
        <p class="field-label">
            {{ $label }}
            @if ($tooltip)
                <x-sk.tooltip :text="$tooltip" :label="'About '.$label" />
            @endif
        </p>
    @endif
    <sakuga-radio name="{{ $name }}" label="{{ $label }}" @class(['sk-inline' => $inline]) style="--dv-sk-rows: {{ max(1, count($options)) }}" {{ $attributes->except('class') }}>
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </sakuga-radio>
    <p class="field-error" data-error-for="{{ $dotName }}" role="alert">{{ $error }}</p>
</div>
