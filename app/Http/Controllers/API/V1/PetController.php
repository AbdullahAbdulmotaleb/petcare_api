<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\V1\PetFilter;
use App\Http\Requests\API\V1\StorePetRequest;
use App\Http\Requests\API\V1\UpdatePetRequest;
use App\Http\Resources\API\V1\PetResource;
use App\Models\Pet;
use App\Services\ImageService;
use App\Traits\ApiResponses;
use Illuminate\Http\Request;

class PetController extends Controller
{
    use ApiResponses;

    protected ImageService $imageService;

    public function __construct(ImageService $imageService)
    {
        $this->imageService = $imageService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, PetFilter $filters)
    {
        return PetResource::collection(Pet::filter($filters)->paginate(10));

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePetRequest $request)
    {
        $this->authorize('create', Pet::class);
        $validatedData = $request->validated();

        $validatedData['user_id'] = $request->user()->id;

        if ($request->hasFile('images')) {
            $paths = $this->imageService->uploadImages($request->file('images'), 'pet/images');
            $validatedData['images'] = $paths;

        }

        $pet = Pet::create($validatedData);
        return new PetResource($pet);
    }

    /**
     * Display the specified resource.
     */
    public function show(Pet $pet)
    {
        $this->authorize('view', $pet);
        return new PetResource($pet);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePetRequest $request, Pet $pet)
    {
        $this->authorize('update', $pet);
        $validatedData = $request->validated();


        if ($request->hasFile('images')) {
            // delete existing images
            $this->imageService->deleteImages($pet->images ?? []);

            // upload new ones
            $paths = $this->imageService->uploadImages($request->file('images'), 'pet/images');
            $validatedData['images'] = $paths;
        }

        $pet->update($validatedData);
        return new PetResource($pet);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Pet $pet)
    {
        $this->authorize('delete', $pet);
        $pet->delete();
        return response()->noContent();
    }

    public function restore(string $pet_id)
    {

        $pet = Pet::withTrashed()->findOrFail($pet_id);


        $this->authorize('restore', $pet);

        $pet->restore();

        return $this->success(
            'Pet restored successfully',
            new PetResource($pet)
        );


    }

    public function forceDelete(string $pet_id)
    {
        $pet = Pet::withTrashed()->findOrFail($pet_id);
        $this->authorize('forceDelete', $pet);

        // Delete images from storage
        $this->imageService->deleteImages($pet->images ?? []);

        $pet->forceDelete();

        return $this->success(
            'Pet force deleted successfully',
            []
        );
    }
}
