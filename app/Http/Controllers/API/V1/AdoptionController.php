<?php

namespace App\Http\Controllers\API\V1;

use App\Enums\ModerationStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Filters\V1\AdoptionFilter;
use App\Http\Requests\API\V1\ModerateAdoptionRequest;
use App\Http\Requests\API\V1\StoreAdoptionRequest;
use App\Http\Requests\API\V1\UpdateAdoptionRequest;
use App\Http\Resources\API\V1\AdoptionResource;
use App\Models\Adoption;
use App\Models\Pet;
use App\Traits\ApiResponses;
use App\Services\NotificationService;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use App\Http\Requests\API\V1\StorePetRequest; // Import for reusing keys if needed, or just rely on validated
use Log;

class AdoptionController extends Controller
{

    use ApiResponses;
    protected ImageService $imageService;

    public function __construct(
        protected NotificationService $notificationService,
        ImageService $imageService
    ) {
        $this->imageService = $imageService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, AdoptionFilter $filters)
    {

        $user = $request->user();

        $query = Adoption::query()
            ->visibleFor($user) // who can see which rows
            ->filter($filters)  // query params: moderation_status, title, sort, etc.
            ->with(['pet', 'user']) // optional eager-loading
            ->latest();

        return AdoptionResource::collection($query->paginate(10));
    }

    /**
     * Store a newly created resource in storage.
     * Creates both a Pet and an Adoption in a single request.
     */
    public function store(StoreAdoptionRequest $request)
    {
        $this->authorize('create', Adoption::class);

        $validated = $request->validated();

        // Use a transaction to ensure both pet and adoption are created together
        return \DB::transaction(function () use ($request, $validated) {

            // Extract pet data (excluding adoption specific fields and images file array)
            // We can assume everything not title/requirements is pet data
            $petData = Arr::except($validated, ['title', 'requirements', 'images']);
            $petData['user_id'] = $request->user()->id;

            // 1. Create the pet first
            $pet = Pet::create($petData);

            // 2. Handle image upload if present
            if ($request->hasFile('images')) {
                \Log::info('Uploading images...');
                $paths = $this->imageService->uploadImages($request->file('images'), 'pet/images');
                \Log::info('Image paths: ' . json_encode($paths));
                $pet->update(['images' => $paths]);
            } else {
                \Log::info('No images found in request');
            }

            // 3. Create the adoption with the new pet's ID
            $adoption = Adoption::create([
                'user_id' => $request->user()->id,
                'pet_id' => $pet->id,
                'title' => $validated['title'],
                'requirements' => $validated['requirements'] ?? null,
            ]);

            $this->notificationService->notifyModeratorsOnNewAdoption($adoption);

            return $this->success(
                'Adoption created successfully',
                new AdoptionResource($adoption->fresh(['pet', 'user']))
            );
        });
    }

    /**
     * Display the specified resource.
     */
    public function show(Adoption $adoption)
    {
        Log::info('AdoptionController@show', [
            'user_id' => optional(request()->user())->id,
            'role' => optional(request()->user())->role,
            'adoption_id' => $adoption->id,
            'adoption_user_id' => $adoption->user_id,
        ]);
        $this->authorize('view', $adoption);
        $adoption->load(['pet', 'user']);

        return new AdoptionResource($adoption);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAdoptionRequest $request, Adoption $adoption)
    {
        $this->authorize('update', $adoption);

        $validated = $request->validated();

        return \DB::transaction(function () use ($request, $adoption, $validated) {
            // 1. Separate data
            $adoptionData = Arr::only($validated, ['title', 'requirements']);
            // Everything else is considered pet data (except images which are handled separately)
            $petData = Arr::except($validated, ['title', 'requirements', 'images']);
            
            // 2. Update Adoption
            if (!empty($adoptionData)) {
                $adoption->update($adoptionData);
            }
            
            // 3. Update Pet
            $pet = $adoption->pet;
            if ($pet) {
                 if (!empty($petData)) {
                    $pet->update($petData);
                 }

                 // 4. Handle Image Update
                 if ($request->hasFile('images')) {
                    // Logic to delete old images could go here if we want to replace them
                    $paths = $this->imageService->uploadImages($request->file('images'), 'pet/images');
                    $pet->update(['images' => $paths]);
                 }
            }
            
            return $this->success(
                'Adoption updated successfully',
                new AdoptionResource($adoption->fresh(['pet', 'user']))
            );
        });
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Adoption $adoption)
    {
        $this->authorize('delete', $adoption);

        $adoption->delete();

        Log::info('Adoption deleted successfully', [
            'adoption_id' => $adoption->id,
        ]);

        return $this->success(
            'Adoption deleted successfully',
            []
        );


    }

    public function restore(string $adoptionId)
    {

        $adoption = Adoption::withTrashed()->findOrFail($adoptionId);


        $this->authorize('restore', $adoption);

        $adoption->restore();

        return $this->success(
            'Adoption restored successfully',
            new AdoptionResource($adoption)
        );


    }

    public function forceDelete(string $adoptionId)
    {
        $adoption = Adoption::withTrashed()->findOrFail($adoptionId);
        $this->authorize('forceDelete', $adoption);

        $adoption->forceDelete();

        return $this->success(
            'Adoption force deleted successfully',
            []
        );

    }

    public function moderate(ModerateAdoptionRequest $request, Adoption $adoption)
    {
        $this->authorize('moderate', $adoption);

        $validated = $request->validated();

        $adoption->moderator_id = $request->user()->id;
        $adoption->moderation_status = $validated['moderation_status'];
        $adoption->moderation_reason = $validated['moderation_reason'] ?? null;
        $adoption->moderation_date = now();

        if ($validated['moderation_status'] === 'escalated') {
            $adoption->escalated_at = now();
            $adoption->escalated_to = $validated['escalated_to'];
        } else {
            $adoption->escalated_at = null;
            $adoption->escalated_to = null;
        }
        $adoption->save();

        $this->notificationService->notifyUserOnAdoptionModerated($adoption);

        // if escalated → notify admin
        if ($adoption->moderation_status === ModerationStatusEnum::ESCALATED->value) {
            $this->notificationService->notifyAdminOnEscalatedAdoption($adoption);
        }

        return $this->success(
            'Adoption moderated successfully',
            new AdoptionResource($adoption->fresh(['pet', 'user']))
        );
    }

    public function pending(Request $request)
    {
        $this->authorize('viewAny', Adoption::class);

        $query = Adoption::query()
            ->where('moderation_status', 'pending')
            ->with(['pet', 'user'])
            ->latest();

        return AdoptionResource::collection($query->paginate(10));
    }

    /**
     * Get all adoptions created by the authenticated user
     * (regardless of moderation status)
     */
    public function myAdoptions(Request $request)
    {
        $user = $request->user();

        $query = Adoption::query()
            ->where('user_id', $user->id)
            ->with(['pet', 'user'])
            ->latest();

        return AdoptionResource::collection($query->paginate(10));
    }
}
