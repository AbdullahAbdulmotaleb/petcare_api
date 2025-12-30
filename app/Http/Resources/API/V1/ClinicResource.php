<?php

namespace App\Http\Resources\API\V1;

use App\Models\Clinic;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Clinic */
class ClinicResource extends JsonResource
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
            'type' => 'clinic',
            'id' => $this->id,
            'attributes' => [
                'name' => $this->name,
                'description' => $this->description,
                'years_of_experience' => $this->years_of_experience,
                'phone' => $this->phone,
                'city' => $this->city,
                'address' => $this->address,
                'google_maps_link' => $this->google_maps_link,
                'work_hours' => $this->work_hours,
                'services' => $this->services,

                'images' => $images,
                'image_urls' => $imageService->getImageUrls($images),

                'moderation_status' => $this->moderation_status,
                'moderation_reason' => $this->moderation_reason,
                'moderation_date' => $this->moderation_date?->toIso8601String(),
                'escalated_at' => $this->escalated_at?->toIso8601String(),
                'escalated_to' => $this->escalated_to,

                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
            ],
            'relationships' => [
                'user' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
            ],
        ];
    }
}
