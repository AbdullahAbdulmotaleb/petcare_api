<?php

namespace App\Policies\API\V1;

use App\Enums\ModerationStatusEnum;
use App\Enums\RolesEnum;
use App\Models\Report;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReportPolicy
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
    public function view(?User $user, Report $report): bool
    {

        if ($user === null) {
            return $report->moderation_status === ModerationStatusEnum::APPROVED->value;
        }
        // Admin / Moderator/ clinic owner can view all adoptions
        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true))
            return true;

        if ($report->user_id === $user->id) {
            return true;
        }

        // Other authenticated users: only approved adoptions
        return $report->moderation_status === ModerationStatusEnum::APPROVED->value;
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
    public function update(User $user, Report $report): bool
    {
        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return true;
        }

        return $report->moderation_status === ModerationStatusEnum::PENDING->value && $user->id === $report->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Report $report): bool
    {
        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return true;
        }
        return $user->id === $report->user_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Report $report): bool
    {

        if (in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            return true;
        }
        return $user->id === $report->user_id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Report $report): bool
    {
        return in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }

    public function moderate(User $user, Report $report): bool
    {
        // Only admins / moderators can moderate
        return in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true);
    }
}
