<?php

namespace App\Console\Commands\Artwork;

/**
 * Reusable drawing primitives (skies, celestial bodies, clouds, skylines, terrain, water…)
 * on top of the Canvas document builder. All randomness goes through mt_rand(), so a scene
 * is fully deterministic once the generator has called mt_srand() with the scene's seed.
 */
final class Painter
{
    public function __construct(public readonly Canvas $c) {}

    public static function rand(float $min, float $max): float
    {
        return $min + (mt_rand() / mt_getrandmax()) * ($max - $min);
    }

    public static function int(int $min, int $max): int
    {
        return mt_rand($min, $max);
    }

    public static function chance(float $probability): bool
    {
        return self::rand(0, 1) < $probability;
    }

    /**
     * @template T
     *
     * @param  array<int, T>  $items
     * @return T
     */
    public static function pick(array $items): mixed
    {
        return $items[mt_rand(0, count($items) - 1)];
    }

    /**
     * Linear interpolation between two hex colours.
     */
    public static function mix(string $from, string $to, float $amount): string
    {
        $amount = max(0, min(1, $amount));
        [$r1, $g1, $b1] = sscanf(ltrim($from, '#'), '%02x%02x%02x');
        [$r2, $g2, $b2] = sscanf(ltrim($to, '#'), '%02x%02x%02x');

        return sprintf(
            '#%02x%02x%02x',
            (int) round($r1 + ($r2 - $r1) * $amount),
            (int) round($g1 + ($g2 - $g1) * $amount),
            (int) round($b1 + ($b2 - $b1) * $amount),
        );
    }

    public static function n(float|int $value): string
    {
        return Canvas::n($value);
    }

    /**
     * Build a closed polygon path from points.
     *
     * @param  array<int, array{0: float|int, 1: float|int}>  $points
     */
    public static function poly(array $points, bool $close = true): string
    {
        $d = '';

        foreach ($points as $index => [$x, $y]) {
            $d .= ($index === 0 ? 'M' : 'L').self::n($x).' '.self::n($y);
        }

        return $close ? $d.'Z' : $d;
    }

    /**
     * Compact path data for an axis-aligned rectangle.
     */
    public static function box(float $x, float $y, float $w, float $h): string
    {
        return 'M'.self::n($x).' '.self::n($y).'h'.self::n($w).'v'.self::n($h).'h'.self::n(-$w).'z';
    }

    public function path(string $d, string $fill, string $extra = ''): void
    {
        if ($d === '') {
            return;
        }

        $this->c->add('<path d="'.$d.'" fill="'.$fill.'"'.($extra !== '' ? ' '.$extra : '').'/>');
    }

    /**
     * Fill every subpath as its own element so overlapping shapes always union
     * (a single path would cut holes where subpaths of opposite winding overlap).
     */
    public function union(string $d, string $fill, string $extra = ''): void
    {
        $parts = preg_split('/(?=M)/', $d, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $this->c->add('<g fill="'.$fill.'"'.($extra !== '' ? ' '.$extra : '').'>'.implode('', array_map(fn ($part) => '<path d="'.$part.'"/>', $parts)).'</g>');
    }

    public function rect(float $x, float $y, float $w, float $h, string $fill, string $extra = ''): void
    {
        $this->c->add(sprintf(
            '<rect x="%s" y="%s" width="%s" height="%s" fill="%s"%s/>',
            self::n($x), self::n($y), self::n($w), self::n($h), $fill, $extra !== '' ? ' '.$extra : '',
        ));
    }

    public function circle(float $cx, float $cy, float $r, string $fill, string $extra = ''): void
    {
        $this->c->add(sprintf(
            '<circle cx="%s" cy="%s" r="%s" fill="%s"%s/>',
            self::n($cx), self::n($cy), self::n($r), $fill, $extra !== '' ? ' '.$extra : '',
        ));
    }

    public function ellipse(float $cx, float $cy, float $rx, float $ry, string $fill, string $extra = ''): void
    {
        $this->c->add(sprintf(
            '<ellipse cx="%s" cy="%s" rx="%s" ry="%s" fill="%s"%s/>',
            self::n($cx), self::n($cy), self::n($rx), self::n($ry), $fill, $extra !== '' ? ' '.$extra : '',
        ));
    }

    public function line(float $x1, float $y1, float $x2, float $y2, string $stroke, float $width, string $extra = ''): void
    {
        $this->c->add(sprintf(
            '<path d="M%s %sL%s %s" stroke="%s" stroke-width="%s" fill="none"%s/>',
            self::n($x1), self::n($y1), self::n($x2), self::n($y2), $stroke, self::n($width), $extra !== '' ? ' '.$extra : '',
        ));
    }

    /**
     * Wrap captured drawing in a group with attributes (opacity, filter, transform, id…).
     */
    public function group(string $attributes, callable $draw): void
    {
        $inner = $this->c->capture($draw);
        $this->c->add('<g '.$attributes.'>'.$inner.'</g>');
    }

    /**
     * Full-canvas vertical gradient sky.
     *
     * @param  array<int, array{0: float|int, 1: string, 2?: float|int}>  $stops
     */
    public function sky(array $stops, float $height = 0): void
    {
        $this->rect(0, 0, $this->c->width, $height ?: $this->c->height, $this->c->linear($stops, 0, 0, 0, 1));
    }

    /**
     * Soft radial glow.
     */
    public function glow(float $cx, float $cy, float $r, string $color, float $opacity = 0.8, float $ry = 0): void
    {
        $fill = $this->c->radial([[0, $color, $opacity], [0.45, $color, $opacity * 0.35], [1, $color, 0]]);

        if ($ry > 0) {
            $this->ellipse($cx, $cy, $r, $ry, $fill);

            return;
        }

        $this->circle($cx, $cy, $r, $fill);
    }

    public function sun(float $cx, float $cy, float $r, string $core = '#fff1d6', string $halo = '#ffb3c8'): void
    {
        $this->glow($cx, $cy, $r * 7, $halo, 0.55);
        $this->glow($cx, $cy, $r * 2.6, '#ffe0b8', 0.7);
        $this->circle($cx, $cy, $r, $this->c->radial([[0, '#ffffff'], [0.7, $core], [1, $core, 0.9]]));
    }

    /**
     * Moon; a crescent is cut with a mask.
     */
    public function moon(float $cx, float $cy, float $r, string $color = '#f3efff', bool $crescent = false, float $glow = 0.45): void
    {
        $this->glow($cx, $cy, $r * 5, '#c9b8ff', $glow);

        if ($crescent) {
            $mask = $this->c->mask(
                '<rect width="'.$this->c->width.'" height="'.$this->c->height.'" fill="#fff"/>'
                .'<circle cx="'.self::n($cx + $r * 0.42).'" cy="'.self::n($cy - $r * 0.18).'" r="'.self::n($r * 0.9).'" fill="#000"/>'
            );
            $this->circle($cx, $cy, $r, $color, 'mask="'.$mask.'"');

            return;
        }

        $this->circle($cx, $cy, $r, $this->c->radial([[0, '#ffffff'], [0.8, $color], [1, self::mix($color, '#b9a6f5', 0.3)]], 0.42, 0.4, 0.62));
        $craters = '';
        for ($i = 0; $i < 5; $i++) {
            $angle = self::rand(0, M_PI * 2);
            $dist = self::rand(0, $r * 0.6);
            $craters .= '<circle cx="'.self::n($cx + cos($angle) * $dist).'" cy="'.self::n($cy + sin($angle) * $dist).'" r="'.self::n(self::rand($r * 0.06, $r * 0.18)).'"/>';
        }
        $this->c->add('<g fill="#b8aee0" opacity=".28">'.$craters.'</g>');
    }

    /**
     * Star field: three brightness layers plus a few four-point sparkles.
     */
    public function stars(int $count, float $maxY, float $minY = 0, string $color = '#ffffff', int $sparkles = 3): void
    {
        $layers = ['', '', ''];

        for ($i = 0; $i < $count; $i++) {
            $x = self::rand(0, $this->c->width);
            $y = $minY + pow(self::rand(0, 1), 1.4) * ($maxY - $minY);
            $size = self::rand(1, 2.6);
            $layers[$i % 3] .= self::box($x, $y, $size, $size);
        }

        foreach ([0.9, 0.55, 0.3] as $index => $opacity) {
            $this->path($layers[$index], $color, 'opacity="'.$opacity.'"');
        }

        for ($i = 0; $i < $sparkles; $i++) {
            $this->sparkle(self::rand(40, $this->c->width - 40), self::rand($minY + 10, $minY + ($maxY - $minY) * 0.6), self::rand(6, 13), $color);
        }
    }

    /**
     * Four-pointed sparkle like the brand mark.
     */
    public function sparkle(float $x, float $y, float $size, string $color = '#ffffff', float $opacity = 0.9): void
    {
        $s = $size;
        $k = $size * 0.18;
        $d = 'M'.self::n($x).' '.self::n($y - $s)
            .'Q'.self::n($x + $k).' '.self::n($y - $k).' '.self::n($x + $s).' '.self::n($y)
            .'Q'.self::n($x + $k).' '.self::n($y + $k).' '.self::n($x).' '.self::n($y + $s)
            .'Q'.self::n($x - $k).' '.self::n($y + $k).' '.self::n($x - $s).' '.self::n($y)
            .'Q'.self::n($x - $k).' '.self::n($y - $k).' '.self::n($x).' '.self::n($y - $s).'Z';
        $this->path($d, $color, 'opacity="'.$opacity.'"');
    }

    /**
     * A cumulus cloud: a shadowed base of overlapping circles and a lit crown.
     */
    public function cumulus(float $cx, float $cy, float $width, float $height, string $light, string $shadow, string $rim = '#ffd9e8'): void
    {
        $puffs = [];
        $count = max(5, (int) ($width / ($height * 0.45)));

        for ($i = 0; $i < $count; $i++) {
            $t = $count === 1 ? 0.5 : $i / ($count - 1);
            $arch = sin($t * M_PI);
            $r = $height * (0.28 + 0.42 * $arch) * self::rand(0.8, 1.15);
            $puffs[] = [$cx - $width / 2 + $t * $width, $cy - $arch * $height * 0.35 + self::rand(-0.08, 0.08) * $height, $r];
        }

        for ($i = 0; $i < (int) ($count / 2); $i++) {
            $puffs[] = [$cx + self::rand(-0.3, 0.3) * $width, $cy - $height * self::rand(0.35, 0.6), $height * self::rand(0.3, 0.48)];
        }

        $fillLight = $this->c->linear([[0, $rim], [0.3, $light], [1, $shadow]], $cx, $cy - $height * 0.95, $cx, $cy + $height * 0.25, true);
        $base = '';
        $crown = '';

        foreach ($puffs as [$x, $y, $r]) {
            $base .= '<circle cx="'.self::n($x).'" cy="'.self::n($y + $r * 0.12).'" r="'.self::n($r).'"/>';
            $crown .= '<circle cx="'.self::n($x - $r * 0.08).'" cy="'.self::n($y - $r * 0.08).'" r="'.self::n($r * 0.86).'"/>';
        }

        $clip = $this->c->clip('<rect x="'.self::n($cx - $width).'" y="'.self::n($cy - $height * 2).'" width="'.self::n($width * 2).'" height="'.self::n($height * 2 + $height * 0.25).'"/>');
        $this->c->add('<g clip-path="'.$clip.'"><g fill="'.$shadow.'">'.$base.'</g><g fill="'.$fillLight.'">'.$crown.'</g></g>');
    }

    /**
     * Thin stretched cloud streaks.
     */
    public function streaks(int $count, float $minY, float $maxY, string $color, float $opacity = 0.35): void
    {
        $d = '';

        for ($i = 0; $i < $count; $i++) {
            $x = self::rand(-100, $this->c->width);
            $y = self::rand($minY, $maxY);
            $w = self::rand(140, 480);
            $h = self::rand(3, 10);
            $d .= 'M'.self::n($x).' '.self::n($y).'q'.self::n($w / 2).' '.self::n(-$h).' '.self::n($w).' 0q'.self::n(-$w / 2).' '.self::n($h * 0.6).' '.self::n(-$w).' 0z';
        }

        $this->path($d, $color, 'opacity="'.$opacity.'"');
    }

    /**
     * Midpoint-displacement ridge line.
     *
     * @return array<int, array{0: float, 1: float}>
     */
    public static function ridge(float $x0, float $x1, float $baseY, float $amplitude, float $roughness = 0.55, int $levels = 7): array
    {
        $points = [[$x0, $baseY + self::rand(-$amplitude, $amplitude) * 0.5], [$x1, $baseY + self::rand(-$amplitude, $amplitude) * 0.5]];
        $displacement = $amplitude;

        for ($level = 0; $level < $levels; $level++) {
            $next = [];

            for ($i = 0; $i < count($points) - 1; $i++) {
                [$ax, $ay] = $points[$i];
                [$bx, $by] = $points[$i + 1];
                $next[] = $points[$i];
                $next[] = [($ax + $bx) / 2, ($ay + $by) / 2 + self::rand(-$displacement, $displacement)];
            }

            $next[] = $points[count($points) - 1];
            $points = $next;
            $displacement *= $roughness;
        }

        return $points;
    }

    /**
     * A filled terrain layer from a ridge down to the bottom of the canvas.
     */
    public function terrain(float $baseY, float $amplitude, string $fill, float $roughness = 0.55, int $levels = 7, ?float $bottom = null): void
    {
        $points = self::ridge(-10, $this->c->width + 10, $baseY, $amplitude, $roughness, $levels);
        $points[] = [$this->c->width + 10, $bottom ?? $this->c->height + 10];
        $points[] = [-10, $bottom ?? $this->c->height + 10];
        $this->path(self::poly($points), $fill);
    }

    /**
     * Pointed mountain range with snow-lit ridges.
     */
    public function mountains(float $baseY, int $peaks, float $minHeight, float $maxHeight, string $fill, ?string $light = null): void
    {
        $points = [[-10, $baseY]];
        $highlights = '';
        $step = ($this->c->width + 20) / $peaks;

        for ($i = 0; $i < $peaks; $i++) {
            $px = -10 + $step * ($i + 0.5) + self::rand(-$step * 0.25, $step * 0.25);
            $py = $baseY - self::rand($minHeight, $maxHeight);
            $vx = -10 + $step * ($i + 1) + self::rand(-$step * 0.1, $step * 0.1);
            $vy = $baseY - self::rand($minHeight * 0.2, $minHeight * 0.6);
            $points[] = [$px - $step * 0.08, $py + self::rand(10, 30)];
            $points[] = [$px, $py];
            $points[] = [$px + $step * 0.06, $py + self::rand(8, 22)];
            $points[] = [$vx, $vy];

            if ($light !== null) {
                $highlights .= self::poly([[$px, $py], [$px + $step * 0.06, $py + 18], [$px + $step * 0.16, $py + ($baseY - $py) * 0.45], [$px + $step * 0.02, $py + ($baseY - $py) * 0.3]]);
            }
        }

        $points[] = [$this->c->width + 10, $baseY];
        $points[] = [$this->c->width + 10, $this->c->height + 10];
        $points[] = [-10, $this->c->height + 10];
        $this->path(self::poly($points), $fill);

        if ($light !== null) {
            $this->path($highlights, $light, 'opacity=".35"');
        }
    }

    /**
     * Rows of buildings with lit windows. Returns the id of the group so it can be reflected.
     *
     * @param  array{minW?: float, maxW?: float, minH?: float, maxH?: float, lit?: float, window?: string, window2?: string, gap?: float, x0?: float, x1?: float, windowSize?: float, spires?: float}  $options
     */
    public function skyline(float $baseY, string $fill, array $options = []): string
    {
        $minW = $options['minW'] ?? 40;
        $maxW = $options['maxW'] ?? 110;
        $minH = $options['minH'] ?? 80;
        $maxH = $options['maxH'] ?? 320;
        $lit = $options['lit'] ?? 0.22;
        $windowColor = $options['window'] ?? '#ffd59a';
        $windowColor2 = $options['window2'] ?? '#c7b5ff';
        $gap = $options['gap'] ?? 6;
        $x = $options['x0'] ?? -20;
        $end = $options['x1'] ?? $this->c->width + 20;
        $win = $options['windowSize'] ?? 4;
        $spires = $options['spires'] ?? 0.2;

        $bodies = '';
        $windowsA = '';
        $windowsB = '';

        while ($x < $end) {
            $w = self::rand($minW, $maxW);
            $h = self::rand($minH, $maxH) * (self::chance(0.12) ? 1.35 : 1);
            $top = $baseY - $h;
            $bodies .= self::box($x, $top, $w, $h + 2);

            if (self::chance(0.35)) {
                $inset = $w * self::rand(0.15, 0.3);
                $stepH = self::rand(14, 40);
                $bodies .= self::box($x + $inset, $top - $stepH, $w - $inset * 2, $stepH + 1);

                if (self::chance($spires)) {
                    $bodies .= self::box($x + $w / 2 - 1.5, $top - $stepH - self::rand(20, 70), 3, self::rand(20, 70));
                }
            } elseif (self::chance($spires * 0.6)) {
                $bodies .= self::poly([[$x, $top], [$x + $w / 2, $top - self::rand(20, 60)], [$x + $w, $top]]);
            }

            $colStep = $win * 2.6;
            $rowStep = $win * 3;
            $cols = max(1, (int) floor(($w - $win * 2) / $colStep));
            $rows = (int) floor(($h - $win * 4) / $rowStep);
            $offset = ($w - ($cols - 1) * $colStep - $win) / 2;

            for ($row = 0; $row < $rows; $row++) {
                for ($col = 0; $col < $cols; $col++) {
                    if (self::chance($lit)) {
                        $rect = self::box($x + $offset + $col * $colStep, $top + $win * 3 + $row * $rowStep, $win, $win * 1.4);

                        if (self::chance(0.8)) {
                            $windowsA .= $rect;
                        } else {
                            $windowsB .= $rect;
                        }
                    }
                }
            }

            $x += $w + self::rand(0, $gap);
        }

        $id = $this->c->id('s');
        $this->c->add('<g id="'.$id.'"><path d="'.$bodies.'" fill="'.$fill.'"/>'
            .($windowsA !== '' ? '<path d="'.$windowsA.'" fill="'.$windowColor.'" opacity=".9"/>' : '')
            .($windowsB !== '' ? '<path d="'.$windowsB.'" fill="'.$windowColor2.'" opacity=".8"/>' : '')
            .'</g>');

        return $id;
    }

    /**
     * Mirror a group below a water line, blurred and faded.
     */
    public function reflect(string $groupId, float $waterY, float $opacity = 0.35): void
    {
        $this->c->add(sprintf(
            '<use href="#%s" transform="matrix(1 0 0 -1 0 %s)" opacity="%s" filter="%s"/>',
            $groupId, self::n($waterY * 2), $opacity, $this->c->blur('1.5 4'),
        ));
    }

    /**
     * Water surface from $y to the bottom of the canvas.
     */
    public function water(float $y, string $top, string $bottom, float $opacity = 1): void
    {
        $this->rect(0, $y, $this->c->width, $this->c->height - $y, $this->c->linear([[0, $top, $opacity], [1, $bottom, $opacity]], 0, 0, 0, 1));
    }

    /**
     * Horizontal shimmer dashes on water, denser near a light source column.
     */
    public function shimmer(float $y0, float $y1, string $color, int $count, ?float $focusX = null, float $opacity = 0.6): void
    {
        $d = '';

        for ($i = 0; $i < $count; $i++) {
            $y = self::rand($y0, $y1);
            $depth = ($y - $y0) / max(1, $y1 - $y0);
            $x = $focusX !== null && self::chance(0.6)
                ? $focusX + self::rand(-1, 1) * (40 + $depth * 160)
                : self::rand(0, $this->c->width);
            $w = self::rand(10, 50) * (0.5 + $depth);
            $d .= self::box($x - $w / 2, $y, $w, max(1, 1 + $depth * 2));
        }

        $this->path($d, $color, 'opacity="'.$opacity.'"');
    }

    /**
     * Utility pole with crossbars; returns the attachment points of the wires.
     *
     * @return array<int, array{0: float, 1: float}>
     */
    public function pole(float $x, float $baseY, float $height, string $color, float $scale = 1): array
    {
        $top = $baseY - $height;
        $d = self::box($x - 3 * $scale, $top, 6 * $scale, $height);
        $d .= self::box($x - 34 * $scale, $top + 18 * $scale, 68 * $scale, 4 * $scale);
        $d .= self::box($x - 24 * $scale, $top + 40 * $scale, 48 * $scale, 3 * $scale);
        $d .= self::box($x - 1 * $scale, $top - 10 * $scale, 2 * $scale, 10 * $scale);
        $this->path($d, $color);

        return [
            [$x - 30 * $scale, $top + 18 * $scale], [$x - 12 * $scale, $top + 18 * $scale],
            [$x + 12 * $scale, $top + 18 * $scale], [$x + 30 * $scale, $top + 18 * $scale],
            [$x - 20 * $scale, $top + 40 * $scale], [$x + 20 * $scale, $top + 40 * $scale],
        ];
    }

    /**
     * Sagging wires between pole attachment points.
     *
     * @param  array<int, array<int, array{0: float, 1: float}>>  $poles
     */
    public function wires(array $poles, string $color, float $sag = 40): void
    {
        $d = '';

        for ($p = 0; $p < count($poles) - 1; $p++) {
            foreach ($poles[$p] as $index => [$ax, $ay]) {
                [$bx, $by] = $poles[$p + 1][$index];
                $d .= 'M'.self::n($ax).' '.self::n($ay).'Q'.self::n(($ax + $bx) / 2).' '.self::n(($ay + $by) / 2 + $sag * self::rand(0.8, 1.2)).' '.self::n($bx).' '.self::n($by);
            }
        }

        $this->c->add('<path d="'.$d.'" stroke="'.$color.'" stroke-width="1.6" fill="none"/>');
    }

    /**
     * A silhouetted tree: trunk plus clustered foliage blobs.
     */
    public function tree(float $x, float $baseY, float $height, string $color, string $kind = 'round'): void
    {
        $trunk = self::poly([[$x - $height * 0.03, $baseY], [$x - $height * 0.015, $baseY - $height * 0.55], [$x + $height * 0.015, $baseY - $height * 0.55], [$x + $height * 0.03, $baseY]]);

        if ($kind === 'pine') {
            $d = $trunk;
            $tiers = 4;
            for ($i = 0; $i < $tiers; $i++) {
                $ty = $baseY - $height * (0.25 + $i * 0.18);
                $tw = $height * (0.28 - $i * 0.05);
                $d .= self::poly([[$x - $tw, $ty], [$x, $ty - $height * 0.32], [$x + $tw, $ty]]);
            }
            $this->path($d, $color);

            return;
        }

        $blobs = '';
        for ($i = 0; $i < 7; $i++) {
            $blobs .= '<circle cx="'.self::n($x + self::rand(-0.22, 0.22) * $height).'" cy="'.self::n($baseY - $height * self::rand(0.55, 0.9)).'" r="'.self::n($height * self::rand(0.14, 0.24)).'"/>';
        }
        $this->c->add('<g fill="'.$color.'"><path d="'.$trunk.'"/>'.$blobs.'</g>');
    }

    /**
     * Darken the edges of the frame.
     */
    public function vignette(string $color = '#120d2b', float $opacity = 0.55): void
    {
        $this->rect(0, 0, $this->c->width, $this->c->height, $this->c->radial([[0.55, $color, 0], [1, $color, $opacity]], 0.5, 0.5, 0.75));
    }

    /**
     * Atmospheric haze band.
     */
    public function haze(float $y, float $height, string $color, float $opacity = 0.5): void
    {
        $this->rect(0, $y - $height / 2, $this->c->width, $height, $this->c->linear([[0, $color, 0], [0.5, $color, $opacity], [1, $color, 0]], 0, 0, 0, 1));
    }

    /**
     * Diagonal light shaft (god ray) polygon.
     *
     * @param  array{0: float, 1: float}  $topLeft
     * @param  array{0: float, 1: float}  $topRight
     * @param  array{0: float, 1: float}  $bottomRight
     * @param  array{0: float, 1: float}  $bottomLeft
     */
    public function shaft(array $topLeft, array $topRight, array $bottomRight, array $bottomLeft, string $color, float $opacity = 0.35): void
    {
        $fill = $this->c->linear([[0, $color, $opacity], [1, $color, 0]], $topLeft[0], $topLeft[1], $bottomLeft[0], $bottomLeft[1], true);
        $this->path(self::poly([$topLeft, $topRight, $bottomRight, $bottomLeft]), $fill);
    }

    /**
     * Floating dust motes / fireflies.
     */
    public function motes(int $count, float $x0, float $y0, float $x1, float $y1, string $color, float $maxR = 2.5, float $opacity = 0.7): void
    {
        $d = '';

        for ($i = 0; $i < $count; $i++) {
            $r = self::rand(0.6, $maxR);
            $x = self::rand($x0, $x1);
            $y = self::rand($y0, $y1);
            $d .= 'M'.self::n($x - $r).' '.self::n($y).'a'.self::n($r).' '.self::n($r).' 0 1 0 '.self::n($r * 2).' 0a'.self::n($r).' '.self::n($r).' 0 1 0 '.self::n(-$r * 2).' 0';
        }

        $this->path($d, $color, 'opacity="'.$opacity.'"');
    }
}
