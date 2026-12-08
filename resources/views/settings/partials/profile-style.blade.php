@php
    /**
     * Premium profile customization. $profileStyle = the member's saved choices (App\Support\ProfileStyle::saved),
     * kept when Premium ends and applied again on renewal.
     *
     * @var \App\Support\Entitlements $entitlements
     */
    $canCustomize = $entitlements->allows('profile_customization');
    $accents = \App\Support\ProfileStyle::accents();
    $themes = \App\Support\ProfileStyle::themes();
    $layouts = \App\Support\ProfileStyle::layouts();
    $presets = \App\Support\ProfileStyle::bannerPresets();
    $hasSavedStyle = $profile->profile_theme || $profile->accent_color || $profile->portfolio_layout || $profile->banner_preset
        || $profile->avatar_animated_path || $profile->banner_animated_path;
    $layoutIcons = ['grid' => 'layout-grid', 'showcase' => 'gallery-horizontal-end', 'masonry' => 'layout-dashboard', 'compact' => 'grid-3x3'];
@endphp

<x-dashboard.settings-section anchor="profile-style" icon="palette" title="Profile style"
    description="Make your public profile your own: accent color, theme, banner and portfolio layout.">
    @unless ($canCustomize)
        <div class="rounded-2xl border border-brand-200 bg-brand-50 p-5">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="flex items-center gap-2 font-display text-[17px] font-bold text-ink">
                        <x-lucide-gem class="size-4 text-brand-600" aria-hidden="true" /> A Premium feature
                    </p>
                    <p class="mt-1 text-sm leading-relaxed text-ink-2">
                        Premium members can pick an accent color, an exclusive theme, a custom or animated banner, an
                        animated profile picture and a portfolio layout.
                        @if ($hasSavedStyle)
                            Your saved style is kept and comes back as soon as you renew.
                        @endif
                    </p>
                </div>
                <x-sk.button :href="route('premium.show')" size="sm" class="shrink-0">See Premium</x-sk.button>
            </div>
        </div>

        @if ($hasSavedStyle)
            <form method="POST" action="{{ route('settings.profile-style.reset') }}" data-dv-ajax class="mt-4 flex justify-end"
                data-dv-confirm="Remove your saved profile style and animated images?" data-dv-confirm-label="Remove">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger-ghost btn-sm"><x-lucide-rotate-ccw class="size-4" aria-hidden="true" /> Remove saved style</button>
            </form>
        @endif
    @else
        <div x-data="{
                accent: @js($profileStyle['accent_color'] ?? ''),
                theme: @js($profileStyle['profile_theme']),
                layout: @js($profileStyle['portfolio_layout']),
                preset: @js($profileStyle['banner_preset'] ?? ''),
                focus: {{ (int) $profileStyle['banner_focus'] }},
                accents: @js(collect($accents)->map(fn ($accent) => ['hex' => $accent['hex'], 'on_dark' => $accent['on_dark']])),
                darkThemes: @js(collect($themes)->filter(fn ($theme) => $theme['dark'])->keys()),
                presets: @js(collect($presets)->map(fn ($preset) => $preset['css'])),
                get previewClasses() {
                    return [
                        this.theme !== 'studio' ? 'dv-profile-theme dv-profile-theme-' + this.theme : '',
                        this.darkThemes.includes(this.theme) ? 'dv-dark-scope' : '',
                        this.accent ? 'dv-accent' : '',
                    ].join(' ');
                },
                get previewStyle() {
                    const accent = this.accents[this.accent];
                    return accent ? `--dv-accent: ${accent.hex}; --dv-accent-on-dark: ${accent.on_dark};` : '';
                },
                get bannerStyle() {
                    return this.preset ? `background-image: ${this.presets[this.preset]}` : '';
                },
            }">
            {{-- Live preview: uses the same classes as the public profile page, so it is exactly what visitors see. --}}
            <div class="rounded-2xl border border-line bg-canvas p-3 sm:p-4" aria-label="Live preview of your profile" role="img">
                <p class="eyebrow mb-3 !text-brand-700" aria-hidden="true">Live preview</p>
                <div :class="previewClasses" :style="previewStyle" class="!mx-0 rounded-[22px]" data-profile-style-preview>
                    <div class="card overflow-hidden">
                        <div class="relative h-24 overflow-hidden bg-gradient-to-br from-brand-800 via-brand-600 to-brand-400 sm:h-28" :style="bannerStyle">
                            @if ($profile->coverUrl())
                                <img src="{{ $profile->coverUrl() }}" alt="" class="absolute inset-0 size-full object-cover" x-show="!preset" :style="`object-position: 50% ${focus}%`">
                            @endif
                        </div>
                        <div class="flex items-end gap-3 px-4 pb-4">
                            <x-ui.avatar :user="$user" size="lg" ring class="-mt-8" />
                            <div class="min-w-0 flex-1 pt-2">
                                <p class="flex items-center gap-1.5 truncate font-display text-base font-bold text-ink">
                                    {{ $user->name }} <x-ui.verified-badge :user="$user" />
                                </p>
                                <p class="truncate text-xs text-ink-2">{{ '@'.$user->username }}</p>
                            </div>
                            <span class="rounded-full bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white">Follow</span>
                        </div>
                        <div class="border-t border-line px-4 py-3">
                            <p class="text-xs font-semibold text-brand-700">Portfolio</p>
                            <div class="mt-2 grid gap-1.5"
                                :class="{ 'grid-cols-3': layout === 'grid' || layout === 'showcase', 'grid-cols-4': layout === 'compact', 'grid-cols-3 items-start': layout === 'masonry' }">
                                <template x-for="tile in (layout === 'compact' ? 8 : 6)" :key="tile">
                                    <div class="rounded-md bg-brand-100 ring-1 ring-line"
                                        :class="{
                                            'col-span-3': layout === 'showcase' && tile === 1,
                                            'h-8': layout === 'compact' || (layout === 'masonry' && tile % 2 === 0),
                                            'h-10': layout === 'grid' || (layout === 'showcase' && tile > 1),
                                            'h-14': (layout === 'showcase' && tile === 1) || (layout === 'masonry' && tile % 2 === 1),
                                        }"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.profile-style.update') }}" data-dv-ajax class="mt-6 space-y-8">
                @csrf
                @method('PUT')

                {{-- Accent color --}}
                <fieldset>
                    <legend class="eyebrow !text-brand-700">Accent color</legend>
                    <p class="mt-1 text-sm text-ink-2">Used for buttons, links and highlights on your profile. Every option stays readable in light and dark.</p>
                    <div class="mt-3 flex flex-wrap gap-2.5">
                        <label class="relative cursor-pointer" title="Default">
                            <input type="radio" name="accent_color" value="" class="peer sr-only" x-model="accent">
                            <span class="grid size-10 place-items-center rounded-full border-2 border-line-strong bg-gradient-to-br from-brand-400 to-brand-700 ring-offset-2 ring-offset-surface peer-checked:ring-4 peer-checked:ring-brand-300 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-200">
                                <x-lucide-check class="size-4 text-white" x-show="accent === ''" aria-hidden="true" />
                            </span>
                            <span class="sr-only">Default ({{ config('demoverse.brand') }} purple)</span>
                        </label>
                        @foreach ($accents as $key => $accent)
                            <label class="relative cursor-pointer" title="{{ $accent['label'] }}">
                                <input type="radio" name="accent_color" value="{{ $key }}" class="peer sr-only" x-model="accent">
                                <span class="grid size-10 place-items-center rounded-full ring-offset-2 ring-offset-surface peer-checked:ring-4 peer-checked:ring-brand-300 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-200"
                                    style="background-color: {{ $accent['hex'] }}">
                                    <x-lucide-check class="size-4 text-white" x-show="accent === '{{ $key }}'" x-cloak aria-hidden="true" />
                                </span>
                                <span class="sr-only">{{ $accent['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="field-error" data-error-for="accent_color"></p>
                </fieldset>

                {{-- Theme --}}
                <fieldset>
                    <legend class="eyebrow !text-brand-700">Profile theme</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($themes as $key => $theme)
                            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border-2 border-line bg-white p-3.5 transition hover:border-brand-300 has-[:checked]:border-brand-500 has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand-200">
                                <input type="radio" name="profile_theme" value="{{ $key }}" class="sr-only" x-model="theme">
                                <span @class([
                                    'mt-0.5 size-9 shrink-0 rounded-xl ring-1 ring-line',
                                    'bg-gradient-to-br from-[#f7f5fb] to-white' => $key === 'studio',
                                    'bg-[radial-gradient(circle_at_20%_10%,#c4b5fd,transparent_60%),radial-gradient(circle_at_90%_20%,#99f6e4,transparent_55%)] bg-white' => $key === 'aurora',
                                    'bg-[#f1e9d4]' => $key === 'paper',
                                    'bg-gradient-to-b from-[#0a1024] to-[#172242]' => $key === 'midnight',
                                    'bg-[#07060d] shadow-[0_0_12px_-2px_#8b5cf6]' => $key === 'neon',
                                ]) aria-hidden="true"></span>
                                <span class="min-w-0">
                                    <span class="flex items-center gap-1.5 text-[15px] font-semibold text-ink">
                                        {{ $theme['label'] }}
                                        @if ($theme['dark'])
                                            <span class="badge badge-neutral !py-0 text-[11px]">Dark</span>
                                        @endif
                                    </span>
                                    <span class="mt-0.5 block text-xs leading-snug text-ink-2">{{ $theme['description'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <p class="field-error" data-error-for="profile_theme"></p>
                </fieldset>

                {{-- Portfolio layout --}}
                <fieldset>
                    <legend class="eyebrow !text-brand-700">Portfolio layout</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($layouts as $key => $layout)
                            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border-2 border-line bg-white p-3.5 transition hover:border-brand-300 has-[:checked]:border-brand-500 has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand-200">
                                <input type="radio" name="portfolio_layout" value="{{ $key }}" class="sr-only" x-model="layout">
                                <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600" aria-hidden="true">
                                    <x-dynamic-component :component="'lucide-'.($layoutIcons[$key] ?? 'layout-grid')" class="size-[18px]" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-[15px] font-semibold text-ink">{{ $layout['label'] }}</span>
                                    <span class="mt-0.5 block text-xs leading-snug text-ink-2">{{ $layout['description'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <p class="field-error" data-error-for="portfolio_layout"></p>
                </fieldset>

                {{-- Banner --}}
                <fieldset>
                    <legend class="eyebrow !text-brand-700">Banner</legend>
                    <p class="mt-1 text-sm text-ink-2">Use your cover image (set in Edit Profile) or one of these backgrounds. An animated banner, if you add one, shows first.</p>
                    <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        <label class="cursor-pointer">
                            <input type="radio" name="banner_preset" value="" class="peer sr-only" x-model="preset">
                            <span class="grid h-14 place-items-center rounded-xl border-2 border-dashed border-line-strong bg-surface-2 text-xs font-semibold text-ink-2 peer-checked:border-solid peer-checked:border-brand-500 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-200">Cover image</span>
                        </label>
                        @foreach ($presets as $key => $preset)
                            <label class="cursor-pointer">
                                <input type="radio" name="banner_preset" value="{{ $key }}" class="peer sr-only" x-model="preset">
                                <span class="flex h-14 items-end rounded-xl border-2 border-transparent p-2 text-xs font-semibold text-white shadow-soft peer-checked:border-brand-500 peer-checked:ring-2 peer-checked:ring-brand-300 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-200"
                                    style="background-image: {{ $preset['css'] }}">{{ $preset['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="field-error" data-error-for="banner_preset"></p>

                    <div class="mt-5 max-w-md">
                        <label for="banner_focus" class="field-label">Image focus <span class="font-normal text-ink-2">(which part of your cover stays visible)</span></label>
                        <div class="mt-2 flex items-center gap-3">
                            <span class="text-xs text-ink-2">Top</span>
                            <input type="range" id="banner_focus" name="banner_focus" min="0" max="100" step="5" x-model.number="focus"
                                class="h-2 flex-1 cursor-pointer accent-brand-600" aria-valuetext="{{ $profileStyle['banner_focus'] }}%" :aria-valuetext="focus + '%'">
                            <span class="text-xs text-ink-2">Bottom</span>
                        </div>
                        <p class="field-error" data-error-for="banner_focus"></p>
                    </div>
                </fieldset>

                {{-- Animated images --}}
                <fieldset>
                    <legend class="eyebrow !text-brand-700">Animated images</legend>
                    <p class="mt-1 text-sm text-ink-2">GIF or animated WebP. People who prefer reduced motion see your regular picture and cover instead.</p>
                    <div class="mt-3 grid gap-5 sm:grid-cols-[180px_1fr]">
                        <x-form.upload name="avatar_animated_upload_id" kind="avatar_animated" label="Animated profile picture" animated round aspect="aspect-square"
                            :current="$profile->animatedAvatarUrl()" hint="GIF or WebP, square works best." />
                        <x-form.upload name="banner_animated_upload_id" kind="banner_animated" label="Animated banner" animated aspect="aspect-[4/1]"
                            :current="$profile->animatedBannerUrl()" hint="GIF or WebP, about 1500 × 375." />
                    </div>
                </fieldset>

                <div class="flex flex-col-reverse gap-3 border-t border-line pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <button type="submit" form="profile-style-reset" class="btn btn-ghost btn-sm self-start text-ink-2">
                        <x-lucide-rotate-ccw class="size-4" aria-hidden="true" /> Reset to standard look
                    </button>
                    <x-sk.button type="submit">Save Profile Style</x-sk.button>
                </div>
            </form>

            {{-- Outside the main form (forms can't nest); its button above submits it via form="…". --}}
            <form id="profile-style-reset" method="POST" action="{{ route('settings.profile-style.reset') }}" data-dv-ajax
                data-dv-confirm="Reset your profile to the standard look?" data-dv-confirm-body="Your saved accent, theme, banner and layout are cleared and animated images are deleted." data-dv-confirm-label="Reset">
                @csrf
                @method('DELETE')
            </form>
        </div>
    @endunless
</x-dashboard.settings-section>
