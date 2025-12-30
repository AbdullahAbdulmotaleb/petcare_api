<?php

namespace App\Http\Resources\API\V1;

use App\Models\Pet;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Pet */
class PetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ImageService $imageService */
        $imageService = app(ImageService::class);

        return [
            'type' => 'pet',
            'id' => (int) $this->id,
            'attributes' => [
                'name' => $this->name,
                'species' => $this->species,
                'breed' => $this->breed,
                'sex' => $this->sex,
                'age' => $this->age,
                'size' => $this->size,
                'color' => $this->color,
                'health_status' => $this->health_status,
                'vaccinated' => (bool) $this->vaccinated,
                'neutered' => (bool) $this->neutered,
                'good_with_kids' => (bool) $this->good_with_kids,
                'good_with_pets' => (bool) $this->good_with_pets,
                'description' => $this->description,
                'status' => $this->status,

                'main_image' => $this->main_image,
                'main_image_url' => $imageService->getImageUrl($this->main_image),
                'images' => $this->images,
                'image_urls' => $this->images ? $imageService->getImageUrls($this->images) : [],

                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
            ],
            'relationships' => [
                'owner' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
            ],
        ];
    }
}
