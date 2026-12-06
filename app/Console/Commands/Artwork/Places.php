<?php

namespace App\Console\Commands\Artwork;

/**
 * Built places and interiors: rooms, warehouses, streets, platforms and rooftops.
 */
final class Places
{
    public function quietRoom(Painter $p): void
    {
        $p->rect(0, 0, 1600, 1000, $p->c->linear([[0, '#3a2e6c'], [1, '#221b48']], 0, 0, 0, 1));
        $p->glow(680, 450, 700, '#b8a4f6', 0.25);

        $clip = $p->c->clip('<rect x="260" y="120" width="840" height="660"/>');
        $outside = $p->c->capture(function () use ($p) {
            $p->rect(260, 120, 840, 660, $p->c->linear([[0, '#6a52c8'], [0.55, '#b9a0ec'], [0.85, '#f4bdd6'], [1, '#ffd8c4']], 0, 0, 0, 1));
            $p->cumulus(560, 330, 420, 130, '#fbe7f2', '#a28fe6', '#ffffff');
            $p->cumulus(960, 420, 260, 80, '#fbe7f2', '#a28fe6', '#ffffff');
            $p->sun(820, 640, 22, '#fff3e4', '#ffd2e0');
            $p->skyline(780, '#7d68c6', ['minH' => 30, 'maxH' => 140, 'lit' => 0.08, 'windowSize' => 2.5, 'x0' => 250, 'x1' => 1110, 'minW' => 24, 'maxW' => 60]);
            $p->skyline(790, '#4d3c96', ['minH' => 20, 'maxH' => 80, 'lit' => 0.2, 'windowSize' => 2.5, 'x0' => 250, 'x1' => 1110, 'minW' => 30, 'maxW' => 70]);
        });
        $p->c->add('<g clip-path="'.$clip.'">'.$outside.'</g>');

        $p->path('M240 100h880v700H240zM270 130v640h820V130z', '#191334', 'fill-rule="evenodd"');
        $p->path(Painter::box(530, 130, 16, 640).Painter::box(814, 130, 16, 640).Painter::box(270, 400, 820, 14), '#191334');
        $p->rect(220, 800, 920, 22, '#2e2560');
        $p->rect(220, 800, 920, 4, '#8f7bd6', 'opacity=".6"');

        $p->path('M150 80C200 300 170 520 210 830L250 830C220 560 250 300 236 80Z', $p->c->linear([[0, '#d8ccff', 0.55], [1, '#b8a4f6', 0.15]], 0, 0, 1, 0));
        $p->rect(130, 70, 1040, 10, '#191334');

        $p->rect(0, 860, 1600, 140, $p->c->linear([[0, '#2a2156'], [1, '#161230']], 0, 0, 0, 1));
        $boards = '';
        foreach ([880, 905, 935, 970] as $y) {
            $boards .= 'M0 '.$y.'H1600';
        }
        $p->c->add('<path d="'.$boards.'" stroke="#120e28" stroke-width="2" opacity=".6"/>');
        $p->shaft([300, 862], [1090, 862], [1290, 1000], [420, 1000], '#f3c6e0', 0.38);
        $p->path(Painter::poly([[560, 862], [578, 862], [700, 1000], [680, 1000]]).Painter::poly([[834, 862], [852, 862], [1000, 1000], [980, 1000]]), '#161230', 'opacity=".55"');
        $p->motes(50, 300, 200, 1100, 860, '#f3e9ff', 1.8, 0.5);

        $p->rect(1160, 760, 300, 16, '#1c1638');
        $p->path(Painter::box(1176, 776, 12, 90).Painter::box(1432, 776, 12, 90), '#1c1638');
        $p->path(Painter::box(1190, 700, 70, 60).Painter::box(1196, 690, 58, 12), '#2e2560');
        $p->path(Painter::poly([[1300, 760], [1284, 690], [1416, 690], [1400, 760]]), '#3d2f78');

        $leaves = ['', ''];
        for ($i = 0; $i < 14; $i++) {
            $angle = -M_PI / 2 + Painter::rand(-1.2, 1.2);
            $len = Painter::rand(160, 330);
            $leaves[$i % 2] .= Figures::leaf(1350, 692, $len, $angle, $len * 0.3);
        }
        $p->path($leaves[0], '#2f2a66');
        $p->path($leaves[1], '#45408a');

        $p->line(1500, 0, 1500, 220, '#120e28', 2);
        $p->path(Painter::poly([[1470, 220], [1530, 220], [1516, 200], [1484, 200]]), '#191334');
        $p->glow(1500, 236, 120, '#ffcf8a', 0.55);
        $p->circle(1500, 228, 9, '#ffe2b0');
        $p->vignette('#100b26', 0.55);
    }

    public function emptyWarehouse(Painter $p): void
    {
        $vx = 800;
        $vy = 500;
        $z = 1.222;
        $proj = function (float $u, float $v, float $depth) use ($vx, $vy, $z): array {
            $s = 1 / (1 + $z * $depth);

            return [$vx + ($u * 1600 - $vx) * $s, $vy + ($v * 1000 - $vy) * $s];
        };

        $p->rect(0, 0, 1600, 1000, '#2a2160');
        $p->path(Painter::poly([$proj(0, 1, 0), $proj(1, 1, 0), $proj(1, 1, 1), $proj(0, 1, 1)]), $p->c->linear([[0, '#4a3a8e'], [1, '#1a1440']], 0, 0, 0, 1));
        $p->path(Painter::poly([$proj(0, 0, 0), $proj(1, 0, 0), $proj(1, 0, 1), $proj(0, 0, 1)]), '#191334');
        $p->path(Painter::poly([$proj(0, 0, 0), $proj(0, 0, 1), $proj(0, 1, 1), $proj(0, 1, 0)]), '#30276a');
        $p->path(Painter::poly([$proj(1, 0, 0), $proj(1, 0, 1), $proj(1, 1, 1), $proj(1, 1, 0)]), '#262058');
        $p->path(Painter::poly([$proj(0, 0, 1), $proj(1, 0, 1), $proj(1, 1, 1), $proj(0, 1, 1)]), '#3a2e78');

        $glass = $p->c->linear([[0, '#d8ccff'], [0.6, '#f4bdd6'], [1, '#ffd8c4']], 0, 0, 0, 1);
        $panes = '';
        for ($col = 0; $col < 6; $col++) {
            for ($row = 0; $row < 3; $row++) {
                $u0 = 0.08 + $col * 0.145;
                $v0 = 0.18 + $row * 0.17;
                $panes .= Painter::poly([$proj($u0, $v0, 1), $proj($u0 + 0.12, $v0, 1), $proj($u0 + 0.12, $v0 + 0.14, 1), $proj($u0, $v0 + 0.14, 1)]);
            }
        }
        $p->path($panes, $glass);

        $side = '';
        for ($i = 0; $i < 5; $i++) {
            $d0 = 0.08 + $i * 0.2;
            $side .= Painter::poly([$proj(0, 0.2, $d0), $proj(0, 0.2, $d0 + 0.12), $proj(0, 0.62, $d0 + 0.12), $proj(0, 0.62, $d0)]);
            $p->shaft($proj(0, 0.2, $d0), $proj(0, 0.62, $d0 + 0.12), $proj(0.7, 1, $d0 + 0.05), $proj(0.35, 1, $d0 - 0.06), '#f0c8e6', 0.22);
        }
        $p->path($side, $glass, 'opacity=".9"');
        $p->path(Painter::poly([$proj(0.2, 1, 0.1), $proj(0.65, 1, 0.1), $proj(0.65, 1, 0.9), $proj(0.2, 1, 0.9)]), '#f6c8de', 'opacity=".12"');

        $beams = '';
        for ($i = 0; $i < 6; $i++) {
            $depth = 0.05 + $i * 0.19;
            [$x0, $y0] = $proj(0, 0.1, $depth);
            [$x1, $y1] = $proj(1, 0.1, $depth);
            [$xm, $ym] = $proj(0.5, 0.02, $depth);
            $beams .= 'M'.Painter::n($x0).' '.Painter::n($y0).'L'.Painter::n($xm).' '.Painter::n($ym).'L'.Painter::n($x1).' '.Painter::n($y1).'H'.Painter::n($x0);
        }
        $p->c->add('<path d="'.$beams.'" stroke="#120e28" stroke-width="5" fill="none"/>');

        foreach ([0.85, 0.6, 0.35, 0.1] as $depth) {
            foreach ([0.22, 0.78] as $u) {
                [$x0, $y0] = $proj($u - 0.018, 0.08, $depth);
                [$x1, $y1] = $proj($u + 0.018, 1, $depth);
                $p->rect($x0, $y0, $x1 - $x0, $y1 - $y0, Painter::mix('#140f2e', '#3a2e78', $depth * 0.8));
                $p->rect($x0, $y0, ($x1 - $x0) * 0.25, $y1 - $y0, '#8f7bd6', 'opacity="'.Painter::n(0.15 + $depth * 0.2).'"');
            }
        }

        $p->motes(70, 200, 200, 1400, 900, '#ffe6f2', 2, 0.55);
        $p->vignette('#0f0b24', 0.6);
    }

    public function neonCity(Painter $p): void
    {
        $p->sky([[0, '#0d0a22'], [0.45, '#22185a'], [0.72, '#55308a'], [0.85, '#8a3f8f']]);
        $p->stars(60, 300, 0, '#ffffff', 1);
        $p->glow(800, 760, 700, '#c0589f', 0.35, 260);
        $p->skyline(780, '#2e2366', ['minH' => 160, 'maxH' => 440, 'lit' => 0.14, 'windowSize' => 3, 'window' => '#c8b4ff', 'window2' => '#ff9fd0', 'minW' => 30, 'maxW' => 80, 'spires' => 0.5]);
        $p->haze(760, 140, '#8a3f8f', 0.35);
        $p->skyline(840, '#1b1544', ['minH' => 240, 'maxH' => 560, 'lit' => 0.2, 'windowSize' => 4, 'window' => '#ffb8dc', 'window2' => '#9fd9ff', 'minW' => 60, 'maxW' => 130, 'x0' => 230, 'x1' => 1380]);

        $p->rect(0, 0, 260, 1000, '#120e2c');
        $p->rect(1340, 60, 260, 940, '#120e2c');
        $p->rect(250, 0, 10, 1000, '#3a2e78', 'opacity=".5"');
        Figures::neonSign($p, 170, 140, 70, 330, '#ff7fbf');
        Figures::neonSign($p, 40, 560, 170, 70, '#b8a4f6');
        Figures::neonSign($p, 1370, 200, 190, 80, '#8fd8ff');
        Figures::neonSign($p, 1360, 360, 60, 260, '#c8a4ff');
        Figures::neonSign($p, 620, 520, 150, 56, '#ff9fd0');
        Figures::neonSign($p, 960, 470, 46, 200, '#b8a4f6');

        $p->rect(0, 840, 1600, 160, $p->c->linear([[0, '#1e1648'], [1, '#0b081c']], 0, 0, 0, 1));
        $p->group('filter="'.$p->c->blur('6 18').'" opacity=".55"', function () use ($p) {
            foreach ([[205, '#ff7fbf'], [125, '#b8a4f6'], [1465, '#8fd8ff'], [1390, '#c8a4ff'], [695, '#ff9fd0'], [983, '#b8a4f6']] as [$x, $color]) {
                $p->rect($x - 22, 850, 44, 150, $color);
            }
        });
        $trails = '';
        for ($i = 0; $i < 18; $i++) {
            $y = Painter::rand(880, 960);
            $x = Painter::rand(-100, 1500);
            $trails .= Painter::box($x, $y, Painter::rand(120, 380), Painter::rand(1.5, 3));
        }
        $p->path($trails, '#ffd0e1', 'opacity=".55"');
        $p->rect(0, 838, 1600, 3, '#ff9fd0', 'opacity=".35"');
        $p->vignette('#07051a', 0.55);
    }

    public function trainPlatform(Painter $p): void
    {
        $vx = 1000;
        $vy = 560;
        $p->sky([[0, '#2b2170'], [0.35, '#6e52c4'], [0.5, '#e0a0c8'], [0.56, '#ffd2b4']]);
        $p->streaks(10, 200, 500, '#ffd3e2', 0.35);
        $p->skyline($vy, '#7a64c4', ['minH' => 10, 'maxH' => 60, 'lit' => 0.08, 'windowSize' => 2, 'minW' => 14, 'maxW' => 36, 'x0' => 900]);
        $p->rect(0, $vy, 1600, 440, '#2a2058');

        $persp = fn (float $x, float $y, float $s): array => [$vx + ($x - $vx) * $s, $vy + ($y - $vy) * $s];
        $rails = '';
        foreach ([1060, 1330, 1620, 1890] as $railX) {
            $rails .= 'M'.$railX.' 1000L'.$vx.' '.$vy;
        }
        $ties = '';
        for ($i = 0; $i < 40; $i++) {
            $s = 1 / (1 + 0.3 * $i);
            [$x0, $y0] = $persp(1020, 1000, $s);
            [$x1] = $persp(1370, 1000, $s);
            [$x2] = $persp(1580, 1000, $s);
            [$x3] = $persp(1930, 1000, $s);
            $ties .= Painter::box($x0, $y0 - 10 * $s, $x1 - $x0, 10 * $s).Painter::box($x2, $y0 - 10 * $s, $x3 - $x2, 10 * $s);
        }
        $p->path($ties, '#1a1440');
        $p->c->add('<path d="'.$rails.'" stroke="#b8a4f6" stroke-width="3" opacity=".7"/>');
        $p->glow($vx, $vy - 6, 50, '#ffe2b8', 0.9);
        $p->glow($vx, $vy, 180, '#ffb8d0', 0.35, 60);

        $p->path(Painter::poly([[-10, 1010], [880, 1010], [$vx - 6, $vy + 6], [-10, $vy + 40]]), $p->c->linear([[0, '#4a3a8e'], [1, '#6a54b4']], 0, 0, 0, 1));
        $p->path(Painter::poly([[880, 1010], [$vx - 6, $vy + 6], [$vx - 4, $vy + 8], [910, 1010]]), '#1c1644');
        $p->path(Painter::poly([[810, 1010], [$vx - 10, $vy + 6], [$vx - 8, $vy + 6], [840, 1010]]), '#ffd08a', 'opacity=".85"');

        $p->path(Painter::poly([[-10, -10], [930, -10], [930, 160], [$vx - 2, $vy - 8], [-10, $vy - 120]]), '#171236');
        $p->path(Painter::poly([[930, 150], [930, 168], [$vx - 2, $vy - 6], [$vx - 2, $vy - 10]]), '#8f7bd6', 'opacity=".6"');

        foreach ([0, 1, 2, 3, 4, 5, 7, 9, 12] as $i) {
            $s = 1 / (1 + 0.45 * $i);
            [$px, $py] = $persp(760, 1000, $s);
            [, $top] = $persp(760, 170, $s);
            $p->rect($px - 7 * $s, $top, 14 * $s, $py - $top, '#120e2c');
            $p->glow($px + 40 * $s, $top + 50 * $s, 70 * $s, '#ffd08a', 0.6);
            $p->rect($px + 26 * $s, $top + 40 * $s, 28 * $s, 12 * $s, '#ffe6b8');
        }

        $p->path(Painter::box(300, 210, 230, 64), '#120e2c');
        $p->path(Painter::box(318, 230, 80, 8).Painter::box(318, 248, 140, 6).Painter::box(478, 228, 34, 28), '#b8a4f6');
        $p->line(340, 160, 340, 210, '#120e2c', 3);
        $p->line(490, 160, 490, 210, '#120e2c', 3);

        $p->path(Painter::box(80, 860, 240, 10).Painter::box(90, 870, 8, 50).Painter::box(302, 870, 8, 50).Painter::box(80, 820, 240, 8), '#120e2c');
        Figures::figure($p, 520, 930, 280, '#120e2c', ['scarf' => '#f4a9c8', 'wind' => 0.5]);

        $wires = '';
        foreach ([[1600, 80], [1600, 120]] as [$wx, $wy]) {
            $wires .= 'M'.$wx.' '.$wy.'Q1250 '.($wy + 260).' '.$vx.' '.($vy - 80);
        }
        $p->c->add('<path d="'.$wires.'" stroke="#171236" stroke-width="2" fill="none"/>');
        $p->vignette('#0f0b24', 0.45);
    }

    public function rooftopTanks(Painter $p): void
    {
        $p->sky([[0, '#2a2070'], [0.38, '#7356c6'], [0.62, '#f0a4c2'], [0.76, '#ffd2a8']]);
        $p->sun(1240, 720, 50);
        $p->streaks(14, 250, 640, '#ffd3e2', 0.4);
        $p->skyline(800, '#8f78d2', ['minH' => 40, 'maxH' => 260, 'lit' => 0.05, 'windowSize' => 3]);
        $p->haze(790, 100, '#ffc8d8', 0.4);

        $p->rect(0, 800, 1600, 200, $p->c->linear([[0, '#3a2c78'], [1, '#171236']], 0, 0, 0, 1));
        $p->rect(0, 790, 1600, 16, '#1d1645');

        foreach ([[360, 1.0], [640, 0.8]] as [$x, $k]) {
            $base = 800;
            $legTop = $base - 170 * $k;
            $tankW = 170 * $k;
            $tankH = 190 * $k;
            $legs = '';
            foreach ([-0.42, -0.14, 0.14, 0.42] as $u) {
                $legs .= Painter::box($x + $u * $tankW - 3, $legTop, 6 * $k, $base - $legTop);
            }
            $legs .= 'M'.Painter::n($x - 0.42 * $tankW).' '.Painter::n($legTop + 20).'L'.Painter::n($x + 0.42 * $tankW).' '.Painter::n($base - 10).'M'.Painter::n($x + 0.42 * $tankW).' '.Painter::n($legTop + 20).'L'.Painter::n($x - 0.42 * $tankW).' '.Painter::n($base - 10);
            $p->c->add('<path d="'.$legs.'" fill="#1d1645" stroke="#1d1645" stroke-width="3"/>');
            $p->rect($x - $tankW / 2 - 8, $legTop - 10, $tankW + 16, 12, '#1d1645');
            $p->rect($x - $tankW / 2, $legTop - 10 - $tankH, $tankW, $tankH, $p->c->linear([[0, '#2a2060'], [0.7, '#2a2060'], [0.92, '#c88ab8'], [1, '#2a2060']], 0, 0, 1, 0));
            $bands = '';
            foreach ([0.2, 0.45, 0.7] as $t) {
                $bands .= Painter::box($x - $tankW / 2, $legTop - 10 - $tankH * $t, $tankW, 4);
            }
            $p->path($bands, '#120e2c');
            $p->path(Painter::poly([[$x - $tankW / 2 - 6, $legTop - 10 - $tankH], [$x, $legTop - 10 - $tankH - 70 * $k], [$x + $tankW / 2 + 6, $legTop - 10 - $tankH]]), '#1d1645');
            $ladder = 'M'.Painter::n($x - $tankW / 2 + 20).' '.Painter::n($base).'V'.Painter::n($legTop - 10 - $tankH).'M'.Painter::n($x - $tankW / 2 + 36).' '.Painter::n($base).'V'.Painter::n($legTop - 10 - $tankH);
            for ($y = $base - 14; $y > $legTop - 10 - $tankH; $y -= 16) {
                $ladder .= 'M'.Painter::n($x - $tankW / 2 + 20).' '.Painter::n($y).'h16';
            }
            $p->c->add('<path d="'.$ladder.'" stroke="#120e2c" stroke-width="2.5" fill="none"/>');
        }

        $p->path(Painter::box(1000, 740, 150, 60).Painter::box(1170, 760, 110, 40).Painter::box(1360, 600, 6, 200).Painter::box(1340, 640, 46, 4).Painter::box(1346, 670, 34, 4), '#1d1645');
        $p->c->add('<circle cx="1075" cy="770" r="20" fill="none" stroke="#3a2c78" stroke-width="4"/>');

        $lights = 'M0 640Q400 760 800 660Q1200 760 1600 640';
        $p->c->add('<path d="'.$lights.'" stroke="#120e2c" stroke-width="1.5" fill="none"/>');
        $dots = '';
        for ($t = 0.03; $t < 1; $t += 0.045) {
            $seg = $t < 0.5 ? $t * 2 : ($t - 0.5) * 2;
            $x0 = $t < 0.5 ? 0 : 800;
            $y = (1 - $seg) ** 2 * ($t < 0.5 ? 640 : 660) + 2 * (1 - $seg) * $seg * 760 + $seg ** 2 * ($t < 0.5 ? 660 : 640);
            $dots .= '<circle cx="'.Painter::n($x0 + $seg * 800).'" cy="'.Painter::n($y + 6).'" r="4.5"/>';
        }
        $p->c->add('<g fill="#ffd590" filter="'.$p->c->blur('3').'">'.$dots.'</g><g fill="#fff0c8">'.$dots.'</g>');

        $p->path(Painter::box(0, 900, 1600, 14).Painter::box(0, 940, 1600, 60), '#120e2c');
        $rail = '';
        for ($x = 20; $x < 1600; $x += 60) {
            $rail .= Painter::box($x, 900, 6, 40);
        }
        $p->path($rail, '#120e2c');
    }

    public function lanternAlley(Painter $p): void
    {
        $vx = 600;
        $vy = 470;
        $z = 0.9;
        $sAt = fn (float $depth): float => 1 / (1 + $z * $depth);
        $pt = fn (float $x, float $y, float $depth): array => [$vx + ($x - $vx) * $sAt($depth), $vy + ($y - $vy) * $sAt($depth)];

        $p->rect(0, 0, 1200, 900, $p->c->linear([[0, '#2c2272'], [0.5, '#a77cd0'], [0.62, '#ffc8c0']], 0, 0, 0, 1));
        $p->glow($vx, $vy, 260, '#ffd8c8', 0.6);

        $far = 7.5;
        foreach ([[0, -60], [1200, 1260]] as $index => [$wallX, $outer]) {
            $p->path(Painter::poly([[$outer, -10], $pt($wallX, -40, $far), $pt($wallX, 900, $far), [$outer, 910]]), $index === 0 ? '#211a4e' : '#1b1544');
        }
        $p->path(Painter::poly([[-60, 910], $pt(0, 900, $far), $pt(1200, 900, $far), [1260, 910]]), $p->c->linear([[0, '#4a3a8e'], [1, '#161232']], 0, 0, 0, 1));

        $windows = '';
        $lit = '';
        for ($i = 0; $i < 8; $i++) {
            $d0 = 0.3 + $i * 0.85;
            foreach ([0, 1200] as $wallX) {
                foreach ([160, 400] as $wy) {
                    $quad = Painter::poly([$pt($wallX, $wy, $d0), $pt($wallX, $wy, $d0 + 0.4), $pt($wallX, $wy + 120, $d0 + 0.4), $pt($wallX, $wy + 120, $d0)]);
                    if (Painter::chance(0.45)) {
                        $lit .= $quad;
                    } else {
                        $windows .= $quad;
                    }
                }
            }
        }
        $p->path($windows, '#3a2e78');
        $p->path($lit, '#ffcf8a', 'opacity=".85"');

        foreach ([[0, 1.1, '#ff9fd0'], [1200, 2.2, '#b8a4f6'], [0, 3.6, '#ffd08a'], [1200, 4.8, '#ff9fd0']] as [$wallX, $depth, $color]) {
            [$sx, $sy] = $pt($wallX + ($wallX === 0 ? 30 : -30), 260, $depth);
            $s = $sAt($depth);
            Figures::neonSign($p, $wallX === 0 ? $sx : $sx - 60 * $s, $sy, 60 * $s, 220 * $s, $color);
        }

        for ($i = 0; $i < 6; $i++) {
            $depth = 0.4 + $i * 1.15;
            $s = $sAt($depth);
            [$ax, $ay] = $pt(0, 120, $depth);
            [$bx, $by] = $pt(1200, 120, $depth);
            $sag = 90 * $s;
            $p->c->add('<path d="M'.Painter::n($ax).' '.Painter::n($ay).'Q'.Painter::n(($ax + $bx) / 2).' '.Painter::n($ay + $sag * 2).' '.Painter::n($bx).' '.Painter::n($by).'" stroke="#120e2c" stroke-width="'.Painter::n(max(1, 2 * $s)).'" fill="none"/>');
            for ($k = 1; $k < 6; $k++) {
                $t = $k / 6;
                $lx = (1 - $t) ** 2 * $ax + 2 * (1 - $t) * $t * (($ax + $bx) / 2) + $t ** 2 * $bx;
                $ly = (1 - $t) ** 2 * $ay + 2 * (1 - $t) * $t * ($ay + $sag * 2) + $t ** 2 * $by;
                $p->glow($lx, $ly + 26 * $s, 50 * $s, '#ffb86b', 0.5);
                $p->ellipse($lx, $ly + 26 * $s, 16 * $s, 22 * $s, $k % 2 ? '#ffcf8a' : '#ff9a9a');
                $p->rect($lx - 9 * $s, $ly + 3 * $s, 18 * $s, 4 * $s, '#2a1f55');
            }
        }

        $p->group('filter="'.$p->c->blur('4 14').'" opacity=".45"', function () use ($p) {
            for ($i = 0; $i < 18; $i++) {
                $p->rect(Painter::rand(200, 1000), Painter::rand(600, 860), Painter::rand(10, 24), Painter::rand(40, 120), Painter::pick(['#ffcf8a', '#ff9fd0', '#b8a4f6']));
            }
        });
        $p->path(Painter::poly([[880, 860], [900, 830], [920, 838], [930, 826], [936, 840], [960, 846], [962, 864]]), '#120e2c');
        $p->vignette('#0e0a24', 0.55);
    }

    public function rainyWindow(Painter $p): void
    {
        $p->rect(0, 0, 1200, 900, $p->c->linear([[0, '#1a1446'], [1, '#33245e']], 0, 0, 0, 1));
        $p->group('filter="'.$p->c->blur('14').'"', function () use ($p) {
            for ($i = 0; $i < 46; $i++) {
                $p->circle(Painter::rand(0, 1200), Painter::rand(250, 760), Painter::rand(16, 60), Painter::pick(['#ffcf8a', '#ff9fd0', '#b8a4f6', '#8fa8ff', '#ffe2b8']), 'opacity="'.Painter::n(Painter::rand(0.25, 0.7)).'"');
            }
        });
        $rain = '';
        for ($i = 0; $i < 140; $i++) {
            $x = Painter::rand(-50, 1250);
            $y = Painter::rand(-50, 850);
            $len = Painter::rand(20, 70);
            $rain .= 'M'.Painter::n($x).' '.Painter::n($y).'l'.Painter::n(-$len * 0.12).' '.Painter::n($len);
        }
        $p->c->add('<path d="'.$rain.'" stroke="#d8ccff" stroke-width="1.2" opacity=".35"/>');

        $drops = '';
        $highlights = '';
        for ($i = 0; $i < 60; $i++) {
            $x = Painter::rand(40, 1160);
            $y = Painter::rand(40, 760);
            $r = Painter::rand(3, 9);
            $drops .= '<ellipse cx="'.Painter::n($x).'" cy="'.Painter::n($y).'" rx="'.Painter::n($r * 0.8).'" ry="'.Painter::n($r).'"/>';
            $highlights .= Painter::box($x - $r * 0.3, $y - $r * 0.6, $r * 0.35, $r * 0.35);
        }
        $p->c->add('<g fill="#1a1446" opacity=".5">'.$drops.'</g>');
        $p->path($highlights, '#f1ecff', 'opacity=".7"');

        $p->path('M0 0h1200v900H0zM40 40v740h540V40zM620 40v740h540V40z', '#120e28', 'fill-rule="evenodd"');
        $p->rect(0, 780, 1200, 120, '#1e1840');
        $p->rect(0, 780, 1200, 6, '#6a55b8', 'opacity=".5"');
        $p->path('M790 700h110v70a20 20 0 0 1-20 20h-70a20 20 0 0 1-20-20zM900 715a26 26 0 0 1 0 52v-12a14 14 0 0 0 0-28z', '#2c2260');
        $p->c->add('<path d="M820 690c-14-24 14-34 0-58M850 690c-14-24 14-34 0-58M878 690c-14-24 14-34 0-58" stroke="#d8ccff" stroke-width="3" fill="none" opacity=".4"/>');
        $p->glow(845, 720, 70, '#ffcf8a', 0.25);
        $p->path(Painter::box(240, 730, 220, 50).Painter::box(250, 712, 200, 18), '#2c2260');
    }

    public function shrineStairs(Painter $p): void
    {
        $p->sky([[0, '#1d1650'], [0.25, '#5a40b4'], [0.4, '#e0a0c6']], 0);
        $p->stars(60, 200, 0, '#ffffff', 2);
        $p->moon(860, 130, 34, '#f6f1ff', true, 0.45);

        $vx = 600;
        $top = 330;
        $bottom = 900;
        $steps = 30;
        $treads = '';
        $risers = '';
        for ($i = 0; $i < $steps; $i++) {
            $t0 = $i / $steps;
            $t1 = ($i + 1) / $steps;
            $y0 = $bottom - ($bottom - $top) * (1 - (1 - $t0) ** 1.6);
            $y1 = $bottom - ($bottom - $top) * (1 - (1 - $t1) ** 1.6);
            $w0 = 520 - 440 * $t0;
            $w1 = 520 - 440 * $t1;
            $ym = $y0 - ($y0 - $y1) * 0.45;
            $risers .= Painter::poly([[$vx - $w0, $y0], [$vx + $w0, $y0], [$vx + $w1, $ym], [$vx - $w1, $ym]]);
            $treads .= Painter::poly([[$vx - $w1, $ym], [$vx + $w1, $ym], [$vx + $w1, $y1], [$vx - $w1, $y1]]);
        }
        $p->path($risers, '#5a4a9c');
        $p->path($treads, '#2e2566');

        Figures::torii($p, $vx, $top + 4, 120, '#1a1236', '#ffb7a8');

        $pines = '';
        foreach ([[-1, 0], [1, 1200]] as [$side, $edge]) {
            for ($i = 0; $i < 14; $i++) {
                $x = $edge - $side * Painter::rand(0, 260 + $i * 6);
                $h = Painter::rand(260, 620);
                $base = Painter::rand(560, 920);
                $pines .= Painter::poly([[$x - $h * 0.2, $base], [$x, $base - $h], [$x + $h * 0.2, $base]]);
            }
        }
        $p->path($pines, '#140f30');

        for ($i = 0; $i < 7; $i++) {
            $t = $i / 7;
            $y = $bottom - ($bottom - $top) * (1 - (1 - $t) ** 1.6);
            $w = 520 - 440 * $t + 50 * (1 - $t);
            $s = 1 - 0.85 * $t;
            foreach ([-1, 1] as $side) {
                $x = $vx + $side * $w;
                $p->path(Painter::box($x - 10 * $s, $y - 80 * $s, 20 * $s, 80 * $s).Painter::box($x - 22 * $s, $y - 82 * $s, 44 * $s, 8 * $s).Painter::poly([[$x - 26 * $s, $y - 120 * $s], [$x, $y - 140 * $s], [$x + 26 * $s, $y - 120 * $s]]), '#1d1645');
                $p->glow($x, $y - 102 * $s, 60 * $s, '#ffc86b', 0.6);
                $p->rect($x - 14 * $s, $y - 116 * $s, 28 * $s, 30 * $s, '#ffdca0');
            }
        }
        $p->motes(40, 100, 300, 1100, 880, '#ffe0a8', 2, 0.7);
        $p->vignette('#0d0a22', 0.5);
    }

    public function forestSpirits(Painter $p): void
    {
        $p->rect(0, 0, 1200, 900, $p->c->linear([[0, '#2a2170'], [0.6, '#5a46a8'], [1, '#1a1440']], 0, 0, 0, 1));
        $p->glow(600, 380, 420, '#c9b8ff', 0.5);

        foreach ([[0.25, '#6a58b4', 18, 30], [0.5, '#3e3184', 30, 52], [0.8, '#221b52', 44, 90]] as [$depth, $color, $minW, $maxW]) {
            $trunks = '';
            for ($i = 0; $i < 10; $i++) {
                $x = Painter::rand(-40, 1240);
                if (abs($x - 600) < 120 * $depth) {
                    continue;
                }
                $w = Painter::rand($minW, $maxW);
                $trunks .= Painter::poly([[$x, -10], [$x + $w * 0.85, -10], [$x + $w, 910], [$x - $w * 0.15, 910]]);
            }
            $p->path($trunks, $color);
            $p->haze(700, 260, '#8c78d8', 0.25);
        }

        $p->path(Figures::smooth([[520, 520], [560, 620], [480, 740], [380, 910]]).'L'.substr(Figures::smooth([[820, 910], [720, 740], [640, 620], [680, 520]]), 1).'Z', '#7d68c6', 'opacity=".55"');
        $p->shaft([560, -10], [700, -10], [760, 900], [420, 900], '#e9ddff', 0.22);

        foreach ([[620, 600, 14], [430, 520, 9], [800, 470, 11], [300, 700, 7], [930, 640, 8], [700, 380, 6]] as [$x, $y, $r]) {
            $p->glow($x, $y, $r * 6, '#d8ccff', 0.7);
            $p->circle($x, $y, $r, '#ffffff');
        }

        $mush = '';
        foreach ([[340, 860], [370, 870], [860, 850], [890, 866]] as [$mx, $my]) {
            $mush .= 'M'.($mx - 12).' '.$my.'a12 9 0 0 1 24 0z'.Painter::box($mx - 3, $my, 6, 14);
        }
        $p->path($mush, '#f4a9c8');
        $p->glow(360, 860, 50, '#f4a9c8', 0.4);
        $p->glow(875, 856, 50, '#f4a9c8', 0.4);
        $p->motes(50, 0, 200, 1200, 880, '#efe6ff', 1.6, 0.6);
        $p->vignette('#0d0a24', 0.6);
    }
}
