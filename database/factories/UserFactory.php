<?php

namespace Database\Factories;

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
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'is_owner' => true,
        ];
    }

    /** A friend who signed up with an invite and finished onboarding. */
    public function friend(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_owner' => false, 'postal' => '53202', 'craigslist_site' => 'https://milwaukee.craigslist.org', 'area_label' => 'Milwaukee',
            'radius_miles' => 25, 'onboarded_at' => now(), 'style' => ['styles' => ['mid_century'], 'positive' => ['walnut', 'teak'], 'negative' => ['glossy white']],
        ]);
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
