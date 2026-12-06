@props(['name', 'value' => '1', 'checked' => false, 'disabled' => false])

{{-- Original <sakuga-checkbox>. Form-associated: sends name=value only when checked. Read el.checked / listen for change. --}}
@php
    app(\App\Support\Sakuga::class)->use('checkbox');
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    if (session()->hasOldInput() && ! str_ends_with($name, '[]')) {
        $checked = (bool) old($dotName);
    }
@endphp

<sakuga-checkbox name="{{ $name }}" value="{{ $value }}" @if ($checked) checked @endif @if ($disabled) disabled @endif {{ $attributes }}>{{ $slot }}</sakuga-checkbox>
