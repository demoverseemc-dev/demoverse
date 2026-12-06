@props(['name', 'label' => 'Rate your experience', 'value' => 0])

{{-- Original <sakuga-rating>. Form-associated (0–5). Read el.value / listen for change. --}}
@php
    app(\App\Support\Sakuga::class)->use('rating');
    $error = $errors->first($name);
@endphp

<div {{ $attributes->only('class') }}>
    <p class="field-label">{{ $label }}</p>
    <sakuga-rating name="{{ $name }}" label="{{ $label }}" value="{{ old($name, $value) }}" {{ $attributes->except('class') }}></sakuga-rating>
    <p class="field-error" data-error-for="{{ $name }}" role="alert">{{ $error }}</p>
</div>
