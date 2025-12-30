<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\V1\ShelterFilter;
use App\Http\Requests\API\V1\ModerateShelterRequest;
use App\Http\Requests\API\V1\StoreShelterRequest;
use App\Http\Requests\API\V1\UpdateShelterRequest;
use App\Http\Resources\API\V1\ShelterResource;
use App\Models\Shelter;
use App\Services\ImageService;
use App\Services\NotificationService;
use App\Traits\ApiResponses;
use Illuminate\Http\Request;
use Log;

class ShelterController extends Controller
{
    use ApiResponses;

    protected ImageService $imageService;
    protected NotificationService $notificationService;

    public function __construct(ImageService $imageService, NotificationService $notificationService)
    {
        $this->imageService = $imageService;
        $this->notificationService = $notificationService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, ShelterFilter $filters)
    {
        $user = $request->user();

        $query = Shelter::query()
            ->visibleFor($user)
            ->filter($filters)
            ->with('user')
            ->latest();

        return ShelterResource::collection($query->paginate(10));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreShelterRequest $request)
    {
        $this->authorize('create', Shelter::class);
        $validated = $request->validated();

        $validated['user_id'] = $request->user()->id;

        if ($request->hasFile('image')) {
            // Image is sent as array from frontend, get the first element
            $imageFiles = $request->file('image');
            $newImageFile = is_array($imageFiles) ? $imageFiles[0] : $imageFiles;
            
            $path = $this->imageService->uploadImage($newImageFile, 'shelters/images');
            $validated['image'] = [$path];
        }

        $shelter = Shelter::create($validated);

        return $this->success(

            'Shelter created successfully',
            [
                'shelter' => new ShelterResource($shelter->load('user')),
            ]

        );
    }

    /**
     * Display the specified resource.
     */
    public function show(Shelter $shelter)
    {
        $this->authorize('view', $shelter);
        $shelter->load('user');

        return $this->success(
            'Shelter retrieved successfully',
            [
                'shelter' => new ShelterResource($shelter->load('user')),
            ]
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateShelterRequest $request, Shelter $shelter)
    {
        $this->authorize('update', $shelter);
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            $currentImages = $shelter->image ?? [];
            $oldPath = isset($currentImages[0]) ? $currentImages[0] : null;

            // Image is sent as array from frontend, get the first element
            $imageFiles = $request->file('image');
            $newImageFile = is_array($imageFiles) ? $imageFiles[0] : $imageFiles;
            
            $path = $this->imageService->replaceImage($newImageFile, $oldPath, 'shelters/images');
            $validated['image'] = [$path];
        }

        $shelter->update($validated);

        return $this->success(
            'Shelter updated successfully',
            [
                'shelter' => new ShelterResource($shelter->load('user')),
            ]
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Shelter $shelter)
    {
        $this->authorize('delete', $shelter);

        $shelter->delete();

        Log::info('Shelter deleted successfully', [
            'shelter_id' => $shelter->id,
        ]);

        return $this->success(
            'Shelter deleted successfully',
            []
        );


    }

    public function restore(string $shelterId)
    {

        $shelter = Shelter::withTrashed()->findOrFail($shelterId);


        $this->authorize('restore', $shelter);

        $shelter->restore();

        return $this->success(
            'Report restored successfully',
            new ShelterResource($shelter)
        );


    }

    public function forceDelete(string $shelterId)
    {
        $shelter = Shelter::withTrashed()->findOrFail($shelterId);
        $this->authorize('forceDelete', $shelter);

        $shelter->forceDelete();

        return $this->success(
            'Shelter force deleted successfully',
            []
        );

    }

    public function moderate(ModerateShelterRequest $request, Shelter $shelter)
    {
        $this->authorize('moderate', $shelter);
        $validated = $request->validated();
        $shelter->moderator_id = $request->user()->id;

        $shelter->moderation_status = $validated['moderation_status'];
        $shelter->moderation_reason = $validated['moderation_reason'] ?? null;
        $shelter->moderation_date = now();

        if ($validated['moderation_status'] === 'escalated') {
            $shelter->escalated_at = now();
            $shelter->escalated_to = $validated['escalated_to'];
        } else {
            $shelter->escalated_at = null;
            $shelter->escalated_to = null;
        }

        $shelter->save();

        $this->notificationService->notifyUserOnShelterModerated($shelter);

        return $this->success(
            new ShelterResource($shelter->load('user')),
            'Shelter moderated successfully'
        );
    }

    /**
     * Get pending shelters for moderation (authenticated moderators/admins only)
     */
    public function pending(Request $request)
    {
        $this->authorize('viewAny', Shelter::class);
        
        $query = Shelter::query()
            ->where('moderation_status', 'pending')
            ->with('user')
            ->latest();

        return ShelterResource::collection($query->paginate(10));
    }
    /**
     * Get shelters owned by the authenticated user.
     */
    public function myShelters(Request $request)
    {
        $user = $request->user();

        $query = Shelter::query()
            ->where('user_id', $user->id)
            ->with('user')
            ->latest();

        return ShelterResource::collection($query->paginate(10));
    }
}
