<?php

namespace App\Policies\API\V1;

use App\Enums\ModerationStatusEnum;
use App\Enums\RolesEnum;
use App\Models\Adoption;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Log;

class AdoptionPolicy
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
    public function view(?User $user, Adoption $adoption): bool
    {
        Log::info('AdoptionPolicy@view', [
            'user_id' => $user?->id,
            'role' => $user?->role,
            'adoption_id' => $adoption->id,
            'adoption_user_id' => $adoption->user_id,
            'moderation_status' => $adoption->moderation_status,
        ]);

        if ($user === null) {
            return $adoption->moderation_status === ModerationStatusEnum::APPROVED->value;
        }
        // Admin / Moderator/ clinic owner can view all adoptions
        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true))
            return true;

        if ($adoption->user_id === $user->id) {
            return true;
        }

        // Other authenticated users: only approved adoptions
        return $adoption->moderation_status === ModerationStatusEnum::APPROVED->value;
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
    public function update(User $user, Adoption $adoption): bool
    {
        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return true;
        }

        return $adoption->moderation_status === ModerationStatusEnum::PENDING->value && $user->id === $adoption->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Adoption $adoption): bool
    {
        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return true;
        }
        return $user->id === $adoption->user_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Adoption $adoption): bool
    {

        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return true;
        }
        return $user->id === $adoption->user_id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Adoption $adoption): bool
    {
        return in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }

    public function moderate(User $user, Adoption $adoption): bool
    {
        // Only admins / moderators can moderate
        return in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }
}
