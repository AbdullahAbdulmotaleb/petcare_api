<?php

namespace App\Http\Resources\API\V1;

use App\Models\Adoption;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Adoption */
class AdoptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'type' => 'adoption',
            'id' => (int) $this->id,
            'attributes' => [
                'pet_id' => $this->pet_id,
                'user_id' => $this->user_id,
                'title' => $this->title,
                'requirements' => $this->requirements,

                'moderation_status' => $this->moderation_status,
                'moderator_id' => $this->moderator_id,
                'moderation_reason' => $this->moderation_reason,
                'moderation_date' => $this->moderation_date?->toIso8601String(),
                'escalated_at' => $this->escalated_at?->toIso8601String(),
                'escalated_to' => $this->escalated_to,

                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
                'deleted_at' => $this->deleted_at?->toIso8601String(),
            ],
            'relationships' => [
                'pet' => $this->whenLoaded('pet', fn() => new PetResource($this->pet)),
                'user' => $this->whenLoaded('user', fn() => new UserResource($this->user)),
            ],
        ];
    }
}
