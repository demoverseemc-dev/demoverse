@props(['number', 'eyebrow', 'title', 'id', 'cta' => null, 'ctaHref' => null])

{{-- ZZZ-inspired section header for the landing stage. [data-anim] children are staggered in by landing.css. --}}
<header {{ $attributes->class('dv-section-head') }}>
    <div class="min-w-0">
        <p class="dv-section-head__meta" data-anim="1">
            <span class="dv-section-head__num" aria-hidden="true">{{ $number }}</span>
            <span class="eyebrow !text-brand-700">{{ $eyebrow }}</span>
            <span class="dv-section-head__rule" aria-hidden="true"></span>
        </p>
        <h2 id="{{ $id }}" tabindex="-1" class="mt-3 font-display text-[clamp(1.9rem,1.3rem+2.2vw,3rem)] font-extrabold leading-[1.05] tracking-[-0.035em] text-ink focus:outline-none" data-anim="2">
            {{ $title }}
        </h2>
        @if (trim($slot) !== '')
            <p class="mt-3 max-w-2xl text-[16px] leading-relaxed text-ink-2 sm:text-[17px]" data-anim="3">{{ $slot }}</p>
        @endif
    </div>
    @if ($cta && $ctaHref)
        <div class="shrink-0" data-anim="3">
            <x-sk.button data-landing-href="{{ $ctaHref }}">{{ $cta }} →</x-sk.button>
        </div>
    @endif
</header>
