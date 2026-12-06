<?php

namespace App\Console\Commands\Artwork;

/**
 * Composite motifs shared by several scenes: character silhouettes, leaves, smooth curves,
 * flat-shaded low-poly solids, neon signs and torii gates.
 */
final class Figures
{
    private const PHI = 1.618034;

    /**
     * Catmull-Rom spline through the points as cubic Bézier path data.
     *
     * @param  array<int, array{0: float|int, 1: float|int}>  $points
     */
    public static function smooth(array $points, bool $close = false): string
    {
        $n = count($points);
        $d = 'M'.Painter::n($points[0][0]).' '.Painter::n($points[0][1]);

        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $points[max(0, $i - 1)];
            $p1 = $points[$i];
            $p2 = $points[$i + 1];
            $p3 = $points[min($n - 1, $i + 2)];
            $d .= 'C'.Painter::n($p1[0] + ($p2[0] - $p0[0]) / 6).' '.Painter::n($p1[1] + ($p2[1] - $p0[1]) / 6)
                .' '.Painter::n($p2[0] - ($p3[0] - $p1[0]) / 6).' '.Painter::n($p2[1] - ($p3[1] - $p1[1]) / 6)
                .' '.Painter::n($p2[0]).' '.Painter::n($p2[1]);
        }

        return $close ? $d.'Z' : $d;
    }

    /**
     * Path data for a pointed leaf from a base point.
     */
    public static function leaf(float $x, float $y, float $length, float $angle, float $width): string
    {
        $tx = $x + cos($angle) * $length;
        $ty = $y + sin($angle) * $length;
        $nx = -sin($angle) * $width;
        $ny = cos($angle) * $width;
        $mx = $x + cos($angle) * $length * 0.45;
        $my = $y + sin($angle) * $length * 0.45;

        return 'M'.Painter::n($x).' '.Painter::n($y)
            .'Q'.Painter::n($mx + $nx).' '.Painter::n($my + $ny).' '.Painter::n($tx).' '.Painter::n($ty)
            .'Q'.Painter::n($mx - $nx).' '.Painter::n($my - $ny).' '.Painter::n($x).' '.Painter::n($y).'Z';
    }

    /**
     * Standing character silhouette (anime proportions) with an optional flowing scarf.
     *
     * @param  array{scarf?: string|null, flip?: bool, narrow?: float, wind?: float, hair?: string, coat?: bool}  $options
     */
    public static function figure(Painter $p, float $x, float $baseY, float $height, string $color, array $options = []): void
    {
        $flip = ($options['flip'] ?? false) ? -1 : 1;
        $narrow = $options['narrow'] ?? 1.0;
        $wind = $options['wind'] ?? 1.0;
        $map = fn (float $u, float $v): array => [$x + $u * $height * $narrow * $flip, $baseY + $v * $height];
        $shape = fn (array $points): string => Painter::poly(array_map(fn ($pt) => $map($pt[0], $pt[1]), $points));

        $d = '';
        [$hx, $hy] = $map(0, -0.905);
        $d .= 'M'.Painter::n($hx - 0.068 * $height * $narrow).' '.Painter::n($hy).'a'.Painter::n(0.068 * $height * $narrow).' '.Painter::n(0.075 * $height).' 0 1 0 '.Painter::n(0.136 * $height * $narrow).' 0a'.Painter::n(0.068 * $height * $narrow).' '.Painter::n(0.075 * $height).' 0 1 0 '.Painter::n(-0.136 * $height * $narrow).' 0Z';

        $d .= $shape([[-0.075, -0.93], [-0.02, -0.99], [0.06, -0.975], [0.1 + 0.06 * $wind, -0.95], [0.17 * $wind + 0.05, -0.93], [0.09, -0.905], [0.16 * $wind + 0.04, -0.88], [0.075, -0.86], [0.11 * $wind + 0.03, -0.83], [0.06, -0.84], [0.0, -0.87], [-0.07, -0.85], [-0.085, -0.9]]);
        $d .= $shape([[-0.025, -0.84], [0.025, -0.84], [0.03, -0.79], [-0.03, -0.79]]);

        if ($options['coat'] ?? true) {
            $d .= $shape([[-0.1, -0.79], [0.1, -0.79], [0.125, -0.7], [0.13, -0.56], [0.17, -0.42], [0.22 * $wind + 0.02, -0.36], [0.14, -0.37], [0.05, -0.38], [-0.06, -0.38], [-0.135, -0.39], [-0.12, -0.56], [-0.125, -0.7]]);
        } else {
            $d .= $shape([[-0.095, -0.79], [0.095, -0.79], [0.11, -0.6], [0.08, -0.47], [-0.08, -0.47], [-0.11, -0.6]]);
        }

        $d .= $shape([[-0.1, -0.78], [-0.135, -0.7], [-0.15, -0.55], [-0.14, -0.5], [-0.115, -0.5], [-0.115, -0.56], [-0.1, -0.68]]);
        $d .= $shape([[0.1, -0.78], [0.135, -0.7], [0.15, -0.56], [0.14, -0.5], [0.115, -0.51], [0.115, -0.57], [0.1, -0.68]]);
        $d .= $shape([[-0.07, -0.47], [-0.005, -0.46], [-0.02, -0.04], [-0.01, 0], [-0.085, 0], [-0.065, -0.05]]);
        $d .= $shape([[0.005, -0.46], [0.07, -0.47], [0.06, -0.05], [0.09, 0], [0.015, 0], [0.02, -0.04]]);
        $p->union($d, $color);

        $scarf = $options['scarf'] ?? null;

        if ($scarf !== null) {
            $fill = $p->c->linear([[0, $scarf], [1, Painter::mix($scarf, '#7d5ce8', 0.6), 0.85]], 0, 0, 1, 0);
            $wrap = $shape([[-0.075, -0.815], [0.075, -0.815], [0.085, -0.765], [-0.085, -0.765]]);
            $points = [];
            $segments = 8;

            for ($i = 0; $i <= $segments; $i++) {
                $t = $i / $segments;
                $points[] = [0.05 + $t * 0.62 * $wind, -0.8 - $t * 0.1 + sin($t * M_PI * 2.2) * 0.035 * $wind];
            }

            $top = array_map(fn ($pt) => $map($pt[0], $pt[1] - 0.018 * (1 - 0.5 * ($pt[0] / 0.7))), $points);
            $bottom = array_reverse(array_map(fn ($pt) => $map($pt[0], $pt[1] + 0.022 * (1 - 0.5 * ($pt[0] / 0.7))), $points));
            $tail = self::smooth($top).'L'.substr(self::smooth($bottom), 1).'Z';
            $p->c->add('<path d="'.$wrap.$tail.'" fill="'.$fill.'"/>');
        }
    }

    /**
     * Draw a flat-shaded convex solid with back-face culling and Lambert shading.
     *
     * @param  array<int, array{0: float, 1: float, 2: float}>  $vertices
     * @param  array<int, array<int, int>>  $faces
     * @param  array{0: float, 1: float, 2: float}  $scale
     */
    public static function solid(Painter $p, array $vertices, array $faces, float $cx, float $cy, array $scale, float $rotY, float $rotX, string $dark, string $light, string $rim = '#ffd0e1'): void
    {
        $transformed = array_map(function (array $v) use ($scale, $rotY, $rotX) {
            [$x, $y, $z] = [$v[0] * $scale[0], $v[1] * $scale[1], $v[2] * $scale[2]];
            [$x, $z] = [$x * cos($rotY) + $z * sin($rotY), -$x * sin($rotY) + $z * cos($rotY)];
            [$y, $z] = [$y * cos($rotX) - $z * sin($rotX), $y * sin($rotX) + $z * cos($rotX)];

            return [$x, $y, $z];
        }, $vertices);

        $lightDir = [-0.45, 0.65, 0.62];
        $rimDir = [0.8, -0.1, 0.2];
        $visible = [];

        foreach ($faces as $face) {
            $pts = array_map(fn ($i) => $transformed[$i], $face);
            $centroid = [0, 0, 0];

            foreach ($pts as $pt) {
                $centroid = [$centroid[0] + $pt[0] / count($pts), $centroid[1] + $pt[1] / count($pts), $centroid[2] + $pt[2] / count($pts)];
            }

            $a = [$pts[1][0] - $pts[0][0], $pts[1][1] - $pts[0][1], $pts[1][2] - $pts[0][2]];
            $b = [$pts[2][0] - $pts[0][0], $pts[2][1] - $pts[0][1], $pts[2][2] - $pts[0][2]];
            $normal = [$a[1] * $b[2] - $a[2] * $b[1], $a[2] * $b[0] - $a[0] * $b[2], $a[0] * $b[1] - $a[1] * $b[0]];
            $length = sqrt($normal[0] ** 2 + $normal[1] ** 2 + $normal[2] ** 2) ?: 1;
            $normal = [$normal[0] / $length, $normal[1] / $length, $normal[2] / $length];

            if ($normal[0] * $centroid[0] + $normal[1] * $centroid[1] + $normal[2] * $centroid[2] < 0) {
                $normal = [-$normal[0], -$normal[1], -$normal[2]];
            }

            if ($normal[2] <= 0.001) {
                continue;
            }

            $lambert = max(0, $normal[0] * $lightDir[0] + $normal[1] * $lightDir[1] + $normal[2] * $lightDir[2]);
            $rimLight = max(0, $normal[0] * $rimDir[0] + $normal[1] * $rimDir[1] + $normal[2] * $rimDir[2]);
            $color = Painter::mix(Painter::mix($dark, $light, 0.15 + 0.85 * $lambert), $rim, $rimLight * 0.45);
            $visible[] = [$centroid[2], $color, array_map(fn ($pt) => [$cx + $pt[0], $cy - $pt[1]], $pts)];
        }

        usort($visible, fn ($first, $second) => $first[0] <=> $second[0]);

        foreach ($visible as [, $color, $points]) {
            $p->path(Painter::poly($points), $color, 'stroke="'.$color.'" stroke-width=".8" stroke-linejoin="round"');
        }
    }

    /**
     * @return array{0: array<int, array{0: float, 1: float, 2: float}>, 1: array<int, array<int, int>>}
     */
    public static function icosahedron(): array
    {
        $t = self::PHI;

        return [
            [[-1, $t, 0], [1, $t, 0], [-1, -$t, 0], [1, -$t, 0], [0, -1, $t], [0, 1, $t], [0, -1, -$t], [0, 1, -$t], [$t, 0, -1], [$t, 0, 1], [-$t, 0, -1], [-$t, 0, 1]],
            [[0, 11, 5], [0, 5, 1], [0, 1, 7], [0, 7, 10], [0, 10, 11], [1, 5, 9], [5, 11, 4], [11, 10, 2], [10, 7, 6], [7, 1, 8],
                [3, 9, 4], [3, 4, 2], [3, 2, 6], [3, 6, 8], [3, 8, 9], [4, 9, 5], [2, 4, 11], [6, 2, 10], [8, 6, 7], [9, 8, 1]],
        ];
    }

    /**
     * @return array{0: array<int, array{0: float, 1: float, 2: float}>, 1: array<int, array<int, int>>}
     */
    public static function cube(): array
    {
        return [
            [[-1, -1, -1], [1, -1, -1], [1, 1, -1], [-1, 1, -1], [-1, -1, 1], [1, -1, 1], [1, 1, 1], [-1, 1, 1]],
            [[0, 1, 2, 3], [4, 5, 6, 7], [0, 1, 5, 4], [2, 3, 7, 6], [1, 2, 6, 5], [0, 3, 7, 4]],
        ];
    }

    /**
     * @return array{0: array<int, array{0: float, 1: float, 2: float}>, 1: array<int, array<int, int>>}
     */
    public static function octahedron(): array
    {
        return [
            [[1, 0, 0], [-1, 0, 0], [0, 1, 0], [0, -1, 0], [0, 0, 1], [0, 0, -1]],
            [[0, 2, 4], [0, 4, 3], [0, 3, 5], [0, 5, 2], [1, 4, 2], [1, 3, 4], [1, 5, 3], [1, 2, 5]],
        ];
    }

    /**
     * A faceted cone approximated with a pyramid of the given number of sides.
     *
     * @return array{0: array<int, array{0: float, 1: float, 2: float}>, 1: array<int, array<int, int>>}
     */
    public static function cone(int $sides = 7): array
    {
        $vertices = [[0, 1.2, 0]];
        $faces = [];
        $base = [];

        for ($i = 0; $i < $sides; $i++) {
            $angle = $i / $sides * M_PI * 2;
            $vertices[] = [cos($angle), -0.8, sin($angle)];
            $faces[] = [0, $i + 1, ($i + 1) % $sides + 1];
            $base[] = $i + 1;
        }

        $faces[] = $base;

        return [$vertices, $faces];
    }

    /**
     * Glowing neon sign with abstract glyph strokes (no real text).
     */
    public static function neonSign(Painter $p, float $x, float $y, float $w, float $h, string $color, string $backing = '#140f2e'): void
    {
        $vertical = $h > $w;
        $glyphs = '';
        $count = $vertical ? max(2, (int) ($h / ($w * 1.1))) : max(2, (int) ($w / ($h * 0.9)));

        for ($i = 0; $i < $count; $i++) {
            $gx = $vertical ? $x + $w * 0.2 : $x + $w * 0.08 + $i * ($w * 0.84 / $count);
            $gy = $vertical ? $y + $h * 0.06 + $i * ($h * 0.88 / $count) : $y + $h * 0.2;
            $gw = $vertical ? $w * 0.6 : $w * 0.84 / $count * 0.75;
            $gh = $vertical ? $h * 0.88 / $count * 0.75 : $h * 0.6;
            $glyphs .= 'M'.Painter::n($gx).' '.Painter::n($gy + $gh * Painter::rand(0.1, 0.4)).'h'.Painter::n($gw);
            $glyphs .= 'M'.Painter::n($gx + $gw * Painter::rand(0.3, 0.7)).' '.Painter::n($gy).'v'.Painter::n($gh);

            if (Painter::chance(0.6)) {
                $glyphs .= 'M'.Painter::n($gx).' '.Painter::n($gy + $gh).'l'.Painter::n($gw * 0.4).' '.Painter::n(-$gh * 0.4);
            }

            if (Painter::chance(0.5)) {
                $glyphs .= 'M'.Painter::n($gx + $gw * 0.1).' '.Painter::n($gy + $gh * 0.75).'h'.Painter::n($gw * 0.8);
            }
        }

        $box = 'x="'.Painter::n($x).'" y="'.Painter::n($y).'" width="'.Painter::n($w).'" height="'.Painter::n($h).'" rx="'.Painter::n(min($w, $h) * 0.12).'"';
        $p->c->add('<g fill="none" stroke="'.$color.'" stroke-linecap="round">'
            .'<rect '.$box.' stroke-width="10" opacity=".45" filter="'.$p->c->blur('8').'"/>'
            .'<rect '.$box.' fill="'.$backing.'" stroke-width="3"/>'
            .'<path d="'.$glyphs.'" stroke-width="5" opacity=".5" filter="'.$p->c->blur('4').'"/>'
            .'<path d="'.$glyphs.'" stroke-width="2.4"/></g>');
    }

    /**
     * Torii gate silhouette; returns the group id (for reflections).
     */
    public static function torii(Painter $p, float $cx, float $baseY, float $height, string $color, string $accent): string
    {
        $w = $height * 1.05;
        $pillarW = $height * 0.055;
        $d = Painter::poly([[$cx - $w * 0.36 - $pillarW / 2, $baseY], [$cx - $w * 0.34 - $pillarW * 0.4, $baseY - $height * 0.86], [$cx - $w * 0.34 + $pillarW * 0.4, $baseY - $height * 0.86], [$cx - $w * 0.36 + $pillarW / 2, $baseY]]);
        $d .= Painter::poly([[$cx + $w * 0.36 - $pillarW / 2, $baseY], [$cx + $w * 0.34 - $pillarW * 0.4, $baseY - $height * 0.86], [$cx + $w * 0.34 + $pillarW * 0.4, $baseY - $height * 0.86], [$cx + $w * 0.36 + $pillarW / 2, $baseY]]);
        $d .= Painter::box($cx - $w * 0.45, $baseY - $height * 0.72, $w * 0.9, $height * 0.05);
        $d .= Painter::box($cx - $height * 0.03, $baseY - $height * 0.86, $height * 0.06, $height * 0.14);
        $d .= 'M'.Painter::n($cx - $w * 0.58).' '.Painter::n($baseY - $height)
            .'Q'.Painter::n($cx).' '.Painter::n($baseY - $height * 0.9).' '.Painter::n($cx + $w * 0.58).' '.Painter::n($baseY - $height)
            .'L'.Painter::n($cx + $w * 0.5).' '.Painter::n($baseY - $height * 0.86)
            .'Q'.Painter::n($cx).' '.Painter::n($baseY - $height * 0.8).' '.Painter::n($cx - $w * 0.5).' '.Painter::n($baseY - $height * 0.86).'Z';
        $id = $p->c->id('t');
        $p->c->add('<g id="'.$id.'"><path d="'.$d.'" fill="'.$color.'"/><path d="'.Painter::box($cx - $w * 0.45, $baseY - $height * 0.72, $w * 0.9, $height * 0.012).'" fill="'.$accent.'" opacity=".55"/></g>');

        return $id;
    }

    /**
     * Floating island: grassy top, jagged rocky underside, optional waterfall.
     */
    public static function island(Painter $p, float $cx, float $topY, float $width, float $depth, string $grass, string $rockDark, string $rockLight, bool $waterfall = false): void
    {
        $top = [];
        $steps = 10;

        for ($i = 0; $i <= $steps; $i++) {
            $t = $i / $steps;
            $top[] = [$cx - $width / 2 + $t * $width, $topY - sin($t * M_PI) * $width * 0.04 + Painter::rand(-3, 3)];
        }

        $under = [];

        for ($i = $steps; $i >= 0; $i--) {
            $t = $i / $steps;
            $profile = pow(sin($t * M_PI), 0.7);
            $under[] = [$cx - $width / 2 + $t * $width + Painter::rand(-8, 8), $topY + 12 + $profile * $depth * Painter::rand(0.7, 1.05)];
        }

        $rock = $p->c->linear([[0, $rockLight], [1, $rockDark]], 0, 0, 0.3, 1);
        $p->path(Painter::poly(array_merge($top, $under)), $rock);
        $p->path(Painter::poly(array_merge($top, array_map(fn ($pt) => [$pt[0], $pt[1] + 16], array_reverse($top)))), $grass);

        if ($waterfall) {
            $wx = $cx + $width * 0.28;
            $fill = $p->c->linear([[0, '#f1ecff', 0.95], [1, '#d8ccff', 0]], 0, 0, 0, 1);
            $p->rect($wx, $topY + 4, $width * 0.035, $depth * 2.4, $fill);
        }
    }
}
