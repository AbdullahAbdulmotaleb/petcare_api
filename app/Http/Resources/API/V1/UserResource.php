<?php

namespace App\Http\Resources\API\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Services\ImageService;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageService = app(ImageService::class);
        return [
            'type' => 'user',
            'id' => $this->id, // Cast to int for Flutter compatibility
            'attributes' => [
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
                'city' => $this->city,
                'address' => $this->address,
                'role' => $this->role,
                'is_locked' => $this->is_locked,
                'login_attempts' => $this->login_attempts,
                'last_login_at' => $this->last_login_at?->toIso8601String(),
                'deletion_grace_period_ends_at' => $this->deletion_grace_period_ends_at?->toIso8601String(),
                'avatar' => $this->avatar,
                'avatar_url' => $imageService->getImageUrl($this->avatar),
                //'last_login_ip' => $this->last_login_ip,
                // metadata
                'created_at' => $this->created_at?->toIso8601String(),
                'updated_at' => $this->updated_at?->toIso8601String(),
                'deleted_at' => $this->deleted_at?->toIso8601String(),
                'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            ],
        ];
    }
}
