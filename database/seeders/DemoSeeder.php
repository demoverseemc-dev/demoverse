<?php

namespace Database\Seeders;

use App\Enums\CollaborationRequestStatus;
use App\Enums\CommissionRequestStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Models\ActivityEvent;
use App\Models\Category;
use App\Models\CollaborationRequest;
use App\Models\CommissionOffering;
use App\Models\CommissionRequest;
use App\Models\Conversation;
use App\Models\CreativeRole;
use App\Models\Message;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use App\Notifications\CollaborationRequested;
use App\Notifications\CommissionRequested;
use App\Notifications\NewFollower;
use App\Notifications\NewMessage;
use App\Notifications\PlatformNotification;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/**
 * Clearly-marked demonstration content (users.is_demo = true) for local development and tests.
 *
 * The seeder is additive and idempotent: every record is looked up by a stable key (demo email,
 * username, owner + title, pair of users…) before it is created, so running it again never
 * duplicates anything, and it never modifies or deletes accounts that are not demo accounts.
 * All artwork it references is the original SVG art in public/images (see LICENSE.txt there).
 */
class DemoSeeder extends Seeder
{
    /**
     * Demo identities keyed by username. All demo accounts use the password "password".
     *
     * @var array<string, array<string, mixed>>
     */
    public const USERS = [
        'demo_artist' => [
            'name' => 'Noa Vale',
            'email' => 'artist@demoverse.test',
            'roles' => ['animator', 'illustrator', 'game_developer'],
            'headline' => '2D animator & indie game dev drawing dusk skies and quiet cities',
            'bio' => 'Animator and illustrator who also codes small games. I love lavender evenings, train platforms and rooms with big windows. Open for collaborations and a few commissions each month.',
            'about' => "I started out drawing backgrounds for student films and slowly fell into animation and game development. These days I split my time between a short film about a lantern keeper and a cosy exploration game built in Godot.\n\nI am happiest working in small teams where everyone can touch the story. If you are a programmer who likes moody, slow games, say hello!",
            'location' => 'Lisbon, Portugal',
            'skills' => ['Animation', '2D Animation', 'Storyboarding', 'Illustration', 'Background Art', 'Godot'],
            'social' => ['artstation' => 'https://www.artstation.com/demo-noavale', 'x' => 'https://x.com/demo_noavale', 'youtube' => 'https://www.youtube.com/@demo-noavale'],
            'commission' => 'open',
            'collaboration' => 'open',
            'avatar' => 'avatar-01',
            'cover' => 'cover-01',
            'public_email' => 'noa.studio@demoverse.test',
            'joined' => 120,
        ],
        'demo_client' => [
            'name' => 'Dana Whitfield',
            'email' => 'client@demoverse.test',
            'roles' => ['other'],
            'headline' => 'Producer at a tiny indie studio, commissioning key art and animation',
            'bio' => 'Producer and occasional writer. I commission key art, trailers and UI for small games and love helping artists ship.',
            'about' => 'I run production for a three-person studio making narrative games. I am usually looking for illustrators and animators for short, well-scoped commissions with clear briefs and fair timelines.',
            'location' => 'Manchester, United Kingdom',
            'skills' => ['Writing', 'Game Design'],
            'social' => [],
            'commission' => 'closed',
            'collaboration' => 'closed',
            'avatar' => 'avatar-12',
            'cover' => 'cover-08',
            'joined' => 90,
        ],
        'mira_okafor' => [
            'name' => 'Mira Okafor',
            'email' => 'mira.okafor@demoverse.test',
            'roles' => ['ui_ux_designer', 'illustrator'],
            'verified' => true,
            'headline' => 'Game UI designer & illustrator — interfaces that feel like part of the world',
            'bio' => 'UI/UX designer for games and creative tools. I design HUDs, menus and design systems, and illustrate the icons that live inside them.',
            'about' => "Seven years designing interfaces, the last four for games. I care about readable HUDs, accessible colour and menus that feel like they belong to the world they sit in.\n\nCurrently building an open UI kit for creator dashboards.",
            'location' => 'Lagos, Nigeria',
            'skills' => ['UI/UX Design', 'Illustration', 'Game Design', 'Motion Graphics'],
            'social' => ['artstation' => 'https://www.artstation.com/demo-miraokafor', 'instagram' => 'https://www.instagram.com/demo.miraokafor'],
            'commission' => 'waitlist',
            'collaboration' => 'open',
            'avatar' => 'avatar-02',
            'cover' => 'cover-02',
            'public_email' => 'hello.mira@demoverse.test',
            'joined' => 200,
        ],
        'kenji_aldana' => [
            'name' => 'Kenji Aldana',
            'email' => 'kenji.aldana@demoverse.test',
            'roles' => ['3d_artist', 'game_developer'],
            'headline' => '3D environment artist building low-poly worlds in Blender and Unreal',
            'bio' => 'Environment and prop artist. Low-poly, stylised, readable. I also script small tools in Unreal to make level dressing faster.',
            'about' => 'I make stylised 3D environments and props, mostly for indie games. My favourite part of the job is lighting a scene until it suddenly feels like a place.',
            'location' => 'Mexico City, Mexico',
            'skills' => ['Blender', 'ZBrush', 'Unreal Engine', 'Texturing', '3D Modeling', 'Level Design'],
            'social' => ['artstation' => 'https://www.artstation.com/demo-kenjialdana', 'github' => 'https://github.com/demo-kenjialdana'],
            'commission' => 'closed',
            'collaboration' => 'open',
            'avatar' => 'avatar-03',
            'cover' => 'cover-03',
            'joined' => 75,
        ],
        'sora_lindqvist' => [
            'name' => 'Sora Lindqvist',
            'email' => 'sora.lindqvist@demoverse.test',
            'roles' => ['2d_artist', 'illustrator'],
            'headline' => 'Background & concept artist — cities, weather and light',
            'bio' => 'Background painter and concept artist. Neon streets, rainy windows and big skies. Open for background commissions.',
            'about' => 'I paint backgrounds and environment concepts for animation and games. I grew up somewhere with very long evenings, which probably explains the colour palettes.',
            'location' => 'Stockholm, Sweden',
            'skills' => ['Background Art', 'Concept Art', 'Illustration', 'Pixel Art'],
            'social' => ['artstation' => 'https://www.artstation.com/demo-soralindqvist', 'x' => 'https://x.com/demo_soralindqvist'],
            'commission' => 'open',
            'collaboration' => 'open',
            'avatar' => 'avatar-04',
            'cover' => 'cover-04',
            'joined' => 60,
        ],
        'tomas_reyes' => [
            'name' => 'Tomás Reyes',
            'email' => 'tomas.reyes@demoverse.test',
            'roles' => ['game_developer'],
            'headline' => 'Gameplay programmer prototyping small, strange games in Unity',
            'bio' => 'Gameplay programmer. I prototype fast, cut scope early and love working with artists who want to see their work move.',
            'about' => 'Unity and C# for nine years. I care about game feel, tight controls and finishing things. Always looking for a 2D artist for the next prototype.',
            'location' => 'Buenos Aires, Argentina',
            'skills' => ['Unity', 'C#', 'Game Design', 'Level Design'],
            'social' => ['github' => 'https://github.com/demo-tomasreyes', 'discord' => 'https://discord.gg/demo-tomasreyes'],
            'commission' => 'closed',
            'collaboration' => 'open',
            'avatar' => 'avatar-05',
            'cover' => 'cover-05',
            'joined' => 45,
        ],
        'ayla_demir' => [
            'name' => 'Ayla Demir',
            'email' => 'ayla.demir@demoverse.test',
            'roles' => ['animator'],
            'headline' => '2D character animator — acting, timing and a little bit of sakuga',
            'bio' => 'Character animator for shorts and game cutscenes. Expressive acting, snappy timing, and effects when the shot calls for it.',
            'about' => 'I animate characters by hand, frame by frame, and occasionally sneak effects animation into shots that did not ask for it. I also run a monthly storyboard jam.',
            'location' => 'Istanbul, Türkiye',
            'skills' => ['2D Animation', 'Animation', 'Character Design', 'Storyboarding', 'VFX'],
            'social' => ['youtube' => 'https://www.youtube.com/@demo-ayla-demir', 'instagram' => 'https://www.instagram.com/demo.ayla.demir'],
            'commission' => 'waitlist',
            'collaboration' => 'open',
            'avatar' => 'avatar-06',
            'cover' => 'cover-06',
            'joined' => 150,
        ],
        'june_park' => [
            'name' => 'June Park',
            'email' => 'june.park@demoverse.test',
            'roles' => ['3d_artist', 'animator'],
            'headline' => '3D animator and rigger — characters that move like they mean it',
            'bio' => 'Rigger and 3D animator. I build clean, animator-friendly rigs and test them with short motion studies.',
            'about' => 'Rigging is my favourite puzzle. I build rigs in Blender, write small helper scripts and animate short loops to stress-test them.',
            'location' => 'Seoul, South Korea',
            'skills' => ['Blender', 'Rigging', 'Animation', 'VFX', 'Motion Graphics'],
            'social' => ['artstation' => 'https://www.artstation.com/demo-junepark', 'github' => 'https://github.com/demo-junepark'],
            'commission' => 'open',
            'collaboration' => 'closed',
            'avatar' => 'avatar-07',
            'cover' => 'cover-07',
            'joined' => 30,
        ],
        'priya_nair' => [
            'name' => 'Priya Nair',
            'email' => 'priya.nair@demoverse.test',
            'roles' => ['illustrator', '2d_artist'],
            'headline' => 'Character illustrator — silhouettes first, details later',
            'bio' => 'Character designer and illustrator. Strong silhouettes, flowing fabric and a lot of wind. Commissions open for character sheets.',
            'about' => 'I design characters for games and comics. My process always starts with silhouettes and turnarounds before any colour happens.',
            'location' => 'Bengaluru, India',
            'skills' => ['Character Design', 'Illustration', 'Concept Art'],
            'social' => ['artstation' => 'https://www.artstation.com/demo-priyanair', 'instagram' => 'https://www.instagram.com/demo.priyanair'],
            'commission' => 'open',
            'collaboration' => 'open',
            'avatar' => 'avatar-08',
            'cover' => 'cover-01',
            'joined' => 100,
        ],
        'eli_marchetti' => [
            'name' => 'Eli Marchetti',
            'email' => 'eli.marchetti@demoverse.test',
            'roles' => ['game_developer', 'ui_ux_designer'],
            'headline' => 'Godot developer who designs the menus too',
            'bio' => 'Game developer working in Godot and C#. I build UI systems, menus and tools, and design them while I am at it.',
            'about' => 'Programmer first, designer second. I like the space where gameplay code meets interface design: inventories, dialogue systems and HUDs.',
            'location' => 'Milan, Italy',
            'skills' => ['Godot', 'C#', 'UI/UX Design', 'Game Design'],
            'social' => ['github' => 'https://github.com/demo-elimarchetti'],
            'commission' => 'closed',
            'collaboration' => 'open',
            'avatar' => 'avatar-09',
            'cover' => 'cover-02',
            'joined' => 20,
        ],
        'hana_wells' => [
            'name' => 'Hana Wells',
            'email' => 'hana.wells@demoverse.test',
            'roles' => ['2d_artist', 'animator'],
            'headline' => 'Pixel artist & 2D animator — tilesets, sprites and tiny worlds',
            'bio' => 'Pixel artist and sprite animator. Tilesets, characters and cosy little worlds for indie games.',
            'about' => 'I have been making pixel art for games since I was a teenager. I love limited palettes, readable sprites and animating idle loops nobody notices.',
            'location' => 'Vancouver, Canada',
            'skills' => ['Pixel Art', '2D Animation', 'Background Art'],
            'social' => ['x' => 'https://x.com/demo_hanawells', 'discord' => 'https://discord.gg/demo-hanawells'],
            'commission' => 'open',
            'collaboration' => 'open',
            'avatar' => 'avatar-10',
            'cover' => 'cover-03',
            'joined' => 55,
        ],
        'oskar_brandt' => [
            'name' => 'Oskar Brandt',
            'email' => 'oskar.brandt@demoverse.test',
            'roles' => ['game_developer', 'other'],
            'headline' => 'Sound designer and narrative writer for small games',
            'bio' => 'Sound designer and writer. Footsteps, rain, quiet rooms, and the words characters say in them.',
            'about' => 'I write and do audio for narrative games. I like projects where sound and story are planned together from day one.',
            'location' => 'Berlin, Germany',
            'skills' => ['Sound Design', 'Writing', 'Game Design'],
            'social' => ['youtube' => 'https://www.youtube.com/@demo-oskarbrandt'],
            'commission' => 'closed',
            'collaboration' => 'open',
            'avatar' => 'avatar-11',
            'cover' => 'cover-05',
            'joined' => 80,
        ],
    ];

    /**
     * Portfolio items per artist: [artwork file, title, category slug, description, days ago].
     *
     * @var array<string, array<int, array{0: string, 1: string, 2: string, 3: string, 4: int}>>
     */
    public const PORTFOLIO = [
        'demo_artist' => [
            ['city-dusk-reflections', 'City at Dusk', 'illustration', 'Background study for the opening shot of my short film: the moment the city lights switch on.', 6],
            ['quiet-room-window', 'Quiet Room', 'illustration', 'The lantern keeper\'s room. I wanted the window to do all the talking.', 14],
            ['clouds-power-lines', 'Cumulus Afternoon', 'illustration', 'Cloud and power-line study, painted while waiting for a render.', 25],
            ['torii-sunset-sea', 'Gate in the Sea', 'illustration', 'Colour key for the film\'s final sequence.', 40],
            ['train-platform-dusk', 'Last Train', 'animation', 'Layout for a 12-second platform shot with a slow push-in.', 52],
            ['rooftop-water-tanks', 'Rooftop Tanks', 'animation', 'Background for a rooftop loop: string lights flicker on frame 18.', 70],
            ['storyboard-sheet', 'Lanterns — Storyboard Pass', 'animation', 'Rough boards for sequence 3 of the short film.', 9],
        ],
        'mira_okafor' => [
            ['ui-kit-board', 'Creator Dashboard UI Kit', 'ui-ux-design', 'Components from my open UI kit: cards, toggles, buttons and a type scale.', 4],
            ['game-hud-mockup', 'Lantern Keeper HUD', 'ui-ux-design', 'HUD exploration: health, minimap, quest tracker and hotbar.', 18],
            ['scarf-silhouette', 'Wind', 'illustration', 'Personal piece about the moment before a jump.', 33],
            ['dawn-skyline-hill', 'Morning Bench', 'illustration', 'Splash art for a menu screen: the city waking up.', 60],
        ],
        'kenji_aldana' => [
            ['lowpoly-plinth', 'Low-Poly Study No. 4', '3d-art', 'Flat-shaded solids, one key light and a pink rim light.', 3],
            ['empty-warehouse-light', 'Empty Warehouse', '3d-art', 'Blockout and lighting pass for a stealth level.', 12],
            ['harbor-cranes', 'Harbor at Sunset', '3d-art', 'Environment concept for a container port level.', 29],
            ['floating-islands', 'Sky Islands', '3d-art', 'Low-poly island kit, rendered for a pitch.', 47],
            ['overgrown-ruins', 'Overgrown Ruins', 'game-development', 'Environment for an indie action-adventure prototype.', 66],
        ],
        'sora_lindqvist' => [
            ['neon-city-night', 'Neon District', 'illustration', 'Concept for a night market district — signs are abstract glyphs.', 5],
            ['rainy-window', 'Rain on Glass', 'illustration', 'Bokeh and rain study for an interior scene.', 16],
            ['lantern-alley', 'Lantern Alley', 'illustration', 'Background for a festival scene, viewed from the alley entrance.', 31],
            ['river-bridge-dusk', 'River Bridge', 'illustration', 'Establishing shot of a city river at dusk.', 44],
            ['mountains-moon', 'Moonlit Range', 'illustration', 'Layered mountains with atmospheric haze between every layer.', 58],
            ['city-dusk-reflections', 'Harbour Lights', 'illustration', 'Reflections study — still water, warm windows.', 80],
        ],
        'tomas_reyes' => [
            ['game-hud-mockup', 'Prototype HUD Pass', 'game-development', 'Programmer-art HUD that Mira later turned into something beautiful.', 10],
            ['pixel-castle', 'Castle Jam Entry', 'game-development', 'Our 48-hour jam game. Art by Hana, code by me.', 36],
            ['overgrown-ruins', 'Ruins — Level 2 Layout', 'game-development', 'Level layout for the ruins area of our prototype.', 50],
            ['floating-islands', 'Island Hopper Prototype', 'game-development', 'A movement prototype about jumping between sky islands.', 75],
        ],
        'ayla_demir' => [
            ['scarf-silhouette', 'Scarf Animation Key', 'animation', 'Key pose from a 3-second wind cycle.', 7],
            ['storyboard-sheet', 'Storyboard Jam #12', 'animation', 'Boards from this month\'s jam prompt: "lanterns".', 20],
            ['character-turnaround', 'Wren — Turnaround', 'animation', 'Model sheet for the lead character of a short.', 38],
            ['shrine-stairs', 'Shrine Stairs', 'animation', 'Layout for a slow tilt-up shot.', 55],
            ['sakura-hill', 'Under the Tree', 'animation', 'Background for a quiet dialogue scene.', 90],
        ],
        'june_park' => [
            ['character-turnaround', 'Rig Test Turnaround', '3d-art', 'Reference turnaround used to build a stylised character rig.', 8],
            ['lowpoly-plinth', 'Shading Test', '3d-art', 'Flat shading and rim light test for a rig preview scene.', 22],
            ['forest-spirits', 'Forest Spirits Motion Test', 'animation', 'Key frame from a looping motion test of floating spirits.', 41],
            ['ringed-planet', 'Ringed Planet', '3d-art', 'Space backdrop for an animated title card.', 64],
        ],
        'priya_nair' => [
            ['character-turnaround', 'Character Sheet — Wren', 'illustration', 'Front, 3/4, side and back views with palette swatches.', 2],
            ['scarf-silhouette', 'Silhouette First', 'illustration', 'Readable silhouette study before colour.', 15],
            ['sakura-hill', 'Spring Hill', 'illustration', 'Key art for a slice-of-life comic.', 34],
            ['desert-twin-moons', 'Caravan of Two Moons', 'illustration', 'Cover concept for a fantasy novella.', 61],
            ['lighthouse-cliff', 'The Keeper', 'illustration', 'Story illustration: a lighthouse keeper\'s last night shift.', 85],
        ],
        'eli_marchetti' => [
            ['ui-kit-board', 'Settings Screen Components', 'ui-ux-design', 'Component set for an in-game settings screen.', 11],
            ['game-hud-mockup', 'Dialogue & Quest UI', 'game-development', 'Dialogue box and quest tracker, built in Godot.', 27],
            ['pixel-castle', 'Pixel Font Test Scene', 'game-development', 'Testing UI legibility on top of pixel art.', 49],
            ['empty-warehouse-light', 'Lighting Debug View', 'game-development', 'Reference shot from a lighting tool I wrote.', 70],
        ],
        'hana_wells' => [
            ['pixel-castle', 'Pixel Castle', 'game-development', 'Night tileset showcase — 10px cells, limited palette.', 1],
            ['forest-spirits', 'Spirit Forest', 'illustration', 'Mood piece for a cosy exploration game.', 19],
            ['lantern-alley', 'Festival Alley', 'animation', 'Background for a lantern sprite animation loop.', 37],
            ['firefly-lake', 'Firefly Lake', 'illustration', 'Night scene with blurred firefly glows.', 53],
            ['floating-islands', 'Island Tiles', 'game-development', 'Concept used to design floating island tiles.', 72],
        ],
        'oskar_brandt' => [
            ['firefly-lake', 'Lake at Night — Ambience', 'game-development', 'Key art for an ambience pack: water, reeds and insects.', 13],
            ['rainy-window', 'Rain Study (Audio Cover)', 'game-development', 'Cover for my rain-on-glass sound library.', 28],
            ['lighthouse-cliff', 'Tidebound Pitch Art', 'game-development', 'Pitch image for Tidebound, a narrative puzzle game.', 46],
            ['train-platform-dusk', 'Platform Announcements', 'game-development', 'Cover art for a train station soundscape.', 67],
        ],
    ];

    /**
     * Projects keyed by title. Members are [username, title, can_edit, days ago];
     * requests are [username, desired role, message, status, days ago].
     *
     * @var array<string, array<string, mixed>>
     */
    public const PROJECTS = [
        '2D Animated Short Film' => [
            'owner' => 'demo_artist', 'category' => 'animation', 'featured' => true,
            'summary' => 'Looking for a Game Developer to build an interactive companion piece.',
            'description' => "A seven-minute hand-drawn short about a lantern keeper in a city that forgot how to switch its lights on. The animation is 60% done.\n\nWe want to release a small interactive companion piece alongside the film and are looking for a game developer (Godot or Unity) to build it with us.",
            'cover' => 'city-dusk-reflections', 'max' => 5, 'stage' => 'in_production', 'progress' => 60,
            'status' => 'published', 'visibility' => 'public', 'collaboration' => 'open', 'published' => 30,
            'skills' => ['2D Animation', 'Storyboarding', 'Godot', 'Unity', 'Sound Design'],
            'links' => [['label' => 'Animatic', 'url' => 'https://www.youtube.com/@demo-noavale']],
            'members' => [['ayla_demir', '2D Animator', true, 25], ['oskar_brandt', 'Sound Designer', false, 18]],
            'requests' => [
                ['tomas_reyes', 'Game Developer', 'Hi Noa! I have shipped two small Unity games and would love to build the companion piece. Happy to start with a one-week prototype.', 'pending', 2],
                ['eli_marchetti', 'Gameplay Programmer', 'Godot developer here, I also design UI. The lantern mechanic idea sounds lovely.', 'pending', 1],
                ['hana_wells', 'Background Artist', 'I would love to help with backgrounds if you need an extra pair of hands.', 'rejected', 12],
            ],
        ],
        'Indie Game Prototype' => [
            'owner' => 'tomas_reyes', 'category' => 'game-development', 'featured' => true,
            'summary' => 'Seeking a 2D Artist for a two-month platformer prototype.',
            'description' => "A short, atmospheric platformer set in overgrown ruins. The movement prototype is done and feels good; now it needs a visual identity.\n\nLooking for a 2D artist for environment tiles and a main character sprite. Two months, remote, flexible hours.",
            'cover' => 'overgrown-ruins', 'max' => 3, 'stage' => 'concept', 'progress' => 20,
            'status' => 'published', 'visibility' => 'public', 'collaboration' => 'open', 'published' => 14,
            'skills' => ['Pixel Art', 'Background Art', 'Character Design', 'Unity'],
            'links' => [['label' => 'Prototype devlog', 'url' => 'https://github.com/demo-tomasreyes']],
            'members' => [],
            'requests' => [
                ['sora_lindqvist', '2D Artist', 'Ruins and weather are my favourite things to paint. I can share a few tile tests this week.', 'pending', 3],
                ['june_park', '3D Artist', 'Would a 2.5D look be interesting? I could model the ruins.', 'rejected', 9],
            ],
        ],
        'Character Illustration' => [
            'owner' => 'priya_nair', 'category' => 'illustration', 'featured' => true,
            'summary' => 'Open collaboration on a character art book — all styles welcome.',
            'description' => "An open, community art book of original characters drawn in wind and motion. Each contributor designs one character and draws a full-page illustration.\n\nOpen to illustrators and 2D artists of every level.",
            'cover' => 'scarf-silhouette', 'max' => 8, 'stage' => 'in_production', 'progress' => 35,
            'status' => 'published', 'visibility' => 'public', 'collaboration' => 'open', 'published' => 21,
            'skills' => ['Illustration', 'Character Design', 'Concept Art'],
            'links' => [],
            'members' => [['mira_okafor', 'Illustrator', false, 16]],
            'requests' => [['mira_okafor', 'Illustrator', 'Count me in — I have a character who has been waiting for a page like this.', 'accepted', 17]],
        ],
        'Lantern Keeper — Vertical Slice' => [
            'owner' => 'demo_artist', 'category' => 'game-development',
            'summary' => 'A cosy exploration game about relighting a city, one lantern at a time.',
            'description' => 'A 20-minute vertical slice of an exploration game set in the world of the short film. Built in Godot with hand-drawn backgrounds and simple 3D lighting.',
            'cover' => 'lantern-alley', 'max' => 4, 'stage' => 'in_production', 'progress' => 45,
            'status' => 'published', 'visibility' => 'public', 'collaboration' => 'open', 'published' => 50,
            'skills' => ['Godot', 'Background Art', 'Pixel Art', '3D Modeling'],
            'links' => [['label' => 'Design doc', 'url' => 'https://noavale.example/lantern-keeper']],
            'members' => [['kenji_aldana', '3D Environment Artist', false, 40], ['eli_marchetti', 'Programmer', true, 35]],
            'requests' => [['hana_wells', 'Pixel Artist', 'I would love to make the lantern sprites and their idle animation!', 'pending', 1]],
        ],
        'Rooftop Lo-fi Loop' => [
            'owner' => 'demo_artist', 'category' => 'animation',
            'summary' => 'A 30-second looping rooftop animation for a music channel.',
            'description' => 'Personal loop: rooftop water tanks, string lights and a slow sunset. Still planning the layers.',
            'cover' => 'rooftop-water-tanks', 'max' => 2, 'stage' => 'concept', 'progress' => 10,
            'status' => 'draft', 'visibility' => 'private', 'collaboration' => 'closed',
            'skills' => ['2D Animation', 'Background Art'],
            'members' => [], 'requests' => [],
        ],
        'Pixel Castle Tileset' => [
            'owner' => 'hana_wells', 'category' => 'game-development',
            'summary' => 'A free night-time castle tileset with animated torches.',
            'description' => 'A complete 10px tileset with castle walls, towers, roofs, trees and animated windows. Released for game jams.',
            'cover' => 'pixel-castle', 'max' => 2, 'stage' => 'completed', 'progress' => 100,
            'status' => 'published', 'visibility' => 'public', 'collaboration' => 'closed', 'published' => 70,
            'skills' => ['Pixel Art', '2D Animation'],
            'members' => [['tomas_reyes', 'Playtester', false, 65]], 'requests' => [],
        ],
        'Low-Poly Prop Pack' => [
            'owner' => 'kenji_aldana', 'category' => '3d-art',
            'summary' => '120 stylised low-poly props for indie environments.',
            'description' => 'Crates, lanterns, ruins, plants and rocks — flat-shaded, game-ready and consistent in scale. Looking for a texture artist for the hand-painted variant.',
            'cover' => 'lowpoly-plinth', 'max' => 3, 'stage' => 'in_production', 'progress' => 70,
            'status' => 'published', 'visibility' => 'public', 'collaboration' => 'open', 'published' => 26,
            'skills' => ['Blender', 'Texturing', '3D Modeling'],
            'links' => [['label' => 'Preview renders', 'url' => 'https://www.artstation.com/demo-kenjialdana']],
            'members' => [], 'requests' => [],
        ],
        'Blender Rigging Toolkit' => [
            'owner' => 'june_park', 'category' => '3d-art',
            'summary' => 'Open-source helper scripts for stylised character rigs.',
            'description' => 'A small set of Blender scripts for building and testing stylised rigs: auto-twist bones, squash-and-stretch controls and a pose library.',
            'cover' => 'character-turnaround', 'max' => 3, 'stage' => 'in_production', 'progress' => 55,
            'status' => 'published', 'visibility' => 'unlisted', 'collaboration' => 'closed', 'published' => 19,
            'skills' => ['Blender', 'Rigging'],
            'links' => [['label' => 'Repository', 'url' => 'https://github.com/demo-junepark']],
            'members' => [], 'requests' => [],
        ],
        'Creator Dashboard UI Kit' => [
            'owner' => 'mira_okafor', 'category' => 'ui-ux-design',
            'summary' => 'An open UI kit for creative community dashboards.',
            'description' => 'Cards, profile headers, toggles, charts and a type scale designed for creative communities. Looking for a front-end developer to build the reference implementation.',
            'cover' => 'ui-kit-board', 'max' => 4, 'stage' => 'in_production', 'progress' => 60,
            'status' => 'published', 'visibility' => 'public', 'collaboration' => 'open', 'published' => 11,
            'skills' => ['UI/UX Design', 'Motion Graphics'],
            'members' => [['eli_marchetti', 'Front-end Developer', true, 9]],
            'requests' => [['eli_marchetti', 'Front-end Developer', 'I can build the components and a small demo app.', 'accepted', 10]],
        ],
        'Neon District Concept Pack' => [
            'owner' => 'sora_lindqvist', 'category' => 'illustration',
            'summary' => 'Environment concepts for a rainy neon night-market district.',
            'description' => 'Twelve environment concepts — streets, alleys, rooftops and interiors — for a cyber-noir adventure game pitch.',
            'cover' => 'neon-city-night', 'max' => 3, 'stage' => 'concept', 'progress' => 25,
            'status' => 'published', 'visibility' => 'public', 'collaboration' => 'open', 'published' => 6,
            'skills' => ['Concept Art', 'Background Art', 'Illustration'],
            'members' => [], 'requests' => [],
        ],
        'Tidebound — Narrative Puzzle Game' => [
            'owner' => 'oskar_brandt', 'category' => 'game-development',
            'summary' => 'A short narrative puzzle game set around a lighthouse.',
            'description' => 'You keep a lighthouse running for one last night while the radio tells you stories. Writing and sound are drafted; we need help with art direction.',
            'cover' => 'lighthouse-cliff', 'max' => 4, 'stage' => 'concept', 'progress' => 15,
            'status' => 'published', 'visibility' => 'public', 'collaboration' => 'open', 'published' => 8,
            'skills' => ['Writing', 'Sound Design', 'Illustration', 'Game Design'],
            'members' => [['demo_artist', 'Art Direction', false, 5]],
            'requests' => [['demo_artist', 'Art Director', 'This sounds beautiful. I would love to help set the visual tone.', 'accepted', 6]],
        ],
        'Storyboard Jam: Lanterns' => [
            'owner' => 'ayla_demir', 'category' => 'animation',
            'summary' => 'Monthly storyboard jam — this month\'s prompt was "lanterns".',
            'description' => 'Everyone boards a 30-second sequence from the same prompt in one week. This round is finished; boards are collected in the project page.',
            'cover' => 'shrine-stairs', 'max' => 6, 'stage' => 'completed', 'progress' => 100,
            'status' => 'published', 'visibility' => 'public', 'collaboration' => 'closed', 'published' => 40,
            'skills' => ['Storyboarding', 'Animation'],
            'members' => [['priya_nair', 'Storyboard Artist', false, 38], ['demo_artist', 'Storyboard Artist', false, 37]],
            'requests' => [],
        ],
        'Game HUD Redesign' => [
            'owner' => 'eli_marchetti', 'category' => 'ui-ux-design',
            'summary' => 'Redesigning the HUD of an action RPG for readability.',
            'description' => 'Private working space for a HUD redesign. Not ready to share yet.',
            'cover' => 'game-hud-mockup', 'max' => 2, 'stage' => 'concept', 'progress' => 5,
            'status' => 'draft', 'visibility' => 'private', 'collaboration' => 'closed',
            'skills' => ['UI/UX Design', 'Godot'],
            'members' => [], 'requests' => [],
        ],
        'Forest Spirits Motion Test' => [
            'owner' => 'june_park', 'category' => 'animation',
            'summary' => 'A finished motion test of floating forest spirits.',
            'description' => 'A five-second looping motion test exploring floaty secondary motion. Archived now that the rig is done.',
            'cover' => 'forest-spirits', 'max' => 2, 'stage' => 'completed', 'progress' => 100,
            'status' => 'archived', 'visibility' => 'public', 'collaboration' => 'closed', 'published' => 85,
            'skills' => ['Animation', 'VFX', 'Blender'],
            'members' => [], 'requests' => [],
        ],
    ];

    /**
     * Commission offerings: [artist, title, category, description, sample artwork, min $, max $, days, status].
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string, 4: string, 5: int, 6: int|null, 7: int, 8: string}>
     */
    public const OFFERINGS = [
        ['demo_artist', 'Animated Background Loop', 'animation', 'A 5–10 second looping background animation (lights, clouds, water) at 1920×1080. Two rounds of revisions.', 'rooftop-water-tanks', 180, 450, 21, 'open'],
        ['demo_artist', 'Dusk Cityscape Illustration', 'illustration', 'A detailed cityscape or interior illustration in my dusk palette, ready for key art or a stream background.', 'city-dusk-reflections', 120, 300, 14, 'open'],
        ['mira_okafor', 'Game HUD & Menu Design', 'ui-ux-design', 'HUD, main menu and settings screens for your game, delivered as a Figma file with components.', 'ui-kit-board', 400, 1200, 30, 'paused'],
        ['sora_lindqvist', 'Environment Background', 'illustration', 'One painted environment background for animation, games or visual novels.', 'neon-city-night', 150, 350, 18, 'open'],
        ['ayla_demir', 'Character Animation Clip', 'animation', 'A short hand-drawn character animation (up to 4 seconds) with clean-up and colour.', 'scarf-silhouette', 250, 600, 28, 'open'],
        ['june_park', 'Stylised Character Rig', '3d-art', 'An animator-friendly Blender rig for your stylised character, with a short test animation.', 'character-turnaround', 300, 800, 21, 'open'],
        ['priya_nair', 'Character Design Sheet', 'illustration', 'A full character sheet: turnaround, expressions and palette.', 'character-turnaround', 90, 220, 12, 'open'],
        ['hana_wells', 'Pixel Art Tileset', 'game-development', 'A themed 16×16 or 32×32 tileset with up to 60 tiles.', 'pixel-castle', 120, null, 20, 'open'],
        ['kenji_aldana', 'Low-Poly Prop Set', '3d-art', 'Ten game-ready low-poly props in a consistent style.', 'lowpoly-plinth', 200, 500, 25, 'closed'],
    ];

    private Carbon $now;

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, Project> */
    private array $projects = [];

    /** @var array<string, CommissionOffering> */
    private array $offerings = [];

    public function __construct(private ActivityLogger $activity) {}

    public function run(): void
    {
        $this->now = now();

        $this->call(CategorySeeder::class);

        $this->seedUsers();
        $this->seedPortfolios();
        $this->seedProjects();
        $this->seedFollowsAndBookmarks();
        $this->seedCommissions();
        $this->seedConversations();
        $this->seedNotifications();
    }

    private function seedUsers(): void
    {
        $roleIds = CreativeRole::query()->pluck('id', 'slug');

        foreach (self::USERS as $username => $data) {
            $user = User::query()->where('email', $data['email'])->first();

            if ($user !== null && ! $user->is_demo) {
                $this->command?->warn("Skipping {$data['email']}: a non-demo account already uses this email.");

                continue;
            }

            $joinedAt = $this->now->copy()->subDays($data['joined']);

            if ($user === null) {
                if (User::query()->where('username', $username)->exists()) {
                    $this->command?->warn("Skipping @{$username}: the username is taken by another account.");

                    continue;
                }

                $user = new User(['name' => $data['name'], 'username' => $username, 'email' => $data['email'], 'password' => 'password']);
                $user->forceFill(['created_at' => $joinedAt, 'updated_at' => $joinedAt]);
            }

            $user->forceFill([
                'email_verified_at' => $user->email_verified_at ?? $joinedAt,
                'is_demo' => true,
                'verified_at' => ($data['verified'] ?? false) ? ($user->verified_at ?? $joinedAt->copy()->addDays(3)) : null,
            ])->save();

            $user->profile->fill([
                'headline' => $data['headline'],
                'bio' => $data['bio'],
                'about' => $data['about'],
                'location' => $data['location'],
                'avatar_path' => 'images/avatars/'.$data['avatar'].'.svg',
                'cover_path' => 'images/covers/'.$data['cover'].'.svg',
                'website_url' => $username === 'demo_artist' ? 'https://noavale.example' : null,
                'social_links' => $data['social'],
                'public_email' => $data['public_email'] ?? null,
                'show_email' => isset($data['public_email']),
                'commission_status' => $data['commission'],
                'collaboration_status' => $data['collaboration'],
                'is_public' => true,
            ])->save();

            $user->profile->syncCreativeRoles(collect($data['roles'])->map(fn (string $slug) => $roleIds[$slug])->all());
            $user->skills()->sync(Skill::idsFromNames($data['skills']));

            $this->logOnce($user, 'profile.joined', null, ['title' => $user->name, 'url' => $user->profileUrl()], $joinedAt);

            $this->users[$username] = $user;
        }
    }

    private function seedPortfolios(): void
    {
        $categories = Category::query()->pluck('id', 'slug');

        foreach (self::PORTFOLIO as $username => $items) {
            $user = $this->users[$username] ?? null;

            if ($user === null) {
                continue;
            }

            foreach ($items as [$artwork, $title, $category, $description, $daysAgo]) {
                $path = 'images/artwork/'.$artwork.'.svg';
                [$width, $height] = self::artworkSize($path);
                $postedAt = $this->now->copy()->subDays($daysAgo)->setTime(10 + $daysAgo % 9, 15);

                $item = $user->portfolioItems()->firstOrCreate(['title' => $title], [
                    'category_id' => $categories[$category] ?? null,
                    'description' => $description,
                    'image_path' => $path,
                    'image_width' => $width,
                    'image_height' => $height,
                    'created_on' => $postedAt->copy()->subDays(3)->toDateString(),
                    'is_public' => true,
                ]);

                if ($item->wasRecentlyCreated) {
                    $item->forceFill(['created_at' => $postedAt, 'updated_at' => $postedAt])->save();
                }

                $this->logOnce($user, 'portfolio.created', $item, [
                    'title' => $item->title,
                    'url' => route('portfolio.show', $item),
                    'thumbnail' => $item->imageUrl(),
                ], $postedAt);
            }
        }
    }

    private function seedProjects(): void
    {
        $categories = Category::query()->pluck('id', 'slug');

        foreach (self::PROJECTS as $title => $data) {
            $owner = $this->users[$data['owner']] ?? null;

            if ($owner === null) {
                continue;
            }

            $createdAt = $this->now->copy()->subDays(($data['published'] ?? 3) + 4);
            $project = $owner->projects()->firstOrCreate(['title' => $title], [
                'category_id' => $categories[$data['category']],
                'summary' => $data['summary'],
                'description' => $data['description'],
                'cover_path' => 'images/artwork/'.$data['cover'].'.svg',
                'max_team_size' => $data['max'],
                'collaboration_status' => $data['collaboration'],
                'visibility' => $data['visibility'],
                'status' => $data['status'],
                'stage' => $data['stage'],
                'progress' => $data['progress'],
                'external_links' => $data['links'] ?? [],
            ]);

            $publishedAt = isset($data['published']) ? $this->now->copy()->subDays($data['published']) : null;
            $project->forceFill([
                'is_featured' => $data['featured'] ?? false,
                'published_at' => $project->published_at ?? $publishedAt,
            ]);

            if ($project->wasRecentlyCreated) {
                $project->forceFill(['created_at' => $createdAt, 'updated_at' => $publishedAt ?? $createdAt]);
            }

            $project->save();
            $project->skills()->sync(Skill::idsFromNames($data['skills']));

            $project->members()->syncWithoutDetaching([
                $owner->id => ['role' => 'owner', 'title' => 'Project lead', 'can_edit' => true, 'joined_at' => $createdAt],
            ]);

            foreach ($data['members'] as [$username, $memberTitle, $canEdit, $daysAgo]) {
                $member = $this->users[$username] ?? null;

                if ($member === null || $member->is($owner)) {
                    continue;
                }

                $joinedAt = $this->now->copy()->subDays($daysAgo);
                $project->members()->syncWithoutDetaching([
                    $member->id => ['role' => 'member', 'title' => $memberTitle, 'can_edit' => $canEdit, 'joined_at' => $joinedAt],
                ]);

                $this->logOnce($member, 'project.joined', $project, $this->projectData($project), $joinedAt);
            }

            foreach ($data['requests'] as [$username, $role, $message, $status, $daysAgo]) {
                $requester = $this->users[$username] ?? null;

                if ($requester === null || $requester->is($owner)) {
                    continue;
                }

                $requestedAt = $this->now->copy()->subDays($daysAgo)->subHours(3);
                $request = CollaborationRequest::query()->firstOrCreate(
                    ['project_id' => $project->id, 'user_id' => $requester->id],
                    [
                        'desired_role' => $role,
                        'message' => $message,
                        'status' => $status,
                        'responded_at' => $status === 'pending' ? null : $requestedAt->copy()->addDay(),
                    ],
                );

                if ($request->wasRecentlyCreated) {
                    $request->forceFill(['created_at' => $requestedAt, 'updated_at' => $requestedAt])->save();
                }
            }

            if ($project->status === ProjectStatus::Published && $project->visibility === ProjectVisibility::Public) {
                $this->logOnce($owner, 'project.published', $project, $this->projectData($project), $publishedAt ?? $createdAt);
            }

            $this->projects[$title] = $project;
        }
    }

    private function seedFollowsAndBookmarks(): void
    {
        $follows = [
            'demo_artist' => ['mira_okafor', 'ayla_demir', 'sora_lindqvist', 'kenji_aldana', 'oskar_brandt'],
            'demo_client' => ['demo_artist', 'mira_okafor', 'ayla_demir', 'priya_nair', 'sora_lindqvist'],
            'mira_okafor' => ['demo_artist', 'priya_nair', 'eli_marchetti'],
            'kenji_aldana' => ['demo_artist', 'june_park', 'tomas_reyes'],
            'sora_lindqvist' => ['demo_artist', 'hana_wells', 'mira_okafor'],
            'tomas_reyes' => ['demo_artist', 'hana_wells', 'eli_marchetti', 'kenji_aldana'],
            'ayla_demir' => ['demo_artist', 'priya_nair', 'june_park'],
            'june_park' => ['kenji_aldana', 'ayla_demir', 'mira_okafor'],
            'priya_nair' => ['demo_artist', 'mira_okafor', 'ayla_demir', 'sora_lindqvist'],
            'eli_marchetti' => ['demo_artist', 'mira_okafor', 'tomas_reyes'],
            'hana_wells' => ['demo_artist', 'tomas_reyes', 'sora_lindqvist'],
            'oskar_brandt' => ['demo_artist', 'ayla_demir', 'mira_okafor'],
        ];

        $index = 0;

        foreach ($follows as $followerName => $targets) {
            $follower = $this->users[$followerName] ?? null;

            foreach ($targets as $targetName) {
                $target = $this->users[$targetName] ?? null;

                if ($follower === null || $target === null || $follower->is($target)) {
                    continue;
                }

                $followedAt = $this->now->copy()->subHours(5 + ($index++ * 13) % 400);

                if (! $follower->following()->whereKey($target->id)->exists()) {
                    $follower->following()->attach($target->id, ['created_at' => $followedAt]);
                }

                $this->logOnce($follower, 'user.followed', $target, [
                    'title' => $target->name,
                    'url' => $target->profileUrl(),
                    'thumbnail' => $target->avatarUrl(),
                ], $followedAt);
            }
        }

        $bookmarks = [
            'demo_artist' => ['Indie Game Prototype', 'Neon District Concept Pack', 'Creator Dashboard UI Kit'],
            'demo_client' => ['2D Animated Short Film', 'Character Illustration', 'Pixel Castle Tileset'],
        ];

        foreach ($bookmarks as $username => $titles) {
            $user = $this->users[$username] ?? null;

            foreach ($titles as $offset => $title) {
                $project = $this->projects[$title] ?? null;

                if ($user !== null && $project !== null && ! $user->savedProjects()->whereKey($project->id)->exists()) {
                    $user->savedProjects()->attach($project->id, ['created_at' => $this->now->copy()->subDays($offset + 1)]);
                }
            }
        }
    }

    private function seedCommissions(): void
    {
        $categories = Category::query()->pluck('id', 'slug');

        foreach (self::OFFERINGS as $index => [$username, $title, $category, $description, $sample, $min, $max, $days, $status]) {
            $artist = $this->users[$username] ?? null;

            if ($artist === null) {
                continue;
            }

            $openedAt = $this->now->copy()->subDays(10 + $index * 6);
            $offering = $artist->commissionOfferings()->firstOrCreate(['title' => $title], [
                'category_id' => $categories[$category],
                'description' => $description,
                'sample_image_path' => 'images/artwork/'.$sample.'.svg',
                'price_min_cents' => $min * 100,
                'price_max_cents' => $max !== null ? $max * 100 : null,
                'currency' => 'USD',
                'delivery_days' => $days,
                'status' => $status,
            ]);

            if ($offering->wasRecentlyCreated) {
                $offering->forceFill(['created_at' => $openedAt, 'updated_at' => $openedAt])->save();
            }

            if ($status !== 'closed') {
                $this->logOnce($artist, 'commission.opened', $offering, [
                    'title' => $offering->title,
                    'url' => route('commissions.show', $offering),
                    'thumbnail' => $offering->sampleImageUrl(),
                ], $openedAt);
            }

            $this->offerings[$title] = $offering;
        }

        $requests = [
            ['demo_client', 'Animated Background Loop', CommissionRequestStatus::Pending, 'We need a 10-second looping title-screen background for our narrative game: a rooftop at dusk with string lights. Final at 1920×1080.', 350, 30, ['commercial_use', 'progress_updates'], 1],
            ['priya_nair', 'Dusk Cityscape Illustration', CommissionRequestStatus::Accepted, 'A cityscape at dusk for the cover of my comic\'s second volume. Portrait crop, room for a title at the top.', 220, 25, ['commercial_use'], 5],
            ['demo_artist', 'Environment Background', CommissionRequestStatus::InProgress, 'A rainy alley background for my short film, matching my palette. Happy to share boards.', 300, 20, ['source_files', 'progress_updates'], 9],
            ['demo_client', 'Game HUD & Menu Design', CommissionRequestStatus::Completed, 'Main menu and HUD for a small narrative game, three screens in total.', 900, null, ['commercial_use', 'source_files'], 40],
            ['tomas_reyes', 'Low-Poly Prop Set', CommissionRequestStatus::Rejected, 'Ten ruin props for my platformer prototype.', 250, 15, [], 22],
            ['demo_client', 'Character Animation Clip', CommissionRequestStatus::Cancelled, 'A short idle animation for our main character.', 300, 35, ['rush'], 18],
        ];

        foreach ($requests as [$clientName, $offeringTitle, $status, $brief, $budget, $deadlineDays, $options, $daysAgo]) {
            $client = $this->users[$clientName] ?? null;
            $offering = $this->offerings[$offeringTitle] ?? null;

            if ($client === null || $offering === null || $client->id === $offering->user_id) {
                continue;
            }

            $requestedAt = $this->now->copy()->subDays($daysAgo)->subHours(2);
            $completed = $status === CommissionRequestStatus::Completed;
            $commission = CommissionRequest::query()->firstOrCreate(
                ['commission_offering_id' => $offering->id, 'client_id' => $client->id],
                [
                    'artist_id' => $offering->user_id,
                    'brief' => $brief,
                    'budget_cents' => $budget * 100,
                    'deadline' => $deadlineDays !== null ? $requestedAt->copy()->addDays($deadlineDays)->toDateString() : null,
                    'options' => $options,
                    'status' => $status,
                    'artist_note' => match ($status) {
                        CommissionRequestStatus::Accepted => 'Happy to take this on! I will send a rough sketch within a week.',
                        CommissionRequestStatus::InProgress => 'Sketch approved, now painting. First colour pass on Friday.',
                        CommissionRequestStatus::Completed => 'Delivered the Figma file with all components. Thank you!',
                        CommissionRequestStatus::Rejected => 'Sorry — my queue is full for the next two months.',
                        default => null,
                    },
                    'client_rating' => $completed ? 5 : null,
                    'client_feedback' => $completed ? 'Clear communication, great process updates and the final files were beautifully organised.' : null,
                    'status_changed_at' => $status === CommissionRequestStatus::Pending ? null : $requestedAt->copy()->addDays(2),
                ],
            );

            if ($commission->wasRecentlyCreated) {
                $commission->forceFill(['created_at' => $requestedAt, 'updated_at' => $commission->status_changed_at ?? $requestedAt])->save();
            }
        }
    }

    private function seedConversations(): void
    {
        /** Threads: [first, second, leave the latest messages unread for whoever did not send them, messages]. */
        $threads = [
            ['demo_artist', 'demo_client', true, [
                ['demo_client', 'Hi Noa! I just sent a commission request for a looping title-screen background. Is the rooftop style from your portfolio something you could do at 1080p?', 26],
                ['demo_artist', 'Hi Dana, thanks! Yes, absolutely. Do you have a rough idea of the camera framing?', 25],
                ['demo_client', 'Wide shot, a bit of sky at the top for the logo. I can send a mock-up of the menu so you can see where the buttons sit.', 3],
                ['demo_client', 'Here is the mock-up — the buttons are on the left third. No rush, just let me know if the budget works for you.', 2],
            ]],
            ['demo_artist', 'tomas_reyes', true, [
                ['tomas_reyes', 'Hey! I requested to join the short film project as the game developer. Saw the animatic — really lovely.', 30],
                ['demo_artist', 'Thank you! I am reviewing requests this week. What engine would you want to use?', 28],
                ['tomas_reyes', 'Unity is what I know best, but I am happy to try Godot if the team prefers it.', 1],
            ]],
            ['demo_artist', 'ayla_demir', false, [
                ['ayla_demir', 'Shot 14 is cleaned up! Uploading the frames to the shared folder now.', 50],
                ['demo_artist', 'Amazing, the scarf follow-through looks so good. Can you push the anticipation two frames?', 48],
                ['ayla_demir', 'Done — check the new version when you have a minute.', 47],
                ['demo_artist', 'Perfect. That is final for me!', 46],
            ]],
            ['demo_client', 'mira_okafor', false, [
                ['demo_client', 'Mira, the HUD files are perfect. The team loves the quest tracker.', 300],
                ['mira_okafor', 'So happy to hear that! Thank you for such a clear brief.', 298],
            ]],
        ];

        foreach ($threads as [$firstName, $secondName, $leaveUnread, $messages]) {
            $first = $this->users[$firstName] ?? null;
            $second = $this->users[$secondName] ?? null;

            if ($first === null || $second === null) {
                continue;
            }

            $conversation = Conversation::between($first, $second);

            if ($conversation->messages()->exists()) {
                continue;
            }

            $sentAt = null;
            $lastRead = [$first->id => null, $second->id => null];

            foreach ($messages as [$senderName, $body, $hoursAgo]) {
                $sender = $this->users[$senderName];
                $sentAt = $this->now->copy()->subHours($hoursAgo);

                $message = new Message(['user_id' => $sender->id, 'body' => $body]);
                $message->conversation()->associate($conversation);
                $message->forceFill(['created_at' => $sentAt, 'updated_at' => $sentAt])->save();

                $lastRead[$sender->id] = $sentAt;
            }

            $conversation->forceFill(['last_message_at' => $sentAt])->save();

            foreach ([$first, $second] as $participant) {
                $readAt = $leaveUnread ? ($lastRead[$participant->id] ?? null) : $sentAt;

                $conversation->participants()->updateExistingPivot($participant->id, ['last_read_at' => $readAt]);
            }
        }
    }

    private function seedNotifications(): void
    {
        $artist = $this->users['demo_artist'] ?? null;

        if ($artist === null) {
            return;
        }

        $pending = CollaborationRequest::query()
            ->with(['user', 'project'])
            ->whereIn('project_id', $artist->projects()->pluck('id'))
            ->where('status', CollaborationRequestStatus::Pending)
            ->get();

        foreach ($pending as $request) {
            $this->notifyOnce($artist, new CollaborationRequested($request), $request->created_at, null);
        }

        foreach (['demo_client', 'priya_nair'] as $index => $followerName) {
            $follower = $this->users[$followerName] ?? null;

            if ($follower !== null) {
                $this->notifyOnce($artist, new NewFollower($follower), $this->now->copy()->subDays(4 + $index * 3), $this->now->copy()->subDays(2));
            }
        }

        $commission = CommissionRequest::query()
            ->with(['client', 'offering'])
            ->where('artist_id', $artist->id)
            ->where('status', CommissionRequestStatus::Pending)
            ->first();

        if ($commission !== null) {
            $this->notifyOnce($artist, new CommissionRequested($commission), $commission->created_at, null);
        }

        $unread = Message::query()
            ->with('user')
            ->whereIn('conversation_id', $artist->conversations()->pluck('conversations.id'))
            ->where('user_id', '!=', $artist->id)
            ->latest('created_at')
            ->get()
            ->unique('conversation_id')
            ->filter(fn (Message $message) => $message->created_at->gt(
                $artist->conversations()->whereKey($message->conversation_id)->first()?->pivot?->last_read_at ?? $message->created_at->copy()->subSecond()
            ));

        foreach ($unread as $message) {
            $this->notifyOnce($artist, new NewMessage($message), $message->created_at, null);
        }
    }

    /**
     * Store a database notification unless an identical one already exists.
     */
    private function notifyOnce(User $user, PlatformNotification $notification, Carbon $sentAt, ?Carbon $readAt): void
    {
        $data = $notification->toArray($user);
        $existing = fn () => $user->notifications()
            ->where('type', $notification::class)
            ->where('data->title', $data['title'])
            ->where('data->url', $data['url'])
            ->first();

        if ($existing() !== null) {
            return;
        }

        $user->notifyNow($notification, ['database']);
        $existing()?->forceFill(['created_at' => $sentAt, 'updated_at' => $sentAt, 'read_at' => $readAt])->save();
    }

    /**
     * Record an activity event once per (user, type, subject).
     *
     * @param  array{title?: string, url?: string, thumbnail?: string|null}  $data
     */
    private function logOnce(User $user, string $type, ?Model $subject, array $data, Carbon $at): void
    {
        $exists = ActivityEvent::query()
            ->where('user_id', $user->id)
            ->where('type', $type)
            ->where('subject_type', $subject?->getMorphClass())
            ->where('subject_id', $subject?->getKey())
            ->exists();

        if ($exists) {
            return;
        }

        $this->activity->log($user, $type, $subject, $data)->forceFill(['created_at' => $at])->save();
    }

    /**
     * @return array{title: string, url: string, thumbnail: string|null}
     */
    private function projectData(Project $project): array
    {
        return [
            'title' => $project->title,
            'url' => route('projects.show', $project),
            'thumbnail' => $project->coverUrl(),
        ];
    }

    /**
     * Width and height of a bundled SVG, read from its root element.
     *
     * @return array{0: int|null, 1: int|null}
     */
    public static function artworkSize(string $path): array
    {
        $file = public_path($path);

        if (! File::exists($file)) {
            return [null, null];
        }

        $head = (string) file_get_contents($file, false, null, 0, 400);

        if (preg_match('/width="(\d+)" height="(\d+)"/', $head, $matches) !== 1) {
            return [null, null];
        }

        return [(int) $matches[1], (int) $matches[2]];
    }
}
