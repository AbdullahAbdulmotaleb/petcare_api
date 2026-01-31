<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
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
        // Curated real avatar URLs (Unsplash - diverse people portraits)
        $avatarImages = [
            'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1531123897727-8f129e1688ce?auto=format&fit=crop&w=400&q=80',
        ];

        return [
            // Username must match frontend/backend rules (3-20 chars, letters/numbers and . _ -)
            'name' => fake()->unique()->regexify('[A-Za-z0-9._-]{3,20}'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            // Seeded password that complies with Password::defaults(): min 8, mixedCase, numbers, symbols
            'password' => static::$password ??= Hash::make('P@ssw0rd!'),
            'remember_token' => Str::random(10),

            // Required contact/location fields (added to satisfy migration constraints)
            'phone' => fake()->phoneNumber(),
            'city' => fake()->city(),
            'address' => fake()->streetAddress(),

            // Optional profile fields
            'avatar' => fake()->randomElement($avatarImages),
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
            'two_factor_enabled' => false,
            'two_factor_backup_codes' => null,

            // role defaults to migration default if omitted; set here if you prefer explicitness:
            // 'role' => \App\Enums\RolesEnum::OWNER->value,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn(array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}