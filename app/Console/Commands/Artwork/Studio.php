<?php

namespace App\Console\Commands\Artwork;

/**
 * Studio pieces: character art, 3D renders, game UI, pixel art, storyboards and design sheets.
 */
final class Studio
{
    private const FONT = 'font-family="Plus Jakarta Sans,Inter,Segoe UI,Arial,sans-serif"';

    public function scarfSilhouette(Painter $p): void
    {
        $p->sky([[0, '#1c154c'], [0.45, '#5b3fc4'], [0.75, '#e295c2'], [1, '#ffd3b8']]);
        $p->stars(90, 300, 0, '#ffffff', 3);
        $p->glow(600, 420, 520, '#ffd0e1', 0.55);
        $p->circle(600, 420, 240, $p->c->radial([[0, '#fff6f0'], [0.75, '#ffe0ea'], [1, '#f8c4da']]));
        $p->streaks(12, 300, 600, '#c9a8e8', 0.5);
        $p->skyline(900, '#3a2a7a', ['minH' => 30, 'maxH' => 150, 'lit' => 0.25, 'windowSize' => 2.5, 'minW' => 24, 'maxW' => 60]);
        $p->path(Painter::poly([[300, 760], [920, 760], [960, 900], [260, 900]]), '#1a1236');
        $p->rect(300, 756, 620, 8, '#6a55b8', 'opacity=".6"');
        Figures::figure($p, 580, 760, 440, '#1a1236', ['scarf' => '#ff8fbf', 'wind' => 1.15]);

        $petals = '';
        for ($i = 0; $i < 46; $i++) {
            $petals .= Figures::leaf(Painter::rand(560, 1200), Painter::rand(120, 760), Painter::rand(7, 13), Painter::rand(0, M_PI * 2), Painter::rand(3, 5));
        }
        $p->path($petals, '#ffc4da', 'opacity=".9"');
        $wind = '';
        for ($i = 0; $i < 9; $i++) {
            $y = Painter::rand(200, 700);
            $x = Painter::rand(620, 1000);
            $wind .= 'M'.Painter::n($x).' '.Painter::n($y).'q80 -24 170 -6t160 -10';
        }
        $p->c->add('<path d="'.$wind.'" stroke="#ffffff" stroke-width="1.6" fill="none" opacity=".45" stroke-linecap="round"/>');
    }

    public function lowPolyPlinth(Painter $p): void
    {
        $p->rect(0, 0, 1200, 900, $p->c->linear([[0, '#d9cff9'], [0.65, '#a893ec'], [1, '#6c54c4']], 0, 0, 0, 1));
        $p->glow(600, 360, 520, '#ffffff', 0.5);
        $p->ellipse(600, 760, 330, 50, '#2a2160', 'opacity=".25" filter="'.$p->c->blur('14').'"');

        [$cubeV, $cubeF] = Figures::cube();
        Figures::solid($p, $cubeV, $cubeF, 600, 640, [210, 70, 210], M_PI / 4, 0.32, '#3a2c7a', '#c9bbf8');

        [$icoV, $icoF] = Figures::icosahedron();
        $p->ellipse(600, 560, 150, 24, '#2a2160', 'opacity=".3" filter="'.$p->c->blur('8').'"');
        Figures::solid($p, $icoV, $icoF, 600, 360, [92, 92, 92], 0.5, 0.35, '#3b2a8c', '#d8ccff');

        [$coneV, $coneF] = Figures::cone(7);
        Figures::solid($p, $coneV, $coneF, 860, 450, [52, 52, 52], 0.3, 0.3, '#4a2f80', '#f4b6d2');
        Figures::solid($p, $cubeV, $cubeF, 350, 470, [40, 40, 40], 0.7, 0.5, '#3a2c7a', '#b8a4f6');
        [$octV, $octF] = Figures::octahedron();
        Figures::solid($p, $octV, $octF, 410, 230, [34, 50, 34], 0.4, 0.2, '#5b3fc4', '#ffe0ec');
        Figures::solid($p, $octV, $octF, 820, 230, [22, 32, 22], 0.9, 0.2, '#5b3fc4', '#ffe0ec');

        $p->sparkle(940, 180, 16, '#ffffff');
        $p->sparkle(260, 330, 10, '#ffffff');
        $p->c->add('<path d="M120 820H1080" stroke="#ffffff" stroke-width="1" opacity=".35"/>');
    }

    public function gameHud(Painter $p): void
    {
        $p->sky([[0, '#3a2a8c'], [0.4, '#8b6fe0'], [0.62, '#f0b0d0']], 0);
        $p->sun(1100, 520, 28, '#fff3e4', '#ffd0e0');
        $p->cumulus(400, 300, 460, 120, '#f6e3f2', '#a08ae2', '#ffffff');
        $p->mountains(640, 6, 120, 280, '#7a64c4', '#efe6ff');
        $p->haze(640, 100, '#e7c8ec', 0.5);
        $p->terrain(740, 40, '#4a3a92', 0.5, 6);
        $p->path(Painter::box(980, 560, 40, 120).Painter::box(1060, 520, 50, 160).Painter::box(1010, 600, 60, 80).Painter::poly([[976, 560], [1000, 520], [1024, 560]]).Painter::poly([[1056, 520], [1085, 470], [1114, 520]]), '#3a2c7a');
        $p->terrain(860, 30, '#2c2266', 0.5, 6);
        $p->path(Figures::smooth([[700, 1010], [760, 900], [820, 820], [900, 760]]).'L930 760'.'L'.substr(Figures::smooth([[930, 760], [880, 830], [880, 920], [900, 1010]]), 1).'Z', '#8f7bd6', 'opacity=".5"');
        foreach ([[180, 880, 260], [300, 900, 200], [1400, 890, 280], [1500, 910, 220]] as [$x, $base, $h]) {
            $p->tree($x, $base, $h, '#1d1648', 'pine');
        }
        Figures::figure($p, 800, 930, 170, '#1a1236', ['scarf' => '#ff8fbf']);

        $panel = '#120e2c';
        $p->c->add('<g '.self::FONT.'>'
            .'<circle cx="92" cy="92" r="52" fill="'.$panel.'" opacity=".75" stroke="#b8a4f6" stroke-width="3"/>'
            .'<circle cx="92" cy="80" r="20" fill="#b8a4f6"/><path d="M58 128q34-40 68 0z" fill="#b8a4f6"/>'
            .'<rect x="156" y="58" width="320" height="20" rx="10" fill="'.$panel.'" opacity=".75"/><rect x="160" y="62" width="244" height="12" rx="6" fill="#ff7fb0"/>'
            .'<rect x="156" y="88" width="260" height="16" rx="8" fill="'.$panel.'" opacity=".75"/><rect x="160" y="92" width="150" height="8" rx="4" fill="#9fd0ff"/>'
            .'<text x="160" y="132" font-size="18" font-weight="700" fill="#ffffff">LV 12</text>'
            .'<text x="230" y="132" font-size="14" fill="#e9e0ff">1,240 / 2,000 XP</text>'
            .'</g>');

        $p->c->add('<circle cx="1490" cy="112" r="82" fill="'.$panel.'" opacity=".7" stroke="#b8a4f6" stroke-width="3"/>'
            .'<path d="M1430 140q30-50 60-20t50-50M1450 70l40 30 30 50" stroke="#8f7bd6" stroke-width="4" fill="none"/>'
            .'<path d="M1490 100l10 24-10-6-10 6z" fill="#ffd08a"/><circle cx="1530" cy="80" r="5" fill="#ff7fb0"/>'
            .'<text x="1483" y="48" '.self::FONT.' font-size="16" font-weight="700" fill="#ffffff">N</text>');

        $quest = '<rect x="1250" y="236" width="300" height="176" rx="14" fill="'.$panel.'" opacity=".7"/>'
            .'<text x="1272" y="272" '.self::FONT.' font-size="16" font-weight="800" fill="#d8ccff" letter-spacing="2">QUEST</text>'
            .'<text x="1272" y="300" '.self::FONT.' font-size="17" font-weight="700" fill="#ffffff">The Lantern Keeper</text>';
        foreach ([0, 1, 2] as $row) {
            $y = 326 + $row * 26;
            $quest .= '<rect x="1272" y="'.$y.'" width="14" height="14" rx="3" fill="none" stroke="#b8a4f6" stroke-width="2"/>'
                .($row === 0 ? '<path d="M1275 '.($y + 7).'l4 4 6-8" stroke="#ffd08a" stroke-width="2.4" fill="none"/>' : '')
                .'<rect x="1296" y="'.($y + 4).'" width="'.[200, 170, 220][$row].'" height="7" rx="3.5" fill="#e9e0ff" opacity=".6"/>';
        }
        $p->c->add($quest);

        $slots = '';
        $icons = '';
        $x0 = 800 - (8 * 70 - 10) / 2;
        for ($i = 0; $i < 8; $i++) {
            $x = $x0 + $i * 70;
            $selected = $i === 2;
            $slots .= '<rect x="'.$x.'" y="900" width="60" height="60" rx="10" fill="'.$panel.'" opacity=".75" stroke="'.($selected ? '#ffd08a' : '#8f7bd6').'" stroke-width="'.($selected ? 3 : 1.5).'"/>';
            $cx = $x + 30;
            $icons .= match ($i % 5) {
                0 => '<path d="M'.($cx - 14).' '.(944).'l26 -26M'.($cx - 10).' 932l8 8" stroke="#e9e0ff" stroke-width="4" stroke-linecap="round"/>',
                1 => '<circle cx="'.$cx.'" cy="934" r="12" fill="#ff7fb0"/><rect x="'.($cx - 4).'" y="912" width="8" height="10" fill="#e9e0ff"/>',
                2 => '<path d="M'.$cx.' 912l14 6v12c0 10-8 16-14 18-6-2-14-8-14-18v-12z" fill="#9fd0ff"/>',
                3 => '<path d="M'.$cx.' 912l14 18-14 18-14-18z" fill="#c9b8ff"/>',
                default => '<rect x="'.($cx - 13).'" y="916" width="26" height="30" rx="4" fill="#ffd08a"/>',
            };
        }
        $p->c->add($slots.$icons);

        $p->c->add('<rect x="60" y="810" width="460" height="130" rx="16" fill="'.$panel.'" opacity=".75"/>'
            .'<rect x="80" y="794" width="120" height="30" rx="8" fill="#7d5ce8"/>'
            .'<text x="96" y="815" '.self::FONT.' font-size="15" font-weight="700" fill="#ffffff">Wren</text>'
            .'<rect x="84" y="848" width="390" height="9" rx="4.5" fill="#e9e0ff" opacity=".75"/>'
            .'<rect x="84" y="872" width="340" height="9" rx="4.5" fill="#e9e0ff" opacity=".75"/>'
            .'<rect x="84" y="896" width="220" height="9" rx="4.5" fill="#e9e0ff" opacity=".75"/>'
            .'<path d="M486 912l10 10 10-10" stroke="#ffd08a" stroke-width="3" fill="none"/>'
            .'<path d="M800 470v-16M800 530v16M770 500h-16M830 500h16" stroke="#ffffff" stroke-width="3" opacity=".8"/>');
    }

    public function pixelCastle(Painter $p): void
    {
        $cell = 10;
        $cols = (int) ($p->c->width / $cell);
        $rows = (int) ($p->c->height / $cell);
        $grid = [];

        $bands = ['#1c1650', '#2a2070', '#3d2c90', '#5a3fb0', '#7d5ccc', '#a77cd6', '#d796c8', '#f6b8c4'];
        for ($y = 0; $y < $rows; $y++) {
            $position = $y / ($rows * 0.72) * (count($bands) - 1);
            $index = min(count($bands) - 1, (int) floor($position));
            $fraction = $position - $index;
            for ($x = 0; $x < $cols; $x++) {
                $dither = $fraction > 0.7 && (($x + $y) % 2 === 0);
                $grid[$y][$x] = $bands[min(count($bands) - 1, $index + ($dither ? 1 : 0))];
            }
        }

        for ($i = 0; $i < 70; $i++) {
            $grid[Painter::int(0, (int) ($rows * 0.4))][Painter::int(0, $cols - 1)] = Painter::chance(0.8) ? '#ffffff' : '#ffd3e2';
        }

        $moonX = 92;
        $moonY = 16;
        for ($y = -8; $y <= 8; $y++) {
            for ($x = -8; $x <= 8; $x++) {
                if ($x * $x + $y * $y <= 64) {
                    $grid[$moonY + $y][$moonX + $x] = ($x + 3) ** 2 + ($y + 2) ** 2 < 20 ? '#ffffff' : (($x - 3) ** 2 + ($y - 3) ** 2 < 6 ? '#d8ccff' : '#f1ecff');
                }
            }
        }

        $fill = function (int $x0, int $y0, int $x1, int $y1, string $color) use (&$grid, $cols, $rows): void {
            for ($y = max(0, $y0); $y <= min($rows - 1, $y1); $y++) {
                for ($x = max(0, $x0); $x <= min($cols - 1, $x1); $x++) {
                    $grid[$y][$x] = $color;
                }
            }
        };

        $ridge = Painter::ridge(0, $cols, 56, 8, 0.5, 5);
        foreach ($ridge as [$rx, $ry]) {
            $fill((int) $rx - 3, (int) $ry, (int) $rx + 3, $rows - 1, '#4a3a92');
        }

        for ($x = 0; $x < $cols; $x++) {
            $hill = (int) (68 - 10 * sin(($x - 20) / $cols * M_PI * 1.3));
            $fill($x, $hill, $x, $rows - 1, '#2c2266');
            $fill($x, $hill, $x, $hill, '#5a46a8');
        }

        $stone = '#3a2e78';
        $light = '#6a55b8';
        $fill(44, 36, 76, 60, $stone);
        foreach ([[38, 26, 46, 60], [74, 26, 82, 60], [55, 18, 65, 36]] as [$x0, $y0, $x1, $y1]) {
            $fill($x0, $y0, $x1, $y1, $stone);
            $fill($x1, $y0, $x1, $y1, $light);
            for ($x = $x0; $x <= $x1; $x += 2) {
                $fill($x, $y0 - 1, $x, $y0 - 1, $stone);
            }
            $mid = (int) (($x0 + $x1) / 2);
            for ($k = 0; $k <= (int) (($x1 - $x0) / 2) + 1; $k++) {
                $fill($mid - $k, $y0 - 7 + $k, $mid + $k, $y0 - 7 + $k, '#7a3d8a');
            }
            $fill($mid, $y0 - 12, $mid, $y0 - 8, '#1c1650');
            $fill($mid + 1, $y0 - 12, $mid + 3, $y0 - 11, '#ff8fbf');
        }
        for ($x = 44; $x <= 76; $x += 2) {
            $fill($x, 35, $x, 35, $stone);
        }
        foreach ([[41, 32], [77, 32], [59, 24], [52, 42], [66, 42], [41, 44], [77, 44]] as [$wx, $wy]) {
            $fill($wx, $wy, $wx + 1, $wy + 2, '#ffd08a');
        }
        $fill(57, 50, 63, 60, '#1c1650');
        $fill(58, 49, 62, 49, '#1c1650');

        foreach ([8, 14, 22, 96, 104, 112] as $tx) {
            $base = (int) (70 - 10 * sin(($tx - 20) / $cols * M_PI * 1.3));
            for ($k = 0; $k < 9; $k++) {
                $fill($tx - (int) ($k / 2), $base - 12 + $k, $tx + (int) ($k / 2), $base - 12 + $k, '#1d1648');
            }
            $fill($tx, $base - 3, $tx, $base, '#120e2c');
        }
        $fill(0, 82, $cols - 1, $rows - 1, '#1d1648');
        for ($x = 0; $x < $cols; $x += 3) {
            $fill($x, 81, $x, 81, '#2c2266');
        }

        $paths = [];
        foreach ($grid as $y => $row) {
            $start = 0;
            for ($x = 1; $x <= $cols; $x++) {
                if ($x === $cols || $row[$x] !== $row[$start]) {
                    $paths[$row[$start]] = ($paths[$row[$start]] ?? '').'M'.($start * $cell).' '.($y * $cell).'h'.(($x - $start) * $cell).'v'.$cell.'h-'.(($x - $start) * $cell).'z';
                    $start = $x;
                }
            }
        }

        foreach ($paths as $color => $d) {
            $p->c->add('<path d="'.$d.'" fill="'.$color.'"/>');
        }
    }

    public function storyboard(Painter $p): void
    {
        $p->rect(0, 0, 1600, 1000, '#f6f2ff');
        $p->c->add('<text x="80" y="70" '.self::FONT.' font-size="26" font-weight="800" fill="#2a2160">Storyboard — Ep. 01 “Lanterns”</text>'
            .'<text x="1520" y="70" text-anchor="end" '.self::FONT.' font-size="16" fill="#6b647d">Seq. 03 · Rough pass</text>');
        $ink = '#2a2160';

        for ($i = 0; $i < 6; $i++) {
            $x = 80 + ($i % 3) * 490;
            $y = 110 + intdiv($i, 3) * 430;
            $w = 460;
            $h = 260;
            $clip = $p->c->clip('<rect x="'.$x.'" y="'.$y.'" width="'.$w.'" height="'.$h.'"/>');
            $scene = $p->c->capture(function () use ($p, $i, $x, $y, $w, $h, $ink) {
                $p->rect($x, $y, $w, $h, $p->c->linear([[0, '#d8ccff'], [1, '#f5e9f4']], 0, 0, 0, 1));
                match ($i) {
                    0 => $p->path(self::miniSkyline($x, $y + $h * 0.72, $w), '#8f7bd6'),
                    1 => $p->c->add('<circle cx="'.($x + 230).'" cy="'.($y + 130).'" r="70" fill="#b8a4f6"/><path d="M'.($x + 150).' '.($y + 260).'q80-90 160 0z" fill="#b8a4f6"/><path d="M'.($x + 160).' '.($y + 110).'q70-60 140 0" stroke="'.$ink.'" stroke-width="4" fill="none"/>'),
                    2 => $p->c->add('<path d="M'.($x + 40).' '.($y + 120).'h90M'.($x + 20).' '.($y + 150).'h110M'.($x + 50).' '.($y + 180).'h80" stroke="'.$ink.'" stroke-width="3" opacity=".6"/>'),
                    3 => $p->c->add('<circle cx="'.($x + 340).'" cy="'.($y + 80).'" r="40" fill="#ffffff"/><path d="M'.$x.' '.($y + 260).'q60-150 150-120 50 20 60 120z" fill="#8f7bd6"/>'),
                    4 => $p->c->add('<rect x="'.($x + 150).'" y="'.($y + 40).'" width="160" height="220" fill="#8f7bd6"/><rect x="'.($x + 170).'" y="'.($y + 60).'" width="120" height="200" fill="#ffe2b8"/>'),
                    default => $p->path(self::miniSkyline($x, $y + $h * 0.8, $w), '#5a46a8'),
                };
                if (in_array($i, [0, 2, 4, 5], true)) {
                    Figures::figure($p, $x + [0 => 300, 2 => 250, 4 => 230, 5 => 120][$i], $y + $h - 18, [0 => 90, 2 => 170, 4 => 150, 5 => 70][$i], $ink, ['scarf' => '#f4a9c8', 'wind' => $i === 2 ? 1.2 : 0.6]);
                }
            });
            $p->c->add('<g clip-path="'.$clip.'">'.$scene.'</g>');
            $p->c->add('<rect x="'.$x.'" y="'.$y.'" width="'.$w.'" height="'.$h.'" fill="none" stroke="'.$ink.'" stroke-width="3" rx="4"/>');
            $p->c->add('<text x="'.$x.'" y="'.($y + $h + 34).'" '.self::FONT.' font-size="16" font-weight="700" fill="'.$ink.'">SC 03 · P'.($i + 1).'</text>'
                .'<rect x="'.$x.'" y="'.($y + $h + 50).'" width="'.Painter::int(300, 420).'" height="8" rx="4" fill="#b8a4f6"/>'
                .'<rect x="'.$x.'" y="'.($y + $h + 68).'" width="'.Painter::int(180, 320).'" height="8" rx="4" fill="#d8ccff"/>');

            if (in_array($i, [1, 3], true)) {
                $ax = $x + ($i === 1 ? 60 : 380);
                $p->c->add('<path d="M'.$ax.' '.($y + 210).'l'.($i === 1 ? 90 : -90).' -60" stroke="#e0559a" stroke-width="4" fill="none" stroke-linecap="round"/><path d="M'.($ax + ($i === 1 ? 90 : -90)).' '.($y + 150).'l'.($i === 1 ? -22 : 22).' 2l8 18z" fill="#e0559a"/>');
            }
        }
    }

    private static function miniSkyline(float $x, float $base, float $width): string
    {
        $d = '';
        $cursor = $x;

        while ($cursor < $x + $width) {
            $w = Painter::rand(24, 60);
            $h = Painter::rand(30, 120);
            $d .= Painter::box($cursor, $base - $h, $w, $h + 200);
            $cursor += $w + 2;
        }

        return $d;
    }

    public function characterTurnaround(Painter $p): void
    {
        $p->rect(0, 0, 1600, 1000, '#f4f0ff');
        $grid = '';
        for ($x = 0; $x <= 1600; $x += 40) {
            $grid .= 'M'.$x.' 0V1000';
        }
        for ($y = 0; $y <= 1000; $y += 40) {
            $grid .= 'M0 '.$y.'H1600';
        }
        $p->c->add('<path d="'.$grid.'" stroke="#d8ccff" stroke-width="1" opacity=".5"/>');

        $base = 860;
        $height = 620;
        $guides = '';
        foreach ([0, 0.83, 0.56, 0.38, 1] as $level) {
            $guides .= 'M60 '.Painter::n($base - $height * $level).'H1540';
        }
        $p->c->add('<path d="'.$guides.'" stroke="#8f7bd6" stroke-width="1.5" stroke-dasharray="8 8" opacity=".7"/>');

        $views = [['FRONT', 300, 1.0, false, 0.25], ['3/4', 620, 0.86, false, 0.3], ['SIDE', 940, 0.62, false, 0.42], ['BACK', 1260, 1.0, true, 0.25]];
        foreach ($views as [$label, $x, $narrow, $flip, $wind]) {
            $p->ellipse($x, $base + 6, 90 * $narrow, 12, '#2a2160', 'opacity=".12"');
            Figures::figure($p, $x, $base, $height, '#3a2d7a', ['scarf' => '#f08cbc', 'narrow' => $narrow, 'flip' => $flip, 'wind' => $wind]);
            $p->c->add('<text x="'.$x.'" y="'.($base + 60).'" text-anchor="middle" '.self::FONT.' font-size="18" font-weight="800" letter-spacing="3" fill="#2a2160">'.$label.'</text>');
        }

        $p->c->add('<text x="60" y="70" '.self::FONT.' font-size="28" font-weight="800" fill="#2a2160">Character turnaround · v2</text>');
        $x = 1440;
        foreach (['#3a2d7a', '#f08cbc', '#b8a4f6', '#ffd08a', '#1a1236'] as $index => $color) {
            $p->circle($x - $index * 44, 60, 16, $color, 'stroke="#ffffff" stroke-width="3"');
        }
    }

    public function uiKit(Painter $p): void
    {
        $p->rect(0, 0, 1600, 1000, '#f3efff');
        $pattern = $p->c->id('p');
        $p->c->def('<pattern id="'.$pattern.'" width="24" height="24" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="#c9bbf8"/></pattern>');
        $p->rect(0, 0, 1600, 1000, 'url(#'.$pattern.')');
        $shadow = $p->c->blur('12');
        $card = function (float $x, float $y, float $w, float $h) use ($p, $shadow): void {
            $p->c->add('<rect x="'.$x.'" y="'.($y + 10).'" width="'.$w.'" height="'.$h.'" rx="22" fill="#5b3fc4" opacity=".14" filter="'.$shadow.'"/><rect x="'.$x.'" y="'.$y.'" width="'.$w.'" height="'.$h.'" rx="22" fill="#ffffff"/>');
        };
        $f = self::FONT;

        $card(80, 80, 420, 400);
        $p->rect(80, 80, 420, 130, $p->c->linear([[0, '#7d5ce8'], [1, '#f4a9c8']], 0, 0, 1, 1), 'rx="22"');
        $p->rect(80, 180, 420, 30, '#ffffff');
        $p->circle(150, 210, 46, $p->c->linear([[0, '#b8a4f6'], [1, '#5b3fc4']], 0, 0, 1, 1), 'stroke="#ffffff" stroke-width="6"');
        $p->c->add('<text x="110" y="300" '.$f.' font-size="26" font-weight="800" fill="#181525">Mira Okafor</text>'
            .'<text x="110" y="330" '.$f.' font-size="16" fill="#6b647d">Illustrator · Game UI</text>'
            .'<rect x="110" y="360" width="160" height="48" rx="24" fill="#7d5ce8"/><text x="190" y="390" text-anchor="middle" '.$f.' font-size="16" font-weight="700" fill="#ffffff">Follow</text>'
            .'<rect x="286" y="360" width="160" height="48" rx="24" fill="none" stroke="#7d5ce8" stroke-width="2"/><text x="366" y="390" text-anchor="middle" '.$f.' font-size="16" font-weight="700" fill="#5b3fc4">Message</text>'
            .'<rect x="110" y="428" width="80" height="26" rx="13" fill="#ede7ff"/><rect x="200" y="428" width="96" height="26" rx="13" fill="#ede7ff"/><rect x="306" y="428" width="70" height="26" rx="13" fill="#ede7ff"/>');

        $card(540, 80, 500, 260);
        $p->c->add('<text x="574" y="128" '.$f.' font-size="18" font-weight="800" fill="#181525">Weekly views</text>');
        $bars = '';
        $values = [0.4, 0.62, 0.5, 0.82, 0.7, 0.95, 0.66];
        foreach ($values as $index => $value) {
            $bars .= '<rect x="'.(580 + $index * 62).'" y="'.Painter::n(310 - 150 * $value).'" width="36" height="'.Painter::n(150 * $value).'" rx="8" fill="'.($index === 5 ? '#7d5ce8' : '#d8ccff').'"/>';
        }
        $p->c->add($bars);

        $card(1080, 80, 440, 260);
        $p->c->add('<text x="1114" y="128" '.$f.' font-size="18" font-weight="800" fill="#181525">Notifications</text>');
        foreach ([0, 1, 2] as $row) {
            $y = 160 + $row * 56;
            $on = $row !== 1;
            $p->c->add('<rect x="1114" y="'.($y + 10).'" width="'.[200, 160, 220][$row].'" height="10" rx="5" fill="#d8ccff"/>'
                .'<rect x="1420" y="'.$y.'" width="64" height="34" rx="17" fill="'.($on ? '#7d5ce8' : '#e4def5').'"/>'
                .'<circle cx="'.($on ? 1467 : 1437).'" cy="'.($y + 17).'" r="13" fill="#ffffff"/>');
        }

        $card(540, 380, 500, 300);
        $p->c->add('<text x="574" y="428" '.$f.' font-size="18" font-weight="800" fill="#181525">Create project</text>'
            .'<rect x="574" y="450" width="432" height="52" rx="14" fill="#ffffff" stroke="#7d5ce8" stroke-width="2"/><rect x="594" y="472" width="180" height="9" rx="4.5" fill="#b8a4f6"/>'
            .'<rect x="574" y="518" width="432" height="52" rx="14" fill="#ffffff" stroke="#e4def5" stroke-width="2"/><rect x="594" y="540" width="130" height="9" rx="4.5" fill="#d8ccff"/>'
            .'<rect x="574" y="600" width="210" height="52" rx="26" fill="#7d5ce8"/><text x="679" y="632" text-anchor="middle" '.$f.' font-size="16" font-weight="700" fill="#ffffff">Publish</text>'
            .'<rect x="796" y="600" width="210" height="52" rx="26" fill="#ede7ff"/><text x="901" y="632" text-anchor="middle" '.$f.' font-size="16" font-weight="700" fill="#5b3fc4">Save draft</text>');

        $card(1080, 380, 440, 300);
        $p->c->add('<text x="1114" y="470" '.$f.' font-size="96" font-weight="800" fill="#181525">Aa</text>'
            .'<text x="1270" y="430" '.$f.' font-size="16" font-weight="700" fill="#181525">Display · 800</text>'
            .'<text x="1270" y="456" '.$f.' font-size="14" fill="#6b647d">Body · 400</text>');
        foreach (['#efe9ff', '#d8ccff', '#b8a4f6', '#8f6cf0', '#6d4ae0', '#4a2fa8', '#2a1f66', '#181525'] as $index => $color) {
            $p->rect(1114 + $index * 50, 520, 42, 120, $color, 'rx="10"');
        }

        $card(80, 520, 420, 400);
        $p->c->add('<text x="114" y="568" '.$f.' font-size="18" font-weight="800" fill="#181525">Featured</text>');
        $clip = $p->c->clip('<rect x="114" y="590" width="352" height="200" rx="16"/>');
        $mini = $p->c->capture(function () use ($p) {
            $p->rect(114, 590, 352, 200, $p->c->linear([[0, '#5b3fc4'], [0.7, '#e59ac4'], [1, '#ffd3b8']], 0, 0, 0, 1));
            $p->path(self::miniSkyline(114, 760, 352), '#2a2160');
        });
        $p->c->add('<g clip-path="'.$clip.'">'.$mini.'</g>');
        $p->c->add('<rect x="114" y="808" width="240" height="12" rx="6" fill="#181525"/><rect x="114" y="832" width="170" height="10" rx="5" fill="#d8ccff"/>'
            .'<rect x="114" y="866" width="84" height="26" rx="13" fill="#7d5ce8"/><circle cx="440" cy="878" r="18" fill="#ede7ff"/>');

        $card(540, 720, 980, 200);
        foreach ([0, 1, 2, 3, 4] as $index) {
            $x = 590 + $index * 186;
            $p->circle($x + 30, 790, 30, $p->c->linear([[0, Painter::pick(['#b8a4f6', '#f4a9c8', '#8f6cf0'])], [1, '#4a2fa8']], 0, 0, 1, 1));
            $p->c->add('<rect x="'.($x - 4).'" y="840" width="'.Painter::int(90, 130).'" height="10" rx="5" fill="#181525" opacity=".8"/><rect x="'.($x - 4).'" y="862" width="'.Painter::int(60, 100).'" height="8" rx="4" fill="#d8ccff"/>');
        }
    }
}
