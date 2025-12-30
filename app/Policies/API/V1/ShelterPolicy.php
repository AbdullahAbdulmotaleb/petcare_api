<?php

namespace App\Policies\API\V1;

use App\Enums\ModerationStatusEnum;
use App\Enums\RolesEnum;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ShelterPolicy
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
    public function view(?User $user, Shelter $shelter): bool
    {
        if ($user === null) {
            return $shelter->moderation_status === ModerationStatusEnum::APPROVED->value;
        }
        // Admin / Moderator/ clinic owner can view all adoptions
        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true))
            return true;

        if ($shelter->user_id === $user->id) {
            return true;
        }

        // Other authenticated users: only approved adoptions
        return $shelter->moderation_status === ModerationStatusEnum::APPROVED->value;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Shelter $shelter): bool
    {
        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return true;
        }

        return $user->id === $shelter->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Shelter $shelter): bool
    {
        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return true;
        }
        return $user->id === $shelter->user_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Shelter $shelter): bool
    {

        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return true;
        }
        return $user->id === $shelter->user_id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Shelter $shelter): bool
    {
        return in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }

    public function moderate(User $user, Shelter $shelter): bool
    {
        // Only admins / moderators can moderate
        return in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }
}
