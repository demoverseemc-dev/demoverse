@props(['icon' => 'sparkles', 'title', 'description' => null, 'compact' => false])

<div {{ $attributes->class([
    'relative flex flex-col items-center justify-center rounded-[var(--radius-card)] border border-dashed border-brand-200 bg-gradient-to-b from-white to-brand-50/60 text-center',
    'px-6 py-14' => ! $compact,
    'px-5 py-8' => $compact,
]) }}>
    <x-ui.decor-mark position="right-4 top-4" class="!size-16 !text-brand-100 lg:!size-20" />
    <span class="relative mb-4 grid size-14 place-items-center rounded-2xl bg-white text-brand-600 shadow-soft ring-1 ring-brand-100">
        <x-dynamic-component :component="'lucide-'.$icon" class="size-6" aria-hidden="true" />
    </span>
    <h3 class="relative font-display text-lg font-bold text-ink">{{ $title }}</h3>
    @if ($description)
        <p class="relative mt-1.5 max-w-md text-[15px] leading-relaxed text-ink-2">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="relative mt-6 flex flex-wrap items-center justify-center gap-3">
            {{ $slot }}
        </div>
    @endif
</div>
