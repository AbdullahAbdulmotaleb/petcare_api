<?php

namespace App\Http\Controllers\API\V1;

use App\Enums\ModerationStatusEnum;
use App\Enums\RolesEnum;
use App\Http\Controllers\Controller;
use App\Http\Filters\V1\ClinicFilters;
use App\Http\Requests\API\V1\ModerateClinicRequest;
use App\Http\Requests\API\V1\StoreClinicRequest;
use App\Http\Requests\API\V1\UpdateClinicRequest;
use App\Http\Resources\API\V1\ClinicResource;
use App\Models\Clinic;
use App\Services\ImageService;
use App\Services\NotificationService;
use App\Traits\ApiResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ClinicController extends Controller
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
    public function index(Request $request, ClinicFilters $filters)
    {
        $this->authorize('viewAny', Clinic::class);
        $query = Clinic::query();

        $user = $request->user();

        if (!$user || !in_array($user->role, [RolesEnum::ADMIN->value, RolesEnum::MODERATOR->value], true)) {
            $query->where('moderation_status', ModerationStatusEnum::APPROVED->value);
        }
        return ClinicResource::collection($query->with('user')->filter($filters)->latest()->paginate(10));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreClinicRequest $request)
    {

        $this->authorize('create', Clinic::class);
        $validatedData = $request->validated();
        $validatedData['user_id'] = $request->user()->id;

        if ($request->hasFile('image')) {
            $path = $this->imageService->uploadImage($request->file('image'), 'clinics/images');
            $validatedData['image'] = [$path];
        }

        $clinic = Clinic::create($validatedData);

        return new ClinicResource($clinic->load('user'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Clinic $clinic)
    {
        // Attempt to authenticate via sanctum for this request if token is present
        // This handles "optional" authentication for public routes
        if ($user = auth('sanctum')->user()) {
            auth()->setUser($user);
        }

        $this->authorize('view', $clinic);
        return new ClinicResource($clinic->load('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateClinicRequest $request, Clinic $clinic)
    {
        $this->authorize('update', $clinic);

        $validatedData = $request->validated();

        if ($request->hasFile('image')) {
            $currentImages = $clinic->image ?? [];
            $oldPath = isset($currentImages[0]) ? $currentImages[0] : null;
            $path = $this->imageService->replaceImage($request->file('image'), $oldPath, 'clinics/images');
            $validatedData['image'] = [$path];
        }

        $clinic->update($validatedData);

        return new ClinicResource($clinic);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Clinic $clinic)
    {
        $this->authorize('delete', $clinic);

        $clinic->delete();

        Log::info('Clinic deleted successfully', [
            'clinic_id' => $clinic->id,
        ]);

        return $this->success(
            'Clinic deleted successfully',
            []
        );


    }

    public function restore(string $clinicId)
    {

        $clinic = Clinic::withTrashed()->findOrFail($clinicId);


        $this->authorize('restore', $clinic);

        $clinic->restore();

        return $this->success(
            'Clinic restored successfully',
            new ClinicResource($clinic)
        );


    }

    public function forceDelete(string $clinicId)
    {
        $clinic = Clinic::withTrashed()->findOrFail($clinicId);
        $this->authorize('forceDelete', $clinic);

        // Delete images from storage
        $this->imageService->deleteImages($clinic->images ?? []);

        $clinic->forceDelete();

        return $this->success(
            'Clinic force deleted successfully',
            []
        );

    }

    public function moderate(ModerateClinicRequest $request, Clinic $clinic)
    {
        $this->authorize('moderate', $clinic);
        $validated = $request->validated();
        $clinic->moderator_id = $request->user()->id;

        $clinic->moderation_status = $validated['moderation_status'];
        $clinic->moderation_reason = $validated['moderation_reason'] ?? null;
        $clinic->moderation_date = now();

        if ($validated['moderation_status'] === 'escalated') {
            $clinic->escalated_at = now();
            $clinic->escalated_to = $validated['escalated_to'];
        } else {
            $clinic->escalated_at = null;
            $clinic->escalated_to = null;
        }

        $clinic->save();

        $this->notificationService->notifyUserOnClinicModerated($clinic);

        return $this->success(
            new ClinicResource($clinic->load('user')),
            'Clinic moderated successfully'
        );
    }

    public function pending(Request $request)
    {
        $this->authorize('viewAny', Clinic::class);

        $query = Clinic::query()
            ->where('moderation_status', 'pending')
            ->with(['user'])
            ->latest();

        return ClinicResource::collection($query->paginate(10));
    }

    /**
     * Get clinics owned by the authenticated user.
     */
    public function myClinics(Request $request)
    {
        $user = $request->user();

        $query = Clinic::query()
            ->where('user_id', $user->id)
            ->with('user')
            ->latest();

        return ClinicResource::collection($query->paginate(10));
    }
}