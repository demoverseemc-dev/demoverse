@props(['text', 'label' => 'More information'])

{{-- Original <sakuga-tooltip>: shows on hover, focus and tap; Escape closes it. --}}
@php(app(\App\Support\Sakuga::class)->use('tooltip'))

<sakuga-tooltip text="{{ $text }}" label="{{ $label }}" {{ $attributes }}></sakuga-tooltip>
