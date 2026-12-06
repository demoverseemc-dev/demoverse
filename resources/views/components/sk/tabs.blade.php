@props([
    'group',                // panels use data-tab-panel="{group}:{value}"
    'label',                // accessible tablist label
    'tabs' => [],           // value => label
    'selected' => null,     // selected value (defaults to the first)
    'syncUrl' => false,     // keep ?tab= in the URL
])

{{--
    Original <sakuga-tabs>: it only renders the tab UI and fires `change` with event.detail.value.
    resources/js/sakuga-bridge.js (bindTabs) shows the matching [data-tab-panel] and hides the others.
    The server renders the initially selected panel visible, so content works before JS runs.
--}}
@php
    app(\App\Support\Sakuga::class)->use('tabs');
    $values = array_keys($tabs);
    $index = max(0, (int) array_search($selected ?? ($values[0] ?? null), $values, true));
@endphp

<div {{ $attributes->only('class')->class('sk-tabs-scroll') }}>
    <sakuga-tabs data-dv-tabs="{{ $group }}" @if ($syncUrl) data-dv-tabs-url @endif label="{{ $label }}" selected="{{ $index }}" {{ $attributes->except('class') }}>
        @foreach ($tabs as $value => $text)
            <option value="{{ $value }}">{{ $text }}</option>
        @endforeach
    </sakuga-tabs>
</div>
