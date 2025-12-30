<?php

namespace App\Http\Controllers\API\V1;

use App\Enums\RolesEnum;
use App\Http\Controllers\Controller;
use App\Http\Filters\V1\UserFilters;
use App\Http\Requests\API\V1\AdminStoreUserRequest;
use App\Http\Requests\API\V1\UpdateUserRequest;
use App\Http\Resources\API\V1\UserResource;
use App\Models\User;
use App\Traits\ApiResponses;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use App\Services\ImageService;

class UserController extends Controller
{
    use ApiResponses;
    /**
     * Admin: create a new user account (e.g. owner / vet / shelter / moderator).
     */
    public function storeByAdmin(AdminStoreUserRequest $request)
    {
        $this->authorize('createByAdmin', User::class);

        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'city' => $validated['city'],
            'address' => $validated['address'],
            'role' => $validated['role'],
            'email_verified_at' => now(), // admin-created users are considered verified
        ]);

        return $this->success(
            'User created successfully',
            [
                'user' => new UserResource($user),
            ],
            201
        );
    }


    /**
     * Display a listing of the resource.
     */

    public function index(Request $request, UserFilters $filters)
    {
        $this->authorize(
            'viewAny',
            User::class
        );

        $authUser = $request->user();

        $query = User::query();

        if ($authUser->role === RolesEnum::MODERATOR->value) {
            $query->whereIn('role', [
                RolesEnum::OWNER->value,
                RolesEnum::VET->value,
                RolesEnum::SHELTER->value,
                RolesEnum::ADMIN->value
            ]);
        } else if ($authUser->role === RolesEnum::ADMIN->value) {
            // Admin: can see all, no extra where
        }

        Log::info('User index accessed successfully', [
            'authenticated_user_id' => auth()->id(),
            'role' => auth()->user()->role
        ]);
        return UserResource::collection($query->filter($filters)->paginate(10));

    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        try {

            Log::info('Show user attempt', [
                'authenticated_user_id' => auth()->id(),
                'authenticated_user_role' => auth()->user()->role,
                'target_user_id' => $user->id,
                'is_admin' => auth()->user()->role === RolesEnum::ADMIN->value,
                'is_own_profile' => auth()->id() === $user->id
            ]);

            $this->authorize('view', $user);
            return new UserResource($user);

        } catch (AuthorizationException) {

            Log::error('Authorization failed', [
                'reason' => 'User not authorized to view this profile',
                'auth_id' => auth()->id(),
                'target_id' => $user->id
            ]);
            return $this->error(
                'You are not authorized to view this user',
                403
            );
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        $imageService = app(ImageService::class);

        try {
            Log::info('Update attempt', [
                'authenticated_user_id' => auth()->id(),
                'target_user_id' => $user->id,
                'are_equal' => auth()->id() === $user->id
            ]);

            $this->authorize('update', $user);

            $data = $request->validated();

            // Verify current password if password is being changed
            if (isset($data['password'])) {
                if (!isset($data['current_password'])) {
                    return $this->error('Current password is required to change password', 422);
                }
                
                if (!Hash::check($data['current_password'], $user->password)) {
                    return $this->error('Current password is incorrect', 422);
                }
                
                // Hash the new password
                $data['password'] = bcrypt($data['password']);
                
                // Remove current_password from data as it's not a model field
                unset($data['current_password']);
            }

            if ($request->hasFile('avatar')) {
                $newPath = $imageService->replaceImage($request->file('avatar'), $user->avatar, 'avatars');
                $data['avatar'] = $newPath;
            }

            $user->update($data);

            return $this->success(
                'User updated successfully',
                [
                    'user' => new UserResource($user)
                ]
            );
        } catch (AuthorizationException) {
            return $this->error(
                'You are not authorized to update this user',
                403
            );
        }

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        try {

            $this->authorize('delete', $user);

            $gracePeriodDays = config('app.user_deletion_grace_period_days', 15);

            $user->update([
                'deletion_grace_period_ends_at' => now()->addDays($gracePeriodDays)
            ]);

            $user->delete();

            Log::info('User soft deleted with grace period', [
                'user_id' => $user->id,
                'deleted_by' => auth()->id(),
                'grace_period_ends_at' => $user->deletion_grace_period_ends_at
            ]);

            return $this->success(
                'User deleted successfully',
                [
                    'user' => new UserResource($user),
                    'grace_period_ends_at' => $user->deletion_grace_period_ends_at

                ]
            );
        } catch (AuthorizationException) {
            return $this->error(
                'You are not authorized to delete this user',
                403
            );
        }
    }

    public function restore($id)
    {
        try {

            $user = User::withTrashed()->findOrFail($id);

            $this->authorize('restore', $user);

            $user->restore();

            Log::info('User restored successfully', [
                'user_id' => $user->id,
                'restored_by' => auth()->id()
            ]);

            return $this->success(
                'User restored successfully',
                [
                    'user' => new UserResource($user)
                ]
            );
        } catch (AuthorizationException) {
            return $this->error(
                'You are not authorized to restore this user',
                403
            );
        } catch (ModelNotFoundException $e) {
            return $this->error(
                'User not found',
                404
            );
        }
    }
    public function forceDelete($id)
    {
        try {
            $user = User::withTrashed()->findOrFail($id);


            $this->authorize('forceDelete', $user);

            $user->forceDelete();

            Log::info('User permanently deleted', [
                'user_id' => $user->id,
                'deleted_by' => auth()->id()
            ]);

            return $this->success(
                'User permanently deleted successfully',
                []
            );
        } catch (AuthorizationException) {
            return $this->error(
                'You are not authorized to permanently delete this user',
                403
            );
        } catch (ModelNotFoundException $e) {
            return $this->error(
                'User not found',
                404
            );
        }
    }

    public function lock(User $user)
    {
        $this->authorize('lock', $user);

        $user->update([
            'is_locked' => true,
            'login_attempts' => 0, // optional reset
        ]);

        return response()->json([
            'message' => 'User locked successfully',
        ]);
    }

    public function unlock(User $user)
    {
        $this->authorize('unlock', $user);

        $user->update([
            'is_locked' => false,
            'login_attempts' => 0,
        ]);

        return response()->json([
            'message' => 'User unlocked successfully',
        ]);
    }
}