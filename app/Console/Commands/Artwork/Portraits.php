<?php

namespace App\Console\Commands\Artwork;

/**
 * Abstract avatar portraits and light, geometric profile covers.
 */
final class Portraits
{
    /**
     * Background palettes for avatars: [top, bottom, accent, figure].
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string}>
     */
    private const AVATAR_PALETTES = [
        ['#b8a4f6', '#5b3fc4', '#ffd3e2', '#211a4e'],
        ['#ffd3e2', '#8f6cf0', '#ffffff', '#2a1f66'],
        ['#9fd0ff', '#5b3fc4', '#ffe2b8', '#1d1648'],
        ['#ffe2b8', '#e07fb0', '#ffffff', '#2c1f5e'],
        ['#d8ccff', '#7d5ce8', '#ff9fd0', '#1a1440'],
        ['#7d5ce8', '#1d1648', '#ffcf8a', '#f1ecff'],
        ['#f4a9c8', '#4a2fa8', '#ffe2b8', '#160f38'],
        ['#c9f0e8', '#6a55b8', '#ffffff', '#1d1648'],
        ['#5a3fb0', '#140f30', '#ff8fbf', '#e9e0ff'],
        ['#ffe6f0', '#b8a4f6', '#7d5ce8', '#2a1f66'],
        ['#a8b8ff', '#3a2a8c', '#ffd3e2', '#110c2c'],
        ['#ffcfb8', '#8a4fb8', '#fff3e4', '#241a52'],
    ];

    public function avatar(Painter $p, int $index): void
    {
        [$top, $bottom, $accent, $figure] = self::AVATAR_PALETTES[$index % count(self::AVATAR_PALETTES)];
        $size = $p->c->width;
        $p->rect(0, 0, $size, $size, $p->c->linear([[0, $top], [1, $bottom]], Painter::rand(0, 0.4), 0, Painter::rand(0.6, 1), 1));

        match ($index % 4) {
            0 => $p->circle($size * 0.68, $size * 0.32, $size * 0.24, $accent, 'opacity=".55"'),
            1 => $p->path(Painter::poly([[$size * 0.3, -10], [$size * 0.75, -10], [$size * 0.25, $size + 10], [-10, $size + 10], [-10, $size * 0.9]]), $accent, 'opacity=".28"'),
            2 => $p->c->add('<circle cx="'.($size / 2).'" cy="'.($size * 0.42).'" r="'.($size * 0.34).'" fill="none" stroke="'.$accent.'" stroke-width="'.($size * 0.035).'" opacity=".6"/>'),
            default => $p->c->add('<path d="'.Painter::box(0, $size * 0.62, $size, $size * 0.06).Painter::box(0, $size * 0.74, $size, $size * 0.03).'" fill="'.$accent.'" opacity=".4"/>'),
        };

        for ($i = 0; $i < 3; $i++) {
            $p->sparkle(Painter::rand(40, $size - 40), Painter::rand(40, $size * 0.45), Painter::rand(6, 14), '#ffffff', 0.7);
        }

        $cx = $size / 2 + Painter::rand(-12, 12);
        $headY = $size * 0.44;
        $headR = $size * 0.15;
        $d = 'M'.Painter::n($cx - $size * 0.36).' '.Painter::n($size + 4).'C'.Painter::n($cx - $size * 0.34).' '.Painter::n($size * 0.72).' '.Painter::n($cx - $size * 0.2).' '.Painter::n($size * 0.66).' '.Painter::n($cx - $size * 0.07).' '.Painter::n($size * 0.62)
            .'L'.Painter::n($cx - $size * 0.06).' '.Painter::n($headY + $headR * 0.7).'L'.Painter::n($cx + $size * 0.06).' '.Painter::n($headY + $headR * 0.7).'L'.Painter::n($cx + $size * 0.07).' '.Painter::n($size * 0.62)
            .'C'.Painter::n($cx + $size * 0.2).' '.Painter::n($size * 0.66).' '.Painter::n($cx + $size * 0.34).' '.Painter::n($size * 0.72).' '.Painter::n($cx + $size * 0.36).' '.Painter::n($size + 4).'Z';
        $d .= 'M'.Painter::n($cx - $headR).' '.Painter::n($headY).'a'.Painter::n($headR).' '.Painter::n($headR * 1.12).' 0 1 0 '.Painter::n($headR * 2).' 0a'.Painter::n($headR).' '.Painter::n($headR * 1.12).' 0 1 0 '.Painter::n(-$headR * 2).' 0Z';

        $hairTop = $headY - $headR * 1.15;
        $d .= match (intdiv($index, 2) % 6) {
            0 => Painter::poly([[$cx - $headR * 1.15, $headY + $headR * 0.1], [$cx - $headR * 1.1, $hairTop + $headR * 0.3], [$cx - $headR * 0.5, $hairTop - $headR * 0.2], [$cx - $headR * 0.2, $hairTop + $headR * 0.1], [$cx + $headR * 0.3, $hairTop - $headR * 0.35], [$cx + $headR * 0.6, $hairTop + $headR * 0.05], [$cx + $headR * 1.3, $hairTop + $headR * 0.1], [$cx + $headR * 1.1, $headY], [$cx + $headR * 0.6, $hairTop + $headR * 0.7], [$cx - $headR * 0.6, $hairTop + $headR * 0.8]]),
            1 => Painter::poly([[$cx - $headR * 1.2, $headY + $headR * 2.2], [$cx - $headR * 1.25, $headY - $headR * 0.4], [$cx - $headR * 0.6, $hairTop], [$cx + $headR * 0.6, $hairTop], [$cx + $headR * 1.25, $headY - $headR * 0.4], [$cx + $headR * 1.2, $headY + $headR * 2.2], [$cx + $headR * 0.85, $headY + $headR * 2.2], [$cx + $headR * 0.9, $headY], [$cx - $headR * 0.9, $headY - $headR * 0.1], [$cx - $headR * 0.85, $headY + $headR * 2.2]]),
            2 => 'M'.Painter::n($cx - $headR * 0.55).' '.Painter::n($hairTop - $headR * 0.3).'a'.Painter::n($headR * 0.55).' '.Painter::n($headR * 0.5).' 0 1 0 '.Painter::n($headR * 1.1).' 0a'.Painter::n($headR * 0.55).' '.Painter::n($headR * 0.5).' 0 1 0 '.Painter::n(-$headR * 1.1).' 0Z'
                .Painter::poly([[$cx - $headR * 1.1, $headY], [$cx - $headR, $hairTop + $headR * 0.3], [$cx, $hairTop], [$cx + $headR, $hairTop + $headR * 0.3], [$cx + $headR * 1.1, $headY], [$cx + $headR * 0.7, $hairTop + $headR * 0.6], [$cx - $headR * 0.7, $hairTop + $headR * 0.6]]),
            3 => Painter::poly([[$cx - $headR * 1.6, $size * 0.7], [$cx - $headR * 1.5, $headY - $headR * 0.5], [$cx - $headR * 0.7, $hairTop - $headR * 0.45], [$cx + $headR * 0.7, $hairTop - $headR * 0.45], [$cx + $headR * 1.5, $headY - $headR * 0.5], [$cx + $headR * 1.6, $size * 0.7], [$cx + $headR * 1.1, $size * 0.66], [$cx + $headR * 1.15, $headY], [$cx, $hairTop + $headR * 0.2], [$cx - $headR * 1.15, $headY], [$cx - $headR * 1.1, $size * 0.66]]),
            4 => Painter::poly([[$cx - $headR * 1.15, $headY - $headR * 0.1], [$cx - $headR * 1.1, $hairTop], [$cx, $hairTop - $headR * 0.5], [$cx + $headR * 1.1, $hairTop], [$cx + $headR * 1.15, $headY - $headR * 0.1], [$cx + $headR * 1.3, $headY - $headR * 0.25], [$cx - $headR * 1.3, $headY - $headR * 0.25]]),
            default => Painter::poly([[$cx - $headR * 1.1, $headY + $headR * 0.6], [$cx - $headR * 1.15, $hairTop + $headR * 0.2], [$cx - $headR * 0.8, $hairTop - $headR * 0.9], [$cx - $headR * 0.4, $hairTop - $headR * 0.1], [$cx + $headR * 0.4, $hairTop - $headR * 0.1], [$cx + $headR * 0.8, $hairTop - $headR * 0.9], [$cx + $headR * 1.15, $hairTop + $headR * 0.2], [$cx + $headR * 1.1, $headY + $headR * 0.6], [$cx + $headR * 0.8, $hairTop + $headR * 0.6], [$cx - $headR * 0.8, $hairTop + $headR * 0.6]]),
        };
        $p->union($d, $figure);

        $rim = 'M'.Painter::n($cx + $headR * 0.55).' '.Painter::n($headY - $headR * 0.9).'a'.Painter::n($headR).' '.Painter::n($headR * 1.12).' 0 0 1 '.Painter::n($headR * 0.4).' '.Painter::n($headR * 1.5);
        $p->c->add('<path d="'.$rim.'" stroke="'.$accent.'" stroke-width="'.Painter::n($size * 0.012).'" fill="none" opacity=".8" stroke-linecap="round"/>');

        match ($index % 3) {
            0 => $p->c->add('<path d="M'.Painter::n($cx - $headR * 1.05).' '.Painter::n($headY).'a'.Painter::n($headR * 1.05).' '.Painter::n($headR * 1.2).' 0 0 1 '.Painter::n($headR * 2.1).' 0" stroke="'.$accent.'" stroke-width="'.Painter::n($size * 0.025).'" fill="none"/>'
                .'<rect x="'.Painter::n($cx - $headR * 1.25).'" y="'.Painter::n($headY - $headR * 0.15).'" width="'.Painter::n($headR * 0.35).'" height="'.Painter::n($headR * 0.7).'" rx="'.Painter::n($headR * 0.12).'" fill="'.$accent.'"/>'
                .'<rect x="'.Painter::n($cx + $headR * 0.9).'" y="'.Painter::n($headY - $headR * 0.15).'" width="'.Painter::n($headR * 0.35).'" height="'.Painter::n($headR * 0.7).'" rx="'.Painter::n($headR * 0.12).'" fill="'.$accent.'"/>'),
            1 => $p->path(Painter::poly([[$cx - $size * 0.12, $size * 0.62], [$cx + $size * 0.12, $size * 0.62], [$cx + $size * 0.15, $size * 0.7], [$cx + $size * 0.32, $size * 0.82], [$cx + $size * 0.2, $size * 0.86], [$cx + $size * 0.1, $size * 0.72], [$cx - $size * 0.14, $size * 0.71]]), $accent, 'opacity=".9"'),
            default => $p->c->add('<g fill="none" stroke="'.$accent.'" stroke-width="'.Painter::n($size * 0.012).'" opacity=".9"><circle cx="'.Painter::n($cx - $headR * 0.42).'" cy="'.Painter::n($headY + $headR * 0.1).'" r="'.Painter::n($headR * 0.3).'"/><circle cx="'.Painter::n($cx + $headR * 0.42).'" cy="'.Painter::n($headY + $headR * 0.1).'" r="'.Painter::n($headR * 0.3).'"/><path d="M'.Painter::n($cx - $headR * 0.12).' '.Painter::n($headY + $headR * 0.1).'h'.Painter::n($headR * 0.24).'"/></g>'),
        };
    }

    public function cover(Painter $p, int $index): void
    {
        $w = $p->c->width;
        $h = $p->c->height;
        $tints = [['#f4f0ff', '#e3d9ff'], ['#f7f1ff', '#efd9ec'], ['#f1f0ff', '#d9dcff'], ['#f8f3ff', '#e7dcff']];
        [$light, $tint] = $tints[$index % count($tints)];
        $p->rect(0, 0, $w, $h, $p->c->linear([[0, $light], [1, $tint]], 0, 0, 1, 1));
        $p->glow($w * Painter::rand(0.6, 0.9), $h * 0.3, $h * 1.4, '#ffffff', 0.6);

        $lines = '';
        for ($x = -$h; $x < $w; $x += 46) {
            $lines .= 'M'.$x.' '.$h.'l'.$h.' -'.$h;
        }
        $p->c->add('<path d="'.$lines.'" stroke="#b8a4f6" stroke-width="1" opacity=".18"/>');

        $angle = Painter::rand(0.55, 0.9);
        $start = $w * Painter::rand(0.38, 0.52);
        $colors = ['#efe9ff', '#d8ccff', '#b8a4f6', '#8f6cf0', '#6d4ae0', '#f4b6d2'];
        $count = 5 + $index % 3;

        for ($i = 0; $i < $count; $i++) {
            $x = $start + $i * $w * Painter::rand(0.06, 0.1);
            $thick = Painter::rand(40, 150);
            $len = Painter::rand($h * 0.6, $h * 1.6);
            $y = Painter::rand(-$h * 0.4, $h * 0.5);
            $dx = $len * $angle;
            $color = $colors[($i + $index) % count($colors)];
            $fill = $p->c->linear([[0, $color, 0.95], [1, Painter::mix($color, '#5b3fc4', 0.4), 0.55]], 0, 0, 1, 1);
            $p->path(Painter::poly([[$x, $y + $len], [$x + $dx, $y], [$x + $dx + $thick, $y], [$x + $thick, $y + $len]]), $fill, 'opacity="'.Painter::n(Painter::rand(0.45, 0.85)).'"');
        }

        $p->c->add('<path d="M'.Painter::n($start - 80).' '.$h.'Q'.Painter::n($w * 0.7).' '.Painter::n($h * 0.2).' '.($w + 40).' '.Painter::n($h * 0.35).'" stroke="#8f6cf0" stroke-width="1.5" fill="none" opacity=".4"/>');
        $p->c->add('<circle cx="'.Painter::n($w * Painter::rand(0.15, 0.35)).'" cy="'.Painter::n($h * 0.5).'" r="'.Painter::n($h * Painter::rand(0.6, 0.9)).'" fill="none" stroke="#b8a4f6" stroke-width="1.2" opacity=".35"/>');
        $p->sparkle($w * Painter::rand(0.55, 0.8), $h * Painter::rand(0.2, 0.4), 22, '#8f6cf0', 0.8);
        $p->sparkle($w * Painter::rand(0.2, 0.4), $h * Painter::rand(0.6, 0.8), 10, '#b8a4f6', 0.7);
    }
}
