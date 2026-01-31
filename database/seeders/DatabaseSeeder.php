<?php

namespace Database\Seeders;

use App\Enums\ModerationStatusEnum;
use App\Models\Adoption;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Create some users
        $users = User::factory()->count(8)->create();

        // Create pets: attach each pet to a random existing user
        $pets = Pet::factory()->count(16)->make()->each(function ($pet) use ($users) {
            $pet->user_id = $users->random()->id;
            $pet->save();
        });

        // Create adoption requests for random pets by users who are NOT the owner
        $petsCollection = Pet::all();
        $usersCollection = User::all();

        // SEED REPORTS
        // Create 15 reports, assigning each to a random user
        \App\Models\Report::factory()->count(15)->make()->each(function ($report) use ($users) {
            $report->user_id = $users->random()->id;
            $report->save();
        });

        // Optional: keep one admin/test user (previous behavior)
        User::factory()->create([
            'name' => 'testuser',
            'email' => 'test@example.com',
            'password' => Hash::make('P@ssw0rd!'),
        ]);

        // SEED CLINICS (VETS)
        // Create 5 vet users, and for each, create a clinic
        $vets = User::factory()->count(5)->create([
            'role' => \App\Enums\RolesEnum::VET->value,
        ]);

        $vets->each(function ($vet) {
            \App\Models\Clinic::factory()->create([
                'user_id' => $vet->id,
            ]);
        });

        // SEED SHELTERS
        // Create 20 shelter owner users, and for each, create a shelter
        $shelterOwners = User::factory()->count(20)->create([
            'role' => \App\Enums\RolesEnum::SHELTER->value,
        ]);

        $shelterOwners->each(function ($owner) {
            \App\Models\Shelter::factory()->create([
                'user_id' => $owner->id,
            ]);
        });
    }
}