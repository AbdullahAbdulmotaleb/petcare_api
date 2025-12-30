<?php

namespace App\Http\Resources\API\V1;

use App\Models\Adoption;
use App\Models\Clinic;
use App\Models\Report;
use App\Models\Shelter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Str;

class BookmarkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $type = class_basename($this->bookmarkable_type);
        $routeSegment = Str::kebab($type);
        $relatedUrl = url("/api/v1/{$routeSegment}/{$this->bookmarkable_id}");
        
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,       // who bookmarked
            'type' => last(explode('\\', $this->bookmarkable_type)),
            'bookmarkable_id' => $this->bookmarkable_id,
            'bookmarkable' => $this->whenLoaded('bookmarkable', fn () => $this->transformBookmarkable()),
            'created_at' => $this->created_at?->toIso8601String(),

            'relationships' => [
                'bookmarkable' => [
                    'data' => [
                        'type' => strtolower($type),
                        'id' => $this->bookmarkable_id,
                    ],
                    'links' => [
                        'related' => $relatedUrl,
                    ],
                ],
            ],
            'links' => [
                'self' => url("/api/v1/bookmarks/{$this->getKey()}"),
                'related' => $relatedUrl,
            ],
        ];
    }

    /**
     * Transform the bookmarkable using the appropriate resource.
     */
    private function transformBookmarkable(): ?array
    {
        $bookmarkable = $this->bookmarkable;
        
        if (!$bookmarkable) {
            return null;
        }

        return match (true) {
            $bookmarkable instanceof Report => (new ReportResource($bookmarkable))->resolve(),
            $bookmarkable instanceof Adoption => (new AdoptionResource($bookmarkable))->resolve(),
            $bookmarkable instanceof Clinic => (new ClinicResource($bookmarkable))->resolve(),
            $bookmarkable instanceof Shelter => (new ShelterResource($bookmarkable))->resolve(),
            default => $bookmarkable->toArray(),
        };
    }
}