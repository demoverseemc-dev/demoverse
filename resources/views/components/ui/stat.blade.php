@props(['value', 'label', 'icon' => null, 'href' => null])

@php($tag = $href ? 'a' : 'div')

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class([
    'card flex items-center gap-4 p-5',
    'card-hover' => $href,
]) }}>
    @if ($icon)
        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
            <x-dynamic-component :component="'lucide-'.$icon" class="size-5" aria-hidden="true" />
        </span>
    @endif
    <div class="min-w-0">
        <p class="font-display text-2xl font-extrabold leading-none tracking-tight text-ink">{{ is_numeric($value) ? number_format($value) : $value }}</p>
        <p class="mt-1.5 text-sm font-medium text-ink-2">{{ $label }}</p>
    </div>
</{{ $tag }}>
