@props(['current'])

{{-- Switches between the admin areas. Every area is behind the access-admin gate. --}}
@php
    $sections = [
        'premium' => ['route' => 'admin.premium.index', 'label' => 'Premium', 'icon' => 'gem'],
        'verification' => ['route' => 'admin.verification.index', 'label' => 'Verification', 'icon' => 'badge-check'],
    ];
    $pendingVerifications = \App\Models\VerificationRequest::query()->where('status', \App\Enums\VerificationStatus::Pending)->count();
@endphp

<nav aria-label="Admin areas" {{ $attributes->class('flex flex-wrap gap-2') }}>
    @foreach ($sections as $key => $section)
        <a href="{{ route($section['route']) }}" @if ($current === $key) aria-current="page" @endif
            @class(['inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-sm font-semibold', 'border-brand-300 bg-brand-50 text-brand-700' => $current === $key, 'border-line text-ink-2 hover:border-brand-300 hover:text-ink' => $current !== $key])>
            <x-dynamic-component :component="'lucide-'.$section['icon']" class="size-4" aria-hidden="true" />
            {{ $section['label'] }}
            @if ($key === 'verification' && $pendingVerifications > 0)
                <span class="rounded-full bg-brand-600 px-1.5 text-[11px] font-bold leading-5 text-white">{{ $pendingVerifications }}<span class="sr-only"> pending</span></span>
            @endif
        </a>
    @endforeach
</nav>
