<?php

namespace App\Policies\API\V1;

use App\Enums\ModerationStatusEnum;
use App\Enums\RolesEnum;
use App\Models\Adoption;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PetPolicy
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
    public function view(?User $user, Pet $pet): bool
    {
        return true;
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
    public function update(User $user, Pet $pet): bool
    {
        //user can only update his pet when approved
        if ($user->id !== $pet->user_id) {
            return false;
        }

        $adoptionStatus = Adoption::where('pet_id', $pet->id)
            ->where('moderation_status', ModerationStatusEnum::APPROVED->value)
            ->exists();

        return !$adoptionStatus;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Pet $pet): bool
    {
        return $user->id === $pet->user_id || in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Pet $pet): bool
    {
        return $user->id === $pet->user_id || in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);

    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Pet $pet): bool
    {
        return in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);

    }
}
