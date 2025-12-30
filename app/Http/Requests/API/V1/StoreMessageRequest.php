<?php

namespace App\Http\Requests\API\V1;

use App\Models\Conversation;
use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Conversation $conversation */
        $conversation = $this->route('conversation');

        return $conversation && $this->user() && $this->user()->can('sendMessage', $conversation);
    }

    public function rules(): array
    {
        return [
            'body' => ['sometimes', 'string'],
            'image' => ['sometimes', 'image', 'max:8192'], // up to 8MB, matches ImageService
        ];
    }
}
