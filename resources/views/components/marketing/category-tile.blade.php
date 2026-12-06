@props(['href', 'name', 'icon', 'meta' => null])

{{-- Landing "Browse by Category" tile. --}}
<a href="{{ $href }}" {{ $attributes->class('group card card-hover flex h-full flex-col items-center justify-center gap-3 px-4 py-6 text-center focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500') }}>
    <span class="grid size-14 place-items-center rounded-2xl bg-lavender text-brand-600 ring-1 ring-brand-100 transition duration-300 group-hover:-translate-y-0.5 group-hover:bg-brand-600 group-hover:text-white group-hover:ring-brand-600">
        <x-dynamic-component :component="'lucide-'.$icon" class="size-7" aria-hidden="true" />
    </span>
    <span class="font-display text-[15px] font-bold leading-tight text-ink">{{ $name }}</span>
    @if ($meta)
        <span class="-mt-1.5 text-[13px] font-medium text-ink-2">{{ $meta }}</span>
    @endif
</a>
