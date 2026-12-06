<?php

namespace App\Support;

/**
 * Tracks which Sakuga VFX components the current page uses so the layout only
 * loads those original scripts (public/sakuga/{name}.js) with plain <script> tags.
 *
 * Components are registered automatically by the <x-sk.*> Blade components, or
 * manually with the @sakuga('tabs', 'rating') directive when using raw tags.
 * "button" and "toast" are always loaded (navigation + global feedback).
 */
class Sakuga
{
    /**
     * Every original component file shipped in public/sakuga.
     *
     * @var array<int, string>
     */
    public const COMPONENTS = [
        'button', 'toggle', 'slider', 'checkbox', 'radio', 'input',
        'tabs', 'rating', 'progress', 'toast', 'tooltip',
    ];

    /** @var array<string, true> */
    protected array $used = ['button' => true, 'toast' => true];

    public function use(string ...$names): string
    {
        foreach ($names as $name) {
            if (in_array($name, self::COMPONENTS, true)) {
                $this->used[$name] = true;
            }
        }

        return '';
    }

    /**
     * Script URLs for the components used on this page, cache-busted by file time.
     *
     * @return array<int, string>
     */
    public function scripts(): array
    {
        return collect(self::COMPONENTS)
            ->filter(fn (string $name) => isset($this->used[$name]))
            ->map(function (string $name) {
                $path = public_path("sakuga/{$name}.js");
                $version = is_file($path) ? filemtime($path) : 0;

                return asset("sakuga/{$name}.js").'?v='.$version;
            })
            ->values()
            ->all();
    }
}
