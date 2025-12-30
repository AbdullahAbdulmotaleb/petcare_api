<?php

namespace App\Http\Resources\API\V1;

use App\Models\Report;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Report */
class ReportResource extends JsonResource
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
            'type' => 'report',
            'id' => $this->id,
            'attributes' => [
                'type' => $this->type,
                'title' => $this->title,
                'city' => $this->city,
                'location_description' => $this->location_description,
                'description' => $this->description,
                'species' => $this->species,
                'breed' => $this->breed,
                'sex' => $this->sex,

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
                'reporter' => $this->whenLoaded('reporter', fn () => new UserResource($this->reporter)),
            ],
        ];
    }
}
