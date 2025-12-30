<?php

namespace App\Policies\API\V1;

use App\Enums\RolesEnum;
use App\Models\User;

class UserPolicy
{

    public function createByAdmin(User $user): bool
    {
        // only admins can create new users via admin panel
        return $user->role === RolesEnum::ADMIN->value;
    }

    public function viewAny(User $user): bool
    {
        return $user->role === RolesEnum::ADMIN->value || $user->role === RolesEnum::MODERATOR->value;
    }

    public function view(User $user, User $model): bool
    {

        return $user->id === $model->id || $user->role === RolesEnum::ADMIN->value || $user->role === RolesEnum::MODERATOR->value;
    }
    public function update(User $user, User $model): bool
    {
        // Admins can update anyone (including roles)
        if ($user->role === RolesEnum::ADMIN->value) {
            return true;
        }

        return $user->id === $model->id;
    }

    public function delete(User $user, User $model)
    {
        // Admins and moderators can soft delete users, or users can delete themselves
        return $user->id === $model->id 
            || $user->role === RolesEnum::ADMIN->value 
            || $user->role === RolesEnum::MODERATOR->value;
    }

    public function restore(User $user, User $model)
    {
        return $user->role === RolesEnum::ADMIN->value || $user->role === RolesEnum::MODERATOR->value;
    }

    public function forceDelete(User $user, User $model)
    {
        return $user->role === RolesEnum::ADMIN->value;
    }

    public function lock(User $actor, User $target): bool
    {
        // only admin or moderator can lock
        return in_array($actor->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)
            && $actor->id !== $target->id; // optional: prevent self-lock
    }

    public function unlock(User $actor, User $target): bool
    {
        return in_array($actor->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }
}
