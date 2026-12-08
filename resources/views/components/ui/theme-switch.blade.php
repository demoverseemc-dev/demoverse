{{--
    Light / dark / system theme switch (top bar). Available to everyone: members' choice is saved to their
    account, guests' choice stays in this browser. Behaviour lives in resources/js/theme.js ("dvTheme").
--}}
@php
    $user = auth()->user();
    $endpoint = $user?->hasVerifiedEmail() ? route('settings.theme') : null;
@endphp

<div {{ $attributes->class('relative') }} x-data="dvTheme({ endpoint: @js($endpoint) })"
    x-on:click.outside="menu = false" x-on:keydown.escape="menu = false">
    <button type="button" class="icon-btn" x-on:click="menu = !menu" :aria-expanded="menu" aria-haspopup="menu" aria-label="Theme">
        <x-lucide-sun class="size-5 dark:hidden" aria-hidden="true" />
        <x-lucide-moon class="hidden size-5 dark:block" aria-hidden="true" />
    </button>
    <div x-show="menu" x-cloak x-transition.origin.top.right role="menu" aria-label="Theme"
        class="absolute right-0 top-full z-50 mt-2 w-44 rounded-2xl border border-line bg-white p-1.5 shadow-lift">
        @foreach (\App\Enums\ThemePreference::cases() as $option)
            <button type="button" role="menuitemradio" :aria-checked="preference === @js($option->value)"
                x-on:click="choose(@js($option->value)); menu = false"
                class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-medium hover:bg-brand-50"
                :class="preference === @js($option->value) && 'text-brand-700'">
                <x-dynamic-component :component="'lucide-'.$option->icon()" class="size-4 text-ink-2" aria-hidden="true" />
                <span class="flex-1">{{ $option->label() }}</span>
                <x-lucide-check class="size-4" x-show="preference === '{{ $option->value }}'" aria-hidden="true" />
            </button>
        @endforeach
    </div>
</div>
