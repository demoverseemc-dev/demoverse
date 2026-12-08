<?php

namespace Database\Factories;

use App\Enums\MediaType;
use App\Models\Project;
use App\Models\ProjectMedia;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProjectMedia>
 */
class ProjectMediaFactory extends Factory
{
    /**
     * A gallery photo stored on the public disk.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'user_id' => fn (array $attributes) => Project::find($attributes['project_id'])?->user_id,
            'type' => MediaType::Image,
            'disk' => 'public',
            'path' => 'projects/gallery/'.Str::random(32).'.webp',
            'mime' => 'image/webp',
            'size' => fake()->numberBetween(80_000, 900_000),
            'width' => 1600,
            'height' => 1200,
            'caption' => null,
            'position' => 0,
        ];
    }

    /**
     * A video with a poster frame.
     */
    public function video(int $seconds = 42): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => MediaType::Video,
            'path' => 'videos/'.Str::random(32).'.mp4',
            'thumbnail_path' => 'videos/thumbnails/'.Str::random(32).'.webp',
            'mime' => 'video/mp4',
            'size' => fake()->numberBetween(2_000_000, 40_000_000),
            'width' => null,
            'height' => null,
            'duration_seconds' => $seconds,
        ]);
    }
}
