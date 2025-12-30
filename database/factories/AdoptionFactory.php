<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Adoption;
use App\Enums\ModerationStatusEnum;

class AdoptionFactory extends Factory
{
    protected $model = Adoption::class;

    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'pet_id' => \App\Models\Pet::factory(),
            'moderation_status' => $this->faker->randomElement(ModerationStatusEnum::values()),
            'title' => $this->faker->sentence(3),
            'requirements' => $this->faker->paragraph(),
        ];
    }
}