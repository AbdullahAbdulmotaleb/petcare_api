<?php

namespace App\Http\Resources\API\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $lastMessage = $this->whenLoaded('lastMessage', function () {
            return new MessageResource($this->lastMessage);
        });

        return [
            'type' => 'conversation',
            'id' => $this->id,
            'attributes' => [
                'type' => $this->type,
                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
            ],
            'relationships' => [
                'participants' => UserResource::collection($this->whenLoaded('participants')),
                'last_message' => $lastMessage,
            ],
        ];
    }
}