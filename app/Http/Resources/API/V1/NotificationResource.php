<?php

namespace App\Http\Resources\API\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'user_id'   => $this->user_id,
            'title'     => $this->title,
            'type'      => $this->type,
            'body'      => $this->body,
            'data'      => $this->data,        // casted to array in model
            'is_read'   => !is_null($this->read_at),
            'read_at'   => $this->read_at,
            'created_at'=> $this->created_at,
            'updated_at'=> $this->updated_at,
        ];
    }
}