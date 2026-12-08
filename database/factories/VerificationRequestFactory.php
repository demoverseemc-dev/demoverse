<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Enums\VerificationType;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VerificationRequest>
 */
class VerificationRequestFactory extends Factory
{
    /**
     * A creator's request waiting for review.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => VerificationType::Creator,
            'status' => VerificationStatus::Pending,
            'display_name' => fake()->name(),
            'category' => fake()->randomElement(['2D animation', '3D modeling', 'Game development', 'Illustration']),
            'reason' => fake()->paragraph(3),
            'links' => ['https://example.com/'.fake()->slug(2)],
            'contact_email' => null,
        ];
    }

    public function organization(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => VerificationType::Organization,
            'display_name' => fake()->company(),
            'category' => 'Studio',
        ]);
    }

    public function rejected(string $note = 'Please add links to your published work.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => VerificationStatus::Rejected,
            'reviewed_at' => now(),
            'decision_note' => $note,
        ]);
    }
}
