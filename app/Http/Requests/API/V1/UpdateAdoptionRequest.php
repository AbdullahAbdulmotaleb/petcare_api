<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAdoptionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //'moderation_reason' => 'sometimes|string|max:255',
            'title' => 'sometimes|string|max:255',
            'requirements' => 'sometimes|string',
            
            // Pet Fields
            "name" => "sometimes|string|max:255",
            "species" => "sometimes|string|max:255",
            "breed" => "sometimes|string|max:255",
            "sex" => "sometimes|string|max:255",
            "age" => "sometimes|string|max:255",
            "description" => "sometimes|string",
            "size" => "nullable|string|max:255",
            "color" => "nullable|string|max:255",
            "vaccinated" => "nullable|boolean",
            "neutered" => "nullable|boolean",
            "good_with_kids" => "nullable|boolean",
            "good_with_pets" => "nullable|boolean",
            "health_status" => "nullable|string|max:255",
            "images" => "nullable|array",
            "images.*" => "image|max:8192",
        ];
    }
}
