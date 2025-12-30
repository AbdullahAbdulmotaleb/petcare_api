<?php

namespace Database\Factories;

use App\Enums\ModerationStatusEnum;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shelter>
 */
class ShelterFactory extends Factory
{
    protected $model = Shelter::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Real shelter images from Unsplash
        $shelterImages = [
            'https://images.unsplash.com/photo-1601758228041-f3b2795255f1?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1587300003388-59208cc962cb?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1450778869180-41d0601e046e?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1518717758536-85ae29035b6d?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1477884213360-7e9d7dcc1e48?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1592754862816-1a21a4ea2281?auto=format&fit=crop&w=800&q=80',
        ];

        $shelterNames = [
            'Happy Paws',
            'Safe Haven',
            'Forever Home',
            'Second Chance',
            'Loving Hearts',
            'New Beginnings',
            'Furry Friends',
            'Pet Paradise',
            'Animal Angels',
            'Rescued Love',
        ];

        return [
            'user_id' => User::factory(), // Will be overridden in seeder
            'name' => fake()->randomElement($shelterNames) . ' ' . fake()->randomElement(['Shelter', 'Rescue', 'Sanctuary', 'Haven']),
            'phone' => fake()->unique()->phoneNumber(),
            'city' => fake()->city(),
            'address' => fake()->address(),
            'description' => fake()->paragraph(3),
            'google_maps_link' => 'https://maps.google.com/?q=' . fake()->latitude() . ',' . fake()->longitude(),
            'work_hours' => [
                'Monday' => '08:00 - 18:00',
                'Tuesday' => '08:00 - 18:00',
                'Wednesday' => '08:00 - 18:00',
                'Thursday' => '08:00 - 18:00',
                'Friday' => '08:00 - 17:00',
                'Saturday' => '09:00 - 15:00',
                'Sunday' => '10:00 - 14:00',
            ],
            'image' => [fake()->randomElement($shelterImages)], // Array for JSON column

            'moderation_status' => ModerationStatusEnum::APPROVED->value,
            'moderator_id' => null,
            'moderation_reason' => null,
            'moderation_date' => now(),
        ];
    }
}
