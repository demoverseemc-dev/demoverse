<?php

namespace App\Console\Commands\Artwork;

/**
 * Outdoor scenes: skylines, seas, skies, mountains and other open landscapes.
 */
final class Landscapes
{
    public function cityDusk(Painter $p): void
    {
        $horizon = 640;
        $p->sky([[0, '#241c63'], [0.32, '#5a3fb0'], [0.55, '#b07ccc'], [0.66, '#f3a9c4'], [0.7, '#ffd0b0']]);
        $p->stars(70, 260, 0, '#ffffff', 2);
        $p->sun(1040, 600, 34);
        $p->streaks(16, 240, 560, '#ffd0e1', 0.3);
        $p->cumulus(320, 420, 380, 110, '#f6c9e0', '#8a6cc8', '#ffe3ee');
        $p->haze($horizon - 30, 120, '#ffc7d6', 0.45);
        $far = $p->skyline($horizon, '#8a72cf', ['minH' => 40, 'maxH' => 170, 'lit' => 0.06, 'windowSize' => 3, 'minW' => 30, 'maxW' => 80]);
        $mid = $p->skyline($horizon, '#33287a', ['minH' => 70, 'maxH' => 240, 'lit' => 0.24, 'windowSize' => 3.5, 'spires' => 0.35, 'gap' => 34]);
        $p->water($horizon, '#6f52b8', '#1a1442');
        $p->reflect($far, $horizon, 0.3);
        $p->reflect($mid, $horizon, 0.45);
        $p->glow(1040, 700, 70, '#ffd6c4', 0.6, 220);
        $p->shimmer($horizon + 6, 1000, '#ffd9e6', 240, 1040, 0.55);
        $p->vignette('#110c2c', 0.5);
    }

    public function cloudsPowerLines(Painter $p): void
    {
        $p->sky([[0, '#5d47cc'], [0.4, '#9a86ee'], [0.75, '#efc2dc'], [1, '#ffe2d0']]);
        $p->cumulus(880, 470, 980, 320, '#fbecf5', '#9884e2', '#ffffff');
        $p->cumulus(250, 300, 460, 150, '#f6e6f8', '#a493e8', '#ffffff');
        $p->cumulus(1420, 560, 420, 130, '#f7dcea', '#9e88e0', '#ffffff');
        $p->streaks(10, 120, 260, '#ffffff', 0.35);
        $p->terrain(840, 26, '#4a3a92', 0.5, 6);
        $p->terrain(880, 14, '#2c2266', 0.45, 6);

        $roofs = '';
        foreach ([[220, 870, 60], [300, 874, 44], [1150, 868, 70], [1240, 872, 50]] as [$hx, $hy, $hw]) {
            $roofs .= Painter::box($hx, $hy - $hw * 0.45, $hw, $hw * 0.45).Painter::poly([[$hx - 6, $hy - $hw * 0.45], [$hx + $hw / 2, $hy - $hw * 0.8], [$hx + $hw + 6, $hy - $hw * 0.45]]);
        }
        $p->path($roofs, '#231b55');
        $p->path(Painter::box(240, 845, 8, 10).Painter::box(1180, 838, 9, 12), '#ffcf8a');

        $poles = [];
        foreach ([[1460, 1010, 760, 1.6], [930, 905, 470, 1.0], [620, 880, 310, 0.66], [430, 868, 215, 0.46], [310, 862, 150, 0.32], [232, 858, 104, 0.22]] as [$x, $base, $height, $scale]) {
            $poles[] = $p->pole($x, $base, $height, '#1d1648', $scale);
        }
        $p->wires($poles, '#1d1648', 34);

        $birds = '';
        foreach ([[620, 300], [660, 320], [700, 296], [1260, 220]] as [$bx, $by]) {
            $birds .= 'M'.$bx.' '.$by.'q8 -8 16 0q8 -8 16 0';
        }
        $p->c->add('<path d="'.$birds.'" stroke="#2a2166" stroke-width="2.4" fill="none"/>');
    }

    public function toriiSunset(Painter $p): void
    {
        $horizon = 640;
        $p->sky([[0, '#271f68'], [0.38, '#6d4fc0'], [0.56, '#d58fc2'], [0.64, '#ffc3a8']]);
        $p->stars(40, 220, 0, '#ffffff', 1);
        $p->sun(800, 625, 52, '#fff0dc', '#ffb0c4');
        $p->streaks(22, 330, 600, '#ffd3e2', 0.4);
        $p->path(Painter::poly(array_merge(Painter::ridge(-10, 360, $horizon - 18, 14, 0.5, 5), [[360, $horizon + 2], [-10, $horizon + 2]])), '#3c2a74');
        $p->path(Painter::poly(array_merge(Painter::ridge(1250, 1610, $horizon - 10, 10, 0.5, 5), [[1610, $horizon + 2], [1250, $horizon + 2]])), '#4a3482');
        $p->water($horizon, '#a676c6', '#1d1546');
        $p->glow(800, 700, 90, '#ffe1c7', 0.65, 260);
        $p->shimmer($horizon + 4, 1000, '#ffe6d2', 260, 800, 0.6);
        $id = Figures::torii($p, 800, 780, 330, '#2a1639', '#ffb7a8');
        $p->reflect($id, 780, 0.5);

        $ripples = '';
        foreach ([800 - 330 * 1.05 * 0.36, 800 + 330 * 1.05 * 0.36] as $px) {
            foreach ([1, 1.8, 2.7] as $k) {
                $ripples .= '<ellipse cx="'.Painter::n($px).'" cy="782" rx="'.Painter::n(26 * $k).'" ry="'.Painter::n(4 * $k).'"/>';
            }
        }
        $p->c->add('<g fill="none" stroke="#ffd9e6" stroke-width="1.5" opacity=".35">'.$ripples.'</g>');
        $p->vignette('#120c2c', 0.45);
    }

    public function mountainsMoon(Painter $p): void
    {
        $p->sky([[0, '#100c2c'], [0.45, '#2a2170'], [0.8, '#5b45a8'], [1, '#8a6fc8']]);
        $p->stars(280, 620, 0, '#ffffff', 5);
        $p->moon(1150, 230, 72);
        $p->streaks(6, 300, 420, '#c8b8f5', 0.18);
        $p->mountains(640, 6, 160, 330, '#4a3b8f', '#d8ccff');
        $p->haze(640, 160, '#8a72d0', 0.45);
        $p->mountains(760, 8, 100, 240, '#2f2570', '#b8a4f6');
        $p->haze(760, 140, '#6a55b8', 0.4);
        $p->terrain(880, 40, '#1a1442', 0.5, 6);

        $pines = '';
        for ($x = -20; $x < 1620; $x += Painter::rand(16, 34)) {
            $h = Painter::rand(50, 130);
            $base = 900 + Painter::rand(-30, 30);
            $pines .= Painter::poly([[$x - $h * 0.18, $base], [$x, $base - $h], [$x + $h * 0.18, $base]]);
        }
        $p->path($pines, '#120e30');
        $p->rect(0, 920, 1600, 80, '#120e30');
        $p->vignette('#0b0820', 0.5);
    }

    public function fireflyLake(Painter $p): void
    {
        $horizon = 590;
        $p->sky([[0, '#0e0b29'], [0.4, '#251d66'], [0.59, '#5a43a8']]);
        $p->stars(200, 520, 0, '#ffffff', 4);
        $p->moon(380, 170, 46, '#f6f1ff', true, 0.5);
        $p->haze($horizon - 20, 120, '#8b74d6', 0.35);

        $id = $p->c->id('s');
        $pines = '';
        $ridge = Painter::ridge(-10, 1610, $horizon - 40, 30, 0.5, 6);
        foreach ($ridge as $index => [$x, $y]) {
            if ($index % 2 === 0) {
                $h = Painter::rand(40, 110);
                $pines .= Painter::poly([[$x - $h * 0.2, $horizon + 2], [$x - $h * 0.2, $y + 20], [$x, $y - $h + 40], [$x + $h * 0.2, $y + 20], [$x + $h * 0.2, $horizon + 2]]);
            }
        }
        $p->c->add('<g id="'.$id.'"><path d="'.$pines.Painter::poly(array_merge($ridge, [[1610, $horizon + 2], [-10, $horizon + 2]])).'" fill="#151036"/></g>');
        $p->water($horizon, '#3a2d82', '#0d0a24');
        $p->reflect($id, $horizon, 0.55);
        $p->glow(380, 760, 40, '#d8ccff', 0.5, 160);
        $p->shimmer($horizon + 4, 1000, '#d8ccff', 120, 380, 0.4);
        $p->haze($horizon + 10, 60, '#a08ae6', 0.3);

        $p->group('filter="'.$p->c->blur('3').'"', fn () => $p->motes(40, 100, 380, 1500, 900, '#ffd98a', 4, 0.8));
        $p->motes(60, 100, 380, 1500, 900, '#fff3c9', 1.8, 0.9);

        $reeds = '';
        for ($i = 0; $i < 70; $i++) {
            $x = Painter::rand(0, 1) < 0.5 ? Painter::rand(-20, 420) : Painter::rand(1180, 1620);
            $h = Painter::rand(80, 220);
            $lean = Painter::rand(-40, 40);
            $reeds .= 'M'.Painter::n($x).' 1000q'.Painter::n($lean * 0.3).' '.Painter::n(-$h * 0.6).' '.Painter::n($lean).' '.Painter::n(-$h);
        }
        $p->c->add('<path d="'.$reeds.'" stroke="#0b0820" stroke-width="3" fill="none" stroke-linecap="round"/>');
    }

    public function floatingIslands(Painter $p): void
    {
        $p->sky([[0, '#4f3bbf'], [0.45, '#9d86ee'], [0.8, '#f1c4dc'], [1, '#ffe0d2']]);
        $p->sun(1300, 260, 30, '#fff4e6', '#ffd0e0');
        $p->streaks(12, 140, 420, '#ffffff', 0.3);

        Figures::island($p, 290, 300, 220, 150, '#5b4aa8', '#3a2d7a', '#8f78d8');
        Figures::island($p, 1330, 420, 280, 190, '#5b4aa8', '#3a2d7a', '#8f78d8', true);
        Figures::island($p, 760, 520, 560, 330, '#43358f', '#2a2166', '#7a62c8', true);

        $p->path(Painter::box(700, 470, 70, 46).Painter::poly([[690, 470], [735, 436], [780, 470]]), '#241b5a');
        $p->path(Painter::box(724, 486, 14, 16), '#ffd08a');
        $p->glow(731, 494, 40, '#ffd08a', 0.5);
        foreach ([[560, 520, 90], [610, 516, 70], [930, 512, 100], [980, 518, 64]] as [$tx, $ty, $th]) {
            $p->tree($tx, $ty, $th, '#2a2168');
        }
        $p->c->add('<path d="M1040 520Q1130 520 1205 430" stroke="#2a2168" stroke-width="3" fill="none"/>'
            .'<path d="M1040 528Q1130 528 1205 438" stroke="#2a2168" stroke-width="2" fill="none" stroke-dasharray="3 7"/>');

        foreach ([[300, 920, 520, 160], [900, 960, 760, 200], [1450, 930, 520, 170], [100, 990, 400, 120]] as [$cx, $cy, $w, $h]) {
            $p->cumulus($cx, $cy, $w, $h, '#fbeef6', '#b3a2ee', '#ffffff');
        }

        $birds = '';
        foreach ([[1080, 300], [1110, 286], [1140, 306]] as [$bx, $by]) {
            $birds .= 'M'.$bx.' '.$by.'q7 -7 14 0q7 -7 14 0';
        }
        $p->c->add('<path d="'.$birds.'" stroke="#3a2d7a" stroke-width="2.2" fill="none"/>');
        $p->sparkle(220, 160, 12, '#ffffff');
    }

    public function sakuraHill(Painter $p): void
    {
        $p->sky([[0, '#7d66d8'], [0.45, '#c3b0f4'], [0.85, '#f7cfe0'], [1, '#ffe4dc']]);
        $p->sun(330, 600, 40, '#fff6ec', '#ffd6e4');
        $p->streaks(10, 140, 480, '#ffffff', 0.35);
        $p->skyline(760, '#a593e0', ['minH' => 20, 'maxH' => 90, 'lit' => 0.04, 'minW' => 20, 'maxW' => 50, 'windowSize' => 2.5]);
        $p->haze(760, 80, '#f7d7e8', 0.5);
        $p->c->add('<path d="'.Figures::smooth([[-20, 820], [300, 760], [700, 690], [1000, 680], [1300, 720], [1620, 800]]).'L1620 1010L-20 1010Z" fill="'.$p->c->linear([[0, '#6a57b4'], [1, '#2f2570']], 0, 0, 0, 1).'"/>');

        $branches = [];
        $tips = [];
        $grow = function (float $x, float $y, float $angle, float $length, float $width, int $depth) use (&$grow, &$branches, &$tips): void {
            $ex = $x + cos($angle) * $length;
            $ey = $y + sin($angle) * $length;
            $branches[] = [$x, $y, $ex, $ey, $width];

            if ($depth <= 2) {
                $tips[] = [$ex, $ey];
            }

            if ($depth === 0) {
                return;
            }

            foreach ([-0.45, 0.4] as $spread) {
                $grow($ex, $ey, $angle + $spread + Painter::rand(-0.2, 0.2), $length * Painter::rand(0.66, 0.8), $width * 0.62, $depth - 1);
            }
        };
        $grow(1040, 690, -M_PI / 2 - 0.12, 150, 26, 5);

        foreach ($branches as [$x1, $y1, $x2, $y2, $w]) {
            $p->line($x1, $y1, $x2, $y2, '#2a1f55', max(1.5, $w), 'stroke-linecap="round"');
        }

        $blossoms = ['', '', ''];
        foreach ($tips as $index => [$tx, $ty]) {
            for ($i = 0; $i < 3; $i++) {
                $blossoms[($index + $i) % 3] .= '<circle cx="'.Painter::n($tx + Painter::rand(-40, 40)).'" cy="'.Painter::n($ty + Painter::rand(-30, 30)).'" r="'.Painter::n(Painter::rand(16, 34)).'"/>';
            }
        }
        $p->c->add('<g fill="#d97fb0" opacity=".9">'.$blossoms[0].'</g><g fill="#f4a9c8" opacity=".9">'.$blossoms[1].'</g><g fill="#ffd3e2" opacity=".85">'.$blossoms[2].'</g>');

        $petals = '';
        for ($i = 0; $i < 70; $i++) {
            $petals .= Figures::leaf(Painter::rand(500, 1600), Painter::rand(200, 980), Painter::rand(6, 11), Painter::rand(0, M_PI * 2), Painter::rand(2.5, 4));
        }
        $p->path($petals, '#ffc4da', 'opacity=".85"');
        Figures::figure($p, 900, 720, 120, '#2a1f55', ['scarf' => '#ffd3e2', 'wind' => 0.6]);
    }

    public function lighthouseCliff(Painter $p): void
    {
        $horizon = 620;
        $p->sky([[0, '#1a1448'], [0.4, '#4b37a0'], [0.58, '#c27fc2'], [0.62, '#ffc0a8']]);
        $p->stars(120, 380, 0, '#ffffff', 3);
        $p->streaks(14, 300, 580, '#ffcfe0', 0.35);
        $p->water($horizon, '#7c5fc0', '#140f36');
        $p->shimmer($horizon + 4, 1000, '#ffd8e6', 180, 300, 0.45);

        $cliff = [[860, 1010], [900, 760], [980, 700], [1060, 600], [1200, 560], [1400, 548], [1610, 540], [1610, 1010]];
        $p->path(Figures::smooth($cliff).'Z', '#1b1440');
        $p->path(Figures::smooth([[900, 760], [980, 700], [1060, 600], [1200, 560], [1400, 548], [1610, 540]]).'L1610 560L1400 566L1200 578L1066 618L986 718Z', '#4a3896', 'opacity=".7"');

        $p->shaft([1260, 290], [1260, 318], [-40, 470], [-40, 140], '#fff0c9', 0.4);
        $p->shaft([1300, 290], [1300, 318], [1610, 220], [1610, 120], '#fff0c9', 0.25);
        $p->path(Painter::poly([[1238, 552], [1250, 330], [1312, 330], [1324, 552]]), '#e9e2ff');
        $p->path(Painter::poly([[1243, 470], [1246, 420], [1316, 420], [1319, 470]]).Painter::poly([[1248, 380], [1249, 350], [1313, 350], [1314, 380]]), '#5b3fc4');
        $p->path(Painter::poly([[1290, 552], [1290, 330], [1312, 330], [1324, 552]]), '#1b1440', 'opacity=".35"');
        $p->rect(1236, 322, 90, 10, '#241b55');
        $p->glow(1281, 300, 80, '#ffe2a8', 0.8);
        $p->rect(1256, 282, 50, 40, '#ffe8b8');
        $p->path(Painter::poly([[1248, 284], [1281, 252], [1314, 284]]), '#241b55');
        $p->path(Painter::box(1360, 512, 110, 42).Painter::poly([[1350, 512], [1415, 478], [1480, 512]]), '#241b55');
        $p->path(Painter::box(1380, 524, 14, 16).Painter::box(1430, 524, 14, 16), '#ffcf8a');

        $foam = '';
        for ($i = 0; $i < 22; $i++) {
            $fx = Painter::rand(830, 1000);
            $fy = Painter::rand(860, 1000);
            $foam .= 'M'.Painter::n($fx).' '.Painter::n($fy).'q20 -10 40 0q20 -12 44 -2';
        }
        $p->c->add('<path d="'.$foam.'" stroke="#e7defe" stroke-width="2" fill="none" opacity=".5"/>');
    }

    public function desertMoons(Painter $p): void
    {
        $p->sky([[0, '#120e33'], [0.45, '#3a2a8c'], [0.7, '#9a62b8'], [0.78, '#f2a6b8']]);
        $p->stars(220, 600, 0, '#ffffff', 4);
        $p->moon(420, 260, 110, '#f6f0ff', true, 0.4);
        $p->moon(1210, 190, 34, '#ffe9f2', false, 0.35);

        $layers = [
            [720, '#6d4fb0', '#9a7ad0', 40],
            [800, '#4a3690', '#7a5cc0', 60],
            [900, '#2c2168', '#553f9c', 70],
        ];

        foreach ($layers as [$y, $shadow, $light, $amp]) {
            $points = [];
            for ($x = -40; $x <= 1660; $x += 200) {
                $points[] = [$x, $y + Painter::rand(-$amp, $amp)];
            }
            $crest = Figures::smooth($points);
            $p->path($crest.'L1660 1010L-40 1010Z', $p->c->linear([[0, $light], [0.35, $shadow]], 0, 0, 1, 0.4));
        }

        $caravan = '';
        foreach ([[980, 742], [1010, 744], [1040, 746]] as [$cx, $cy]) {
            $caravan .= Painter::poly([[$cx - 14, $cy], [$cx - 10, $cy - 14], [$cx + 4, $cy - 18], [$cx + 12, $cy - 26], [$cx + 16, $cy - 24], [$cx + 12, $cy - 12], [$cx + 14, $cy]]);
            $caravan .= Painter::box($cx - 4, $cy - 30, 5, 14);
        }
        $p->path($caravan, '#1c1546');
        $p->line(960, 748, 1060, 752, '#1c1546', 1);
        $p->glow(1048, 724, 16, '#ffd08a', 0.9);
    }

    public function riverBridge(Painter $p): void
    {
        $water = 650;
        $p->sky([[0, '#221a5e'], [0.4, '#5d42b4'], [0.6, '#d892c2'], [0.66, '#ffc8aa']]);
        $p->sun(420, 610, 30);
        $p->streaks(14, 250, 560, '#ffd3e2', 0.35);
        $far = $p->skyline($water - 20, '#7a62c2', ['minH' => 50, 'maxH' => 220, 'lit' => 0.08, 'windowSize' => 3]);
        $p->rect(0, $water - 22, 1600, 24, '#5a46a8');

        $id = $p->c->id('b');
        $deck = 560;
        $d = Painter::box(-10, $deck, 1620, 18);
        $arches = '';
        foreach ([[100, 500], [600, 1000], [1100, 1500]] as [$a, $b]) {
            $mid = ($a + $b) / 2;
            $arches .= 'M'.$a.' '.$water.'Q'.$mid.' '.($deck - 60).' '.$b.' '.$water;
            for ($x = $a + 40; $x < $b; $x += 40) {
                $t = ($x - $a) / ($b - $a);
                $archY = (1 - $t) * (1 - $t) * $water + 2 * (1 - $t) * $t * ($deck - 60) + $t * $t * $water;
                $arches .= 'M'.$x.' '.($deck + 18).'V'.Painter::n($archY);
            }
            $d .= Painter::box($a - 20, $deck, 40, $water - $deck).Painter::box($b - 20, $deck, 40, $water - $deck);
        }
        $lamps = '';
        for ($x = 40; $x < 1600; $x += 110) {
            $d .= Painter::box($x, $deck - 50, 4, 50);
            $lamps .= Painter::box($x - 4, $deck - 58, 12, 10);
        }
        $p->c->add('<g id="'.$id.'"><path d="'.$d.'" fill="#1d1645"/><path d="'.$arches.'" stroke="#1d1645" stroke-width="7" fill="none"/><path d="'.$lamps.'" fill="#ffd08a"/></g>');
        for ($x = 40; $x < 1600; $x += 110) {
            $p->glow($x + 2, $deck - 54, 34, '#ffd08a', 0.45);
        }

        $p->water($water, '#5e48a8', '#120e30');
        $p->reflect($far, $water - 20, 0.3);
        $p->reflect($id, $water, 0.45);
        $p->shimmer($water + 4, 1000, '#ffd9b8', 200, 420, 0.45);
        $p->vignette('#100b28', 0.45);
    }

    public function planetRings(Painter $p): void
    {
        $p->rect(0, 0, 1600, 1000, '#0c0a24');
        $p->group('filter="'.$p->c->blur('60').'"', function () use ($p) {
            $p->ellipse(400, 300, 420, 180, '#5b3fc4', 'opacity=".55"');
            $p->ellipse(1200, 760, 500, 200, '#c0589f', 'opacity=".35"');
            $p->ellipse(700, 600, 300, 260, '#2f4aa0', 'opacity=".35"');
        });
        $p->stars(360, 1000, 0, '#ffffff', 7);

        $cx = 1020;
        $cy = 540;
        $r = 250;
        $ring = $p->c->linear([[0, '#b8a4f6', 0.2], [0.5, '#ffd3e2', 0.85], [1, '#b8a4f6', 0.2]], 0, 0, 1, 0);
        $ringMarkup = '<g transform="rotate(-14 '.$cx.' '.$cy.')"><ellipse cx="'.$cx.'" cy="'.$cy.'" rx="430" ry="88" fill="none" stroke="'.$ring.'" stroke-width="34"/><ellipse cx="'.$cx.'" cy="'.$cy.'" rx="482" ry="100" fill="none" stroke="'.$ring.'" stroke-width="10" opacity=".7"/></g>';
        $p->c->add($ringMarkup);

        $p->circle($cx, $cy, $r, $p->c->linear([[0, '#d6c8ff'], [0.35, '#9a7ae8'], [0.6, '#6a4cc8'], [1, '#3a2a8c']], 0, 0, 0.3, 1));
        $bands = '';
        for ($i = 0; $i < 9; $i++) {
            $by = $cy - $r + Painter::rand(0, 2 * $r);
            $bands .= Painter::box($cx - $r, $by, 2 * $r, Painter::rand(6, 26));
        }
        $clip = $p->c->clip('<circle cx="'.$cx.'" cy="'.$cy.'" r="'.$r.'"/>');
        $p->c->add('<g clip-path="'.$clip.'"><path d="'.$bands.'" fill="#f4a9c8" opacity=".22"/><circle cx="'.($cx + 120).'" cy="'.($cy + 90).'" r="'.($r + 40).'" fill="#0c0a24" opacity=".55"/></g>');

        $front = $p->c->clip('<rect x="-600" y="0" width="2800" height="1200" transform="rotate(-14 '.$cx.' '.$cy.') translate(0 '.$cy.')"/>');
        $p->c->add('<g clip-path="'.$front.'">'.$ringMarkup.'</g>');
        $p->moon(330, 720, 44, '#efe9ff', false, 0.3);
        $p->c->add('<path d="M140 180l260 70" stroke="'.$p->c->linear([[0, '#ffffff', 0], [1, '#ffffff', 0.9]], 0, 0, 1, 0).'" stroke-width="3" stroke-linecap="round"/>');
        $p->circle(400, 250, 4, '#ffffff');
    }

    public function harborCranes(Painter $p): void
    {
        $water = 700;
        $p->sky([[0, '#2a2070'], [0.4, '#7254c4'], [0.62, '#f0a3c0'], [0.7, '#ffd0aa']]);
        $p->sun(1240, 640, 44);
        $p->streaks(16, 260, 620, '#ffd3e2', 0.35);
        $p->skyline($water - 40, '#8d76d4', ['minH' => 20, 'maxH' => 90, 'lit' => 0.05, 'windowSize' => 2.5, 'minW' => 30, 'maxW' => 70]);

        $id = $p->c->id('h');
        $d = Painter::box(-10, $water - 40, 1620, 42);
        $truss = '';
        foreach ([[220, 1.0], [620, 0.85], [980, 0.7]] as [$x, $k]) {
            $top = $water - 40 - 380 * $k;
            $d .= Painter::poly([[$x - 70 * $k, $water - 40], [$x - 30 * $k, $top], [$x - 20 * $k, $top], [$x - 54 * $k, $water - 40]]);
            $d .= Painter::poly([[$x + 70 * $k, $water - 40], [$x + 30 * $k, $top], [$x + 20 * $k, $top], [$x + 54 * $k, $water - 40]]);
            $d .= Painter::box($x - 140 * $k, $top - 16 * $k, 420 * $k, 16 * $k);
            $d .= Painter::box($x - 8 * $k, $top - 90 * $k, 16 * $k, 90 * $k);
            for ($tx = $x - 140 * $k; $tx < $x + 280 * $k; $tx += 22 * $k) {
                $truss .= 'M'.Painter::n($tx).' '.Painter::n($top - 16 * $k).'l'.Painter::n(11 * $k).' '.Painter::n(-26 * $k).'l'.Painter::n(11 * $k).' '.Painter::n(26 * $k);
            }
            $truss .= 'M'.Painter::n($x - 140 * $k).' '.Painter::n($top - 42 * $k).'H'.Painter::n($x + 280 * $k);
            $truss .= 'M'.Painter::n($x).' '.Painter::n($top - 90 * $k).'L'.Painter::n($x + 270 * $k).' '.Painter::n($top - 20 * $k).'M'.Painter::n($x).' '.Painter::n($top - 90 * $k).'L'.Painter::n($x - 130 * $k).' '.Painter::n($top - 20 * $k);
        }
        $containers = '';
        $colors = ['#4b3990', '#6a4fb4', '#8a5aa8', '#3a2c7a'];
        $stacks = ['', '', '', ''];
        for ($x = 330; $x < 1500; $x += 96) {
            $levels = Painter::int(1, 4);
            for ($level = 0; $level < $levels; $level++) {
                $stacks[Painter::int(0, 3)] .= Painter::box($x, $water - 40 - ($level + 1) * 34, 92, 32);
            }
        }
        foreach ($stacks as $index => $stack) {
            $containers .= $stack !== '' ? '<path d="'.$stack.'" fill="'.$colors[$index].'"/>' : '';
        }
        $p->c->add('<g id="'.$id.'">'.$containers.'<path d="'.$d.'" fill="#1d1645"/><path d="'.$truss.'" stroke="#1d1645" stroke-width="3" fill="none"/></g>');
        foreach ([[220, 1.0], [620, 0.85], [980, 0.7]] as [$x, $k]) {
            $p->glow($x, $water - 40 - 380 * $k - 92 * $k, 16, '#ff7fb0', 0.9);
        }
        $p->water($water, '#8a64c0', '#140f36');
        $p->reflect($id, $water, 0.45);
        $p->glow(1240, 760, 60, '#ffe0c8', 0.55, 200);
        $p->shimmer($water + 4, 1000, '#ffe0cc', 220, 1240, 0.5);
        $p->vignette('#100b28', 0.4);
    }

    public function dawnSkyline(Painter $p): void
    {
        $p->sky([[0, '#a796ec'], [0.45, '#d9c6f4'], [0.7, '#f7d4e6'], [1, '#ffe8da']]);
        $p->sun(260, 640, 46, '#fffaf0', '#ffe0ea');
        $p->streaks(14, 160, 520, '#ffffff', 0.45);
        $p->skyline(720, '#b4a3e6', ['minH' => 40, 'maxH' => 200, 'lit' => 0.02, 'minW' => 30, 'maxW' => 70]);
        $p->haze(720, 90, '#f6dcec', 0.6);
        $p->skyline(740, '#8f7bd6', ['minH' => 60, 'maxH' => 300, 'lit' => 0.05, 'window' => '#ffe6b8', 'spires' => 0.4]);
        $p->haze(760, 70, '#f0d0e6', 0.6);
        $p->c->add('<path d="'.Figures::smooth([[-20, 860], [400, 800], [800, 790], [1200, 820], [1620, 780]]).'L1620 1010L-20 1010Z" fill="#4a3b8f"/>');

        $grass = '';
        for ($i = 0; $i < 160; $i++) {
            $x = Painter::rand(-10, 1610);
            $y = 820 + Painter::rand(0, 40);
            $grass .= 'M'.Painter::n($x).' '.Painter::n($y + 30).'l'.Painter::n(Painter::rand(-6, 6)).' '.Painter::n(-Painter::rand(10, 30));
        }
        $p->c->add('<path d="'.$grass.'" stroke="#4a3b8f" stroke-width="2.5" fill="none"/>');
        $p->path(Painter::box(1180, 600, 8, 210).Painter::box(1166, 594, 36, 10).Painter::box(980, 772, 120, 8).Painter::box(988, 780, 6, 30).Painter::box(1086, 780, 6, 30).Painter::box(980, 748, 120, 6), '#2c2266');
        $p->glow(1184, 612, 50, '#ffd59a', 0.6);
        $p->rect(1172, 604, 24, 14, '#ffe6b8');

        $birds = '';
        foreach ([[520, 280], [552, 268], [580, 290], [900, 200]] as [$bx, $by]) {
            $birds .= 'M'.$bx.' '.$by.'q8 -8 16 0q8 -8 16 0';
        }
        $p->c->add('<path d="'.$birds.'" stroke="#5a48a8" stroke-width="2.2" fill="none"/>');
    }

    public function overgrownRuins(Painter $p): void
    {
        $p->sky([[0, '#33287e'], [0.4, '#7e62d0'], [0.7, '#e9b0d0'], [0.8, '#ffd6c0']]);
        $p->glow(1060, 520, 380, '#ffd6c8', 0.55);
        $p->cumulus(420, 300, 520, 150, '#f3dcef', '#9b84dc', '#ffffff');
        $p->cumulus(1300, 220, 380, 110, '#f3dcef', '#9b84dc', '#ffffff');
        $p->mountains(700, 5, 120, 260, '#8670c8', '#e9ddff');
        $p->haze(700, 120, '#e0c7ec', 0.55);

        $stone = '#2e2468';
        $lit = '#6c55b8';
        $d = Painter::box(260, 780, 1080, 40).Painter::box(320, 740, 960, 40).Painter::box(380, 700, 840, 40);
        $edges = Painter::box(260, 780, 1080, 4).Painter::box(320, 740, 960, 4).Painter::box(380, 700, 840, 4);
        $d .= 'M560 700V380Q800 200 1040 380V700H960V420Q800 300 640 420V700Z';
        $edges .= 'M1040 380Q800 200 560 380l6 4Q800 210 1034 384Z';
        foreach ([[420, 330], [480, 260], [1120, 300], [1180, 220]] as $index => [$x, $h]) {
            $d .= Painter::box($x, 700 - $h, 44, $h);
            $top = 700 - $h;
            $d .= Painter::poly([[$x - 4, $top], [$x + 48, $top], [$x + 48, $top - 10], [$x + 30, $top - 22], [$x + 16, $top - 8], [$x - 4, $top - 14]]);
            $edges .= Painter::box($x + 38, $top, 6, $h);
        }
        $d .= Painter::box(520, 340, 560, 34);
        $p->path($d, $stone);
        $p->path($edges, $lit, 'opacity=".8"');

        $p->glow(800, 560, 120, '#c9b8ff', 0.7);
        $p->path(Painter::poly([[800, 470], [836, 560], [800, 650], [764, 560]]), $p->c->linear([[0, '#ffffff'], [1, '#b8a4f6']], 0, 0, 0, 1));
        $p->motes(40, 640, 380, 960, 700, '#e9e0ff', 2.4, 0.8);

        $vines = '';
        $leaves = '';
        for ($i = 0; $i < 22; $i++) {
            $x = Painter::rand(530, 1070);
            $len = Painter::rand(60, 260);
            $vines .= 'M'.Painter::n($x).' 372q'.Painter::n(Painter::rand(-30, 30)).' '.Painter::n($len / 2).' '.Painter::n(Painter::rand(-10, 10)).' '.Painter::n($len);
            for ($k = 0; $k < 4; $k++) {
                $leaves .= Figures::leaf($x + Painter::rand(-10, 10), 372 + Painter::rand(10, $len), Painter::rand(10, 18), Painter::rand(0, M_PI * 2), 5);
            }
        }
        $p->c->add('<path d="'.$vines.'" stroke="#2b4a66" stroke-width="2.5" fill="none"/>');
        $p->path($leaves, '#3a5d7c');

        foreach ([[120, 800, 380], [230, 820, 260], [1450, 800, 400], [1360, 830, 240]] as [$x, $base, $h]) {
            $p->tree($x, $base, $h, '#1e1848');
        }
        $p->c->add('<path d="'.Figures::smooth([[-20, 900], [300, 860], [700, 880], [1100, 850], [1620, 890]]).'L1620 1010L-20 1010Z" fill="#161236"/>');
        $grass = '';
        for ($i = 0; $i < 140; $i++) {
            $x = Painter::rand(-10, 1610);
            $grass .= 'M'.Painter::n($x).' 900l'.Painter::n(Painter::rand(-8, 8)).' '.Painter::n(-Painter::rand(20, 60));
        }
        $p->c->add('<path d="'.$grass.'" stroke="#161236" stroke-width="3" fill="none"/>');
    }
}
