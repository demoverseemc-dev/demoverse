@props([
    'variant' => 'primary',   // primary | secondary
    'type' => 'button',       // button | submit
    'href' => null,           // navigate after the impact frame
    'action' => null,         // URL for a data-dv-action fetch (see resources/js/sakuga-bridge.js)
    'method' => 'POST',
    'size' => null,           // sm | lg
    'block' => false,
    'confirm' => null,        // confirmation dialog title for actions
    'disabled' => false,
])

{{-- Original <sakuga-button> (public/sakuga/button.js). done() is called by the bridge only after a confirmed success. --}}
@php(app(\App\Support\Sakuga::class)->use('button'))

<sakuga-button
    @if ($variant === 'secondary') variant="secondary" @endif
    @if ($type === 'submit') type="submit" @endif
    @if ($href) data-href="{{ $href }}" @endif
    @if ($action) data-dv-action="{{ $action }}" data-method="{{ strtoupper($method) }}" @endif
    @if ($confirm) data-confirm="{{ $confirm }}" @endif
    @if ($disabled) disabled @endif
    {{ $attributes->class([
        'sk-sm' => $size === 'sm',
        'sk-lg' => $size === 'lg',
        'sk-block' => $block,
    ]) }}
>{{ $slot }}</sakuga-button>
