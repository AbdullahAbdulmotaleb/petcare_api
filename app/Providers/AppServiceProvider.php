<?php

namespace App\Providers;

use App\Models\Adoption;
use App\Models\Clinic;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Pet;
use App\Models\Report;
use App\Models\Shelter;
use App\Models\User;
use App\Policies\API\V1\AdoptionPolicy;
use App\Policies\API\V1\ClinicPolicy;
use App\Policies\API\V1\ConversationPolicy;
use App\Policies\API\V1\MessagePolicy;
use App\Policies\API\V1\PetPolicy;
use App\Policies\API\V1\ReportPolicy;
use App\Policies\API\V1\ShelterPolicy;
use App\Policies\API\V1\UserPolicy;
use App\Services\TwoFactorAuthService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TwoFactorAuthService::class, function ($app) {
            return new TwoFactorAuthService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Conversation::class, ConversationPolicy::class);
        Gate::policy(Message::class, MessagePolicy::class);
        Gate::policy(Clinic::class, ClinicPolicy::class);
        Gate::policy(Pet::class, PetPolicy::class);
        Gate::policy(Adoption::class, AdoptionPolicy::class);
        Gate::policy(Shelter::class, ShelterPolicy::class);
        Gate::policy(Report::class, ReportPolicy::class);
        



        Password::defaults(function () {
            return Password::min(8)
                ->letters()  // Must contain letters
                ->mixedCase() // Must contain uppercase & lowercase
                ->numbers() // Must contain numbers
                ->symbols(); // Must contain symbols
            //->uncompromised(); // Check against data breaches
        });
    }
}