<?php

namespace App\Console\Commands;

use App\Console\Commands\Artwork\Canvas;
use App\Console\Commands\Artwork\Landscapes;
use App\Console\Commands\Artwork\Painter;
use App\Console\Commands\Artwork\Places;
use App\Console\Commands\Artwork\Portraits;
use App\Console\Commands\Artwork\Studio;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('demoverse:generate-artwork {--only= : Only generate files whose name contains this text}')]
#[Description('Generate the original SVG demo artwork, avatars and profile covers in public/images')]
class GenerateArtwork extends Command
{
    /**
     * Largest allowed size of a generated file, in bytes.
     */
    public const MAX_BYTES = 60 * 1024;

    /**
     * Artwork scenes: file name => [title, width, height, painter class, method].
     *
     * @var array<string, array{0: string, 1: int, 2: int, 3: class-string, 4: string}>
     */
    public const SCENES = [
        'city-dusk-reflections' => ['City Skyline at Dusk', 1600, 1000, Landscapes::class, 'cityDusk'],
        'quiet-room-window' => ['Quiet Room with a Big Window', 1600, 1000, Places::class, 'quietRoom'],
        'clouds-power-lines' => ['Cumulus and Power Lines', 1600, 1000, Landscapes::class, 'cloudsPowerLines'],
        'torii-sunset-sea' => ['Torii Gate in the Sea at Sunset', 1600, 1000, Landscapes::class, 'toriiSunset'],
        'empty-warehouse-light' => ['Empty Warehouse, Light Shafts', 1600, 1000, Places::class, 'emptyWarehouse'],
        'neon-city-night' => ['Neon City at Night', 1600, 1000, Places::class, 'neonCity'],
        'overgrown-ruins' => ['Overgrown Ruins', 1600, 1000, Landscapes::class, 'overgrownRuins'],
        'scarf-silhouette' => ['Wind and a Red Scarf', 1200, 900, Studio::class, 'scarfSilhouette'],
        'lowpoly-plinth' => ['Low-Poly Shapes on a Plinth', 1200, 900, Studio::class, 'lowPolyPlinth'],
        'game-hud-mockup' => ['Game HUD Mockup', 1600, 1000, Studio::class, 'gameHud'],
        'mountains-moon' => ['Mountains under the Moon', 1600, 1000, Landscapes::class, 'mountainsMoon'],
        'train-platform-dusk' => ['Train Platform at Dusk', 1600, 1000, Places::class, 'trainPlatform'],
        'rooftop-water-tanks' => ['Rooftop Water Tanks', 1600, 1000, Places::class, 'rooftopTanks'],
        'lantern-alley' => ['Lantern Alley', 1200, 900, Places::class, 'lanternAlley'],
        'firefly-lake' => ['Firefly Lake', 1600, 1000, Landscapes::class, 'fireflyLake'],
        'floating-islands' => ['Floating Islands', 1600, 1000, Landscapes::class, 'floatingIslands'],
        'pixel-castle' => ['Pixel Castle at Night', 1200, 900, Studio::class, 'pixelCastle'],
        'storyboard-sheet' => ['Storyboard Sheet', 1600, 1000, Studio::class, 'storyboard'],
        'sakura-hill' => ['Sakura Hill', 1600, 1000, Landscapes::class, 'sakuraHill'],
        'lighthouse-cliff' => ['Lighthouse on the Cliff', 1600, 1000, Landscapes::class, 'lighthouseCliff'],
        'desert-twin-moons' => ['Desert of Twin Moons', 1600, 1000, Landscapes::class, 'desertMoons'],
        'river-bridge-dusk' => ['River Bridge at Dusk', 1600, 1000, Landscapes::class, 'riverBridge'],
        'ringed-planet' => ['Ringed Planet', 1600, 1000, Landscapes::class, 'planetRings'],
        'character-turnaround' => ['Character Turnaround', 1600, 1000, Studio::class, 'characterTurnaround'],
        'rainy-window' => ['Rainy Window', 1200, 900, Places::class, 'rainyWindow'],
        'shrine-stairs' => ['Shrine Stairs at Dusk', 1200, 900, Places::class, 'shrineStairs'],
        'harbor-cranes' => ['Harbor Cranes at Sunset', 1600, 1000, Landscapes::class, 'harborCranes'],
        'ui-kit-board' => ['UI Kit Board', 1600, 1000, Studio::class, 'uiKit'],
        'forest-spirits' => ['Forest Spirits', 1200, 900, Places::class, 'forestSpirits'],
        'dawn-skyline-hill' => ['Dawn over the City', 1600, 1000, Landscapes::class, 'dawnSkyline'],
    ];

    public const AVATAR_COUNT = 12;

    public const COVER_COUNT = 8;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $only = (string) $this->option('only');
        $rows = [];
        $oversized = 0;

        foreach (self::SCENES as $name => [$title, $width, $height, $class, $method]) {
            $rows[] = $this->generate("artwork/$name.svg", $only, $title, $width, $height, function (Painter $painter) use ($class, $method) {
                (new $class)->{$method}($painter);
            });
        }

        for ($i = 1; $i <= self::AVATAR_COUNT; $i++) {
            $rows[] = $this->generate(sprintf('avatars/avatar-%02d.svg', $i), $only, "Abstract avatar portrait $i", 512, 512, function (Painter $painter) use ($i) {
                (new Portraits)->avatar($painter, $i - 1);
            });
        }

        for ($i = 1; $i <= self::COVER_COUNT; $i++) {
            $rows[] = $this->generate(sprintf('covers/cover-%02d.svg', $i), $only, "Abstract profile cover $i", 1600, 400, function (Painter $painter) use ($i) {
                (new Portraits)->cover($painter, $i - 1);
            });
        }

        $rows = array_values(array_filter($rows));

        foreach ($rows as $row) {
            $oversized += $row[2] === 'too large' ? 1 : 0;
        }

        File::ensureDirectoryExists(public_path('images/artwork'));
        File::put(public_path('images/artwork/LICENSE.txt'), $this->license());

        $this->table(['File', 'Size', 'Status'], $rows);

        if ($oversized > 0) {
            $this->error("$oversized file(s) exceed ".(self::MAX_BYTES / 1024).' KB.');

            return self::FAILURE;
        }

        $this->info(count($rows).' files written to public/images.');

        return self::SUCCESS;
    }

    /**
     * Render one file with a deterministic random seed derived from its name.
     *
     * @return array{0: string, 1: string, 2: string}|null
     */
    private function generate(string $relativePath, string $only, string $title, int $width, int $height, callable $draw): ?array
    {
        if ($only !== '' && ! str_contains($relativePath, $only)) {
            return null;
        }

        mt_srand(crc32($relativePath));

        $canvas = new Canvas($width, $height, $title, substr(md5($relativePath), 0, 3));
        $draw(new Painter($canvas));
        $svg = $canvas->render();

        $path = public_path('images/'.$relativePath);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $svg);

        $bytes = strlen($svg);

        return [$relativePath, number_format($bytes / 1024, 1).' KB', $bytes > self::MAX_BYTES ? 'too large' : 'ok'];
    }

    private function license(): string
    {
        return <<<'TXT'
        DEMOVERSE demo artwork
        =======================

        Every image in public/images/artwork, public/images/avatars and public/images/covers is an
        original work created for this project. The files are generated procedurally and
        deterministically by `php artisan demoverse:generate-artwork`
        (app/Console/Commands/GenerateArtwork.php and app/Console/Commands/Artwork/*).

        No third-party artwork, stock imagery, photographs, fonts or traced material were used.
        Any resemblance to existing artwork is coincidental.

        These images are licensed together with, and under the same terms as, this project's
        source code. They are demonstration content for seeded demo accounts (users.is_demo = true)
        and may be regenerated at any time.

        TXT;
    }
}
