<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Pet;
use App\Models\User;

class PetFactory extends Factory
{
    protected $model = Pet::class;

    public function definition(): array
    {
        // Decide species first so we can pick species-appropriate images
        $species = $this->faker->randomElement(['dog', 'cat']);

        // Curated real image URLs (Unsplash). Add/remove items as you like.
        $dogImages = [
            'https://images.unsplash.com/photo-1517849845537-4d257902454a?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1518717758536-85ae29035b6d?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1507149833265-60c372daea22?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1507146426996-ef05306b995a?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1525253086316-d0c936c814f8?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1587300003388-59208cc962cb?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1561037404-61cd46aa615b?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1530281700549-e82e7bf110d2?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=800&q=80',
        ];

        $catImages = [
            'https://images.unsplash.com/photo-1518791841217-8f162f1e1131?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1513662200706-7d3d8db5d1a0?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1518020382113-a7e8fc38eac9?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1516979187457-637abb4f9353?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1543852786-1cf6624b9987?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1574158622682-e40e69881006?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1495360010541-f48722b34f7d?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1573865526739-10c1dd74bf38?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1519052537078-e6302a4968d4?auto=format&fit=crop&w=800&q=80',
        ];

        // Pick 1..4 images for the pet based on species
        $imagesPool = $species === 'dog' ? $dogImages : $catImages;
        $count = $this->faker->numberBetween(1, 4);
        $images = $this->faker->randomElements($imagesPool, $count);

        return [
            'user_id' => User::factory(),
            'name' => $this->faker->firstName(),
            'species' => $species,
            'breed' => $this->faker->word(),
            'sex' => $this->faker->randomElement(['male', 'female']),
            'age' => $this->faker->numberBetween(1, 12),
            'size' => $this->faker->randomElement(['small', 'medium', 'large']),
            'color' => $this->faker->safeColorName(),
            'health_status' => $this->faker->randomElement(['healthy', 'needs attention']),
            'vaccinated' => $this->faker->boolean(),
            'neutered' => $this->faker->boolean(),
            'good_with_kids' => $this->faker->boolean(),
            'good_with_pets' => $this->faker->boolean(),
            'description' => $this->faker->paragraph(),
            'images' => $images,
        ];
    }
}