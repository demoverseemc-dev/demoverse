@props(['project', 'aspect' => 'aspect-[16/9]', 'alt' => null])

{{-- Project cover image, or a soft branded gradient placeholder when none was uploaded. --}}
@php($cover = $project->coverUrl())

<div {{ $attributes->class(['relative overflow-hidden bg-gradient-to-br from-brand-100 via-brand-50 to-white', $aspect]) }}>
    @if ($cover)
        <img src="{{ $cover }}" alt="{{ $alt ?? 'Cover image for '.$project->title }}" class="absolute inset-0 size-full object-cover" decoding="async">
    @else
        <x-ui.decor-mark />
        <div class="absolute inset-0 grid place-items-center">
            <span class="grid size-16 place-items-center rounded-2xl bg-white/80 text-brand-500 shadow-soft ring-1 ring-brand-100 backdrop-blur">
                <x-lucide-box class="size-7" aria-hidden="true" />
            </span>
        </div>
    @endif
    {{ $slot }}
</div>
