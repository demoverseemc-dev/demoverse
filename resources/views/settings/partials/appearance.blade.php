<x-dashboard.settings-section anchor="appearance" icon="sun-medium" title="Appearance"
    description="Tune the interface to the way you like to work.">
    {{-- After saving, the per-browser sidebar memory is cleared so the saved default applies, then the page reloads. --}}
    <form method="POST" action="{{ route('settings.appearance') }}" data-dv-ajax
        x-on:dv:success="(() => { try { localStorage.removeItem('dv.sidebar') } catch (e) {} })()">
        @csrf
        @method('PUT')

        <h3 class="eyebrow !text-brand-700" id="theme-heading">Theme</h3>
        {{-- Applied and saved to your account as soon as you pick one (same as the top-bar switch). Light is the default. --}}
        <div class="mt-3 grid gap-3 sm:grid-cols-3" role="radiogroup" aria-labelledby="theme-heading"
            x-data="dvTheme({ endpoint: @js(route('settings.theme')) })">
            @foreach (\App\Enums\ThemePreference::cases() as $option)
                @php
                    $isDarkPreview = $option === \App\Enums\ThemePreference::Dark;
                    $isSystem = $option === \App\Enums\ThemePreference::System;
                @endphp
                <label class="relative block cursor-pointer rounded-2xl border-2 border-line bg-white p-2.5 transition hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:shadow-[0_10px_24px_-16px_rgb(109_40_217/0.7)] has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand-200">
                    <input type="radio" value="{{ $option->value }}" class="sr-only" data-theme-option
                        :checked="preference === @js($option->value)" x-on:change="choose(@js($option->value))"
                        @checked(($settings->theme?->value ?? 'light') === $option->value)>
                    <div @class(['flex h-20 overflow-hidden rounded-xl border', 'border-[#2c2742] bg-[#0f0d1a]' => $isDarkPreview, 'border-[#e9e5f2] bg-[#f7f5fb]' => ! $isDarkPreview]) aria-hidden="true">
                        <div @class(['w-1/4 border-r p-2', 'border-[#2c2742] bg-[#171427]' => $isDarkPreview, 'border-[#e9e5f2] bg-white' => ! $isDarkPreview])>
                            <div class="h-1.5 w-full rounded-full bg-[#8b5cf6]"></div>
                            <div @class(['mt-2 h-1.5 w-3/4 rounded-full', 'bg-[#3d2f6e]' => $isDarkPreview, 'bg-[#ede9fe]' => ! $isDarkPreview])></div>
                            <div @class(['mt-1.5 h-1.5 w-2/3 rounded-full', 'bg-[#2c2742]' => $isDarkPreview, 'bg-[#e9e5f2]' => ! $isDarkPreview])></div>
                        </div>
                        <div class="relative flex-1 p-2">
                            <div @class(['h-5 rounded-md', 'bg-[#2a2050]' => $isDarkPreview, 'bg-[#ede9fe]' => ! $isDarkPreview])></div>
                            <div class="mt-1.5 grid grid-cols-2 gap-1.5">
                                <div @class(['h-7 rounded-md border', 'border-[#2c2742] bg-[#171427]' => $isDarkPreview, 'border-[#e9e5f2] bg-white' => ! $isDarkPreview])></div>
                                <div @class(['h-7 rounded-md border', 'border-[#2c2742] bg-[#171427]' => $isDarkPreview, 'border-[#e9e5f2] bg-white' => ! $isDarkPreview])></div>
                            </div>
                            @if ($isSystem)
                                {{-- Half light, half dark. --}}
                                <div class="absolute inset-y-0 right-0 w-1/2 bg-[#0f0d1a] p-2">
                                    <div class="h-5 rounded-md bg-[#2a2050]"></div>
                                    <div class="mt-1.5 h-7 rounded-md border border-[#2c2742] bg-[#171427]"></div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <span class="flex items-center gap-2 px-1 pb-0.5 pt-2.5 text-[15px] font-semibold text-ink">
                        <x-dynamic-component :component="'lucide-'.$option->icon()" class="size-4 text-brand-600" aria-hidden="true" />
                        {{ $option->label() }}
                        <x-lucide-check class="ml-auto size-4 text-brand-700" x-show="preference === '{{ $option->value }}'" x-cloak aria-hidden="true" />
                    </span>
                </label>
            @endforeach
        </div>
        <p class="mt-3 text-sm leading-relaxed text-ink-2">
            Light is the default. <strong class="font-semibold text-ink">System</strong> follows your device's light or dark setting.
            Your choice is saved to your account, so it follows you to every device.
        </p>

        <h3 class="eyebrow mt-8 !text-brand-700">Layout &amp; motion</h3>

        <div class="mt-2 divide-y divide-line">
            <x-sk.toggle name="sidebar_collapsed" label="Start with a collapsed sidebar" :checked="$settings->sidebar_collapsed"
                description="Show only icons in the desktop sidebar. You can still expand it any time." />
            <x-sk.toggle name="reduce_motion" label="Reduce interface motion" :checked="$settings->reduce_motion"
                description="Turns off interface animations and transitions. Sakuga effects follow your operating system's reduced-motion setting." />
        </div>

        <div class="mt-4 flex justify-end border-t border-line pt-6">
            <x-sk.button type="submit">Save Appearance</x-sk.button>
        </div>
    </form>
</x-dashboard.settings-section>
