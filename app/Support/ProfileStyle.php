<?php

namespace App\Support;

use App\Models\Profile;
use App\Models\User;

/**
 * The profile look a visitor actually sees: the owner's saved Premium customization while their Premium is
 * active, otherwise the standard look. Saved choices are never deleted when Premium ends, so they come back
 * as soon as the member renews.
 */
final class ProfileStyle
{
    public const DEFAULT_THEME = 'studio';

    public const DEFAULT_LAYOUT = 'grid';

    public const DEFAULT_BANNER_FOCUS = 50;

    private function __construct(
        public readonly bool $customized,
        public readonly ?string $accent,
        public readonly string $theme,
        public readonly string $layout,
        public readonly ?string $bannerPreset,
        public readonly int $bannerFocus,
        public readonly ?string $animatedBannerUrl,
        public readonly ?string $animatedAvatarUrl,
    ) {}

    public static function for(User $user): self
    {
        $profile = $user->profile;
        $entitlements = Entitlements::for($user);

        if ($profile === null || ! $entitlements->allows('profile_customization')) {
            return new self(false, null, self::DEFAULT_THEME, self::DEFAULT_LAYOUT, null, self::DEFAULT_BANNER_FOCUS, null,
                $profile !== null && $entitlements->allows('animated_avatar') ? $profile->animatedAvatarUrl() : null);
        }

        $saved = self::saved($profile);

        return new self(
            true,
            $saved['accent_color'],
            $saved['profile_theme'],
            $saved['portfolio_layout'],
            $saved['banner_preset'],
            $saved['banner_focus'],
            $profile->animatedBannerUrl(),
            $entitlements->allows('animated_avatar') ? $profile->animatedAvatarUrl() : null,
        );
    }

    /**
     * The member's saved choices (valid keys only), whether or not they currently apply.
     *
     * @return array{accent_color: string|null, profile_theme: string, portfolio_layout: string, banner_preset: string|null, banner_focus: int}
     */
    public static function saved(Profile $profile): array
    {
        return [
            'accent_color' => array_key_exists((string) $profile->accent_color, self::accents()) ? $profile->accent_color : null,
            'profile_theme' => array_key_exists((string) $profile->profile_theme, self::themes()) ? $profile->profile_theme : self::DEFAULT_THEME,
            'portfolio_layout' => array_key_exists((string) $profile->portfolio_layout, self::layouts()) ? $profile->portfolio_layout : self::DEFAULT_LAYOUT,
            'banner_preset' => array_key_exists((string) $profile->banner_preset, self::bannerPresets()) ? $profile->banner_preset : null,
            'banner_focus' => max(0, min(100, $profile->banner_focus ?? self::DEFAULT_BANNER_FOCUS)),
        ];
    }

    /** @return array<string, array{label: string, hex: string, on_dark: string}> */
    public static function accents(): array
    {
        return (array) config('premium.customization.accents');
    }

    /** @return array<string, array{label: string, description: string, dark: bool}> */
    public static function themes(): array
    {
        return (array) config('premium.customization.themes');
    }

    /** @return array<string, array{label: string, description: string}> */
    public static function layouts(): array
    {
        return (array) config('premium.customization.layouts');
    }

    /** @return array<string, array{label: string, css: string}> */
    public static function bannerPresets(): array
    {
        return (array) config('premium.customization.banner_presets');
    }

    /**
     * Classes for the profile page wrapper.
     */
    public function wrapperClasses(): string
    {
        return trim(implode(' ', array_filter([
            $this->theme !== self::DEFAULT_THEME ? 'dv-profile-theme dv-profile-theme-'.$this->theme : null,
            $this->isDarkTheme() ? 'dv-dark-scope' : null,
            $this->accent !== null ? 'dv-accent' : null,
        ])));
    }

    /**
     * Inline custom properties for the wrapper (accent colors are fixed config values, never user text).
     */
    public function wrapperStyle(): string
    {
        if ($this->accent === null) {
            return '';
        }

        $accent = self::accents()[$this->accent];

        return "--dv-accent: {$accent['hex']}; --dv-accent-on-dark: {$accent['on_dark']};";
    }

    public function isDarkTheme(): bool
    {
        return (bool) (self::themes()[$this->theme]['dark'] ?? false);
    }

    /**
     * CSS background for a preset banner, or null to use the cover image / default artwork.
     */
    public function bannerBackground(): ?string
    {
        return $this->bannerPreset !== null ? self::bannerPresets()[$this->bannerPreset]['css'] : null;
    }
}
