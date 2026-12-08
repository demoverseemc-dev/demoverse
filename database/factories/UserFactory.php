<?php

namespace Database\Factories;

use App\Enums\VerificationType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => Str::lower(Str::random(3)).fake()->unique()->numberBetween(1000, 999999),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Mark the account as verified by platform staff (blue creator badge, or gold for organizations).
     */
    public function platformVerified(VerificationType $type = VerificationType::Creator): static
    {
        return $this->state(fn (array $attributes) => [
            'verified_at' => now(),
            'verification_type' => $type,
        ]);
    }

    /**
     * Mark the account as seeded demonstration data.
     */
    public function demo(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_demo' => true,
        ]);
    }

    /**
     * Give the user a private profile.
     */
    public function privateProfile(): static
    {
        return $this->afterCreating(fn (User $user) => $user->profile()->update(['is_public' => false]));
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
