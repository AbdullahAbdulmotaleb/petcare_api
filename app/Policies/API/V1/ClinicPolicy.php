<?php

namespace App\Policies\API\V1;

use App\Enums\ModerationStatusEnum;
use App\Enums\RolesEnum;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ClinicPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(?User $user): bool
    {

        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(?User $user, Clinic $clinic): bool
    {
        // Any authenticated user can view any clinic
        if ($user !== null) {
            return true;
        }

        // Unauthenticated users: only approved clinics
        return $clinic->moderation_status === ModerationStatusEnum::APPROVED->value;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->role === RolesEnum::VET->value && $user->clinic()->doesntExist();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Clinic $clinic): bool
    {

        // Admin / Moderator can update any clinic
        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return true;
        }

        // The owner of the clinic can update it
        return $user->id === $clinic->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Clinic $clinic): bool
    {
        return in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Clinic $clinic): bool
    {
        return in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }

    public function forceDelete(User $user, Clinic $clinic): bool
    {
        return $user->role === RolesEnum::ADMIN->value;
    }
    public function moderate(User $user, Clinic $clinic): bool
    {
        // Only admins / moderators can moderate
        return in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }
}
