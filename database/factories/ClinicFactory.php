<?php

namespace Database\Factories;

use App\Enums\ModerationStatusEnum;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Clinic>
 */
class ClinicFactory extends Factory
{
    protected $model = Clinic::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $services = [
            'Vaccination',
            'Surgery',
            'Dental Care',
            'Microchipping',
            'General Checkup',
            'Emergency Care',
            'Nutrition Counseling'
        ];

        // Real images from Unsplash
        $clinicImages = [
            'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1629909613654-28e377c37b09?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1583337130417-3346a1be7dee?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1532938911079-1b06ac7ceec7?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1599443015574-be5fe8a05783?auto=format&fit=crop&w=800&q=80',
        ];

        return [
            'user_id' => User::factory(), // Will be overridden in seeder
            'name' => fake()->company() . ' Veterinary Clinic',
            'description' => fake()->paragraph(),
            'years_of_experience' => fake()->numberBetween(1, 30) . ' years',
            'phone' => fake()->unique()->phoneNumber(),
            'city' => fake()->city(),
            'address' => fake()->address(),
            'google_maps_link' => 'https://maps.google.com/?q=' . fake()->latitude() . ',' . fake()->longitude(),
            'work_hours' => [
                'Monday' => '09:00 - 17:00',
                'Tuesday' => '09:00 - 17:00',
                'Wednesday' => '09:00 - 17:00',
                'Thursday' => '09:00 - 17:00',
                'Friday' => '09:00 - 15:00',
                'Saturday' => '10:00 - 14:00',
                'Sunday' => 'Closed',
            ],
            'services' => fake()->randomElements($services, fake()->numberBetween(2, 5)), // Returns array directly, stored as JSON by cast
            'image' => [fake()->randomElement($clinicImages)], // Array for JSON column

            'moderation_status' => ModerationStatusEnum::APPROVED->value,
            'moderator_id' => null,
            'moderation_reason' => null,
            'moderation_date' => now(),
        ];
    }
}
