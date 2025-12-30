<?php

namespace App\Http\Resources\API\V1;

use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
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
            'type' => 'message',
            'id' => $this->id,
            'attributes' => [
                'conversation_id' => $this->conversation_id,
                'sender_id' => $this->sender_id,
                'body' => $this->body,
                'image_url' => $this->imageUrl ? $imageService->getImageUrl($this->imageUrl) : null,
                'read_at' => $this->read_at?->toIso8601String(),
                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
            ],
            'relationships' => [
                'sender' => $this->whenLoaded('sender', fn () => new UserResource($this->sender)),
            ],
        ];
    }
}
