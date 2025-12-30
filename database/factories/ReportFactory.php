<?php

namespace Database\Factories;

use App\Enums\ModerationStatusEnum;
use App\Enums\ReportTypeEnum;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Report>
 */
class ReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Curated Unsplash images for pets (Cats & Dogs)
        $reportImages = [
            'https://images.unsplash.com/photo-1543466835-00a7907e9de1?auto=format&fit=crop&w=600&q=80', // Dog
            'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=600&q=80', // Cat
            'https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?auto=format&fit=crop&w=600&q=80', // Dog
            'https://images.unsplash.com/photo-1573865526739-10659fec78a5?auto=format&fit=crop&w=600&q=80', // Cat
            'https://images.unsplash.com/photo-1587300003388-59208cc962cb?auto=format&fit=crop&w=600&q=80', // Dog
            'https://images.unsplash.com/photo-1529778873920-4da4926a7071?auto=format&fit=crop&w=600&q=80', // Cat
            'https://images.unsplash.com/photo-1596495578065-6e0763fa1178?auto=format&fit=crop&w=600&q=80', // Cat
            'https://images.unsplash.com/photo-1517849845537-4d257902454a?auto=format&fit=crop&w=600&q=80', // Dog
        ];

        $reportTypes = ['lost', 'found'];
        $speciesList = ['Dog', 'Cat'];
        $sexList = ['Male', 'Female'];

        return [
            'user_id' => User::factory(), // Defaults to creating a new user if not overridden
            'type' => fake()->randomElement($reportTypes),
            'title' => fake()->randomElement(['Lost my friend', 'Found this cutie', 'Missing dog', 'Found cat in park', 'Help find Max']),
            'description' => fake()->paragraph(),
            
            // Location
            'city' => fake()->city(),
            'location_description' => fake()->streetAddress() . ', near the park',
            
            // Pet Details
            'species' => fake()->randomElement($speciesList),
            'breed' => fake()->word(),
            'sex' => fake()->randomElement($sexList),

            // Images (stored as JSON array)
            'image' => [fake()->randomElement($reportImages)],

            // Moderation
            'moderation_status' => ModerationStatusEnum::APPROVED->value, // Auto-approve for seeding visibility
            'moderation_date' => now(),
            'moderator_id' => 1, // Assumes user ID 1 exists (admin)

            'created_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'updated_at' => now(),
        ];
    }
}
