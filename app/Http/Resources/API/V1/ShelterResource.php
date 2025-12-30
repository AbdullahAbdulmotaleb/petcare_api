<?php

namespace App\Http\Resources\API\V1;

use App\Models\Shelter;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Shelter */
class ShelterResource extends JsonResource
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

        $images = is_array($this->image) ? $this->image : [];

        return [
            'type' => 'shelter',
            'id' => $this->id,
            'attributes' => [
                'name' => $this->name,
                'phone' => $this->phone,
                'city' => $this->city,
                'address' => $this->address,
                'description' => $this->description,
                'google_maps_link' => $this->google_maps_link,
                'work_hours' => $this->work_hours,

                'images' => $images,
                'image_urls' => $imageService->getImageUrls($images),

                'moderation_status' => $this->moderation_status,
                'moderation_reason' => $this->moderation_reason,
                'moderation_date' => $this->moderation_date?->toIso8601String(),
                'escalated_at' => $this->escalated_at?->toIso8601String(),

                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
            ],
            'relationships' => [
                'user' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
            ],
        ];
    }
}
