<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePetRequest extends FormRequest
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
            "name" => "sometimes|string|max:255",
            "species" => "sometimes|string|max:255",
            "breed" => "sometimes|string|max:255",
            "sex" => "sometimes|string|max:255",
            "age" => "sometimes|string|max:255",
            "description" => "sometimes|string",
            "size" => "sometimes|string|max:255",
            "color" => "sometimes|string|max:255",
            "vaccinated" => "sometimes|boolean",
            "neutered" => "sometimes|boolean",
            "good_with_kids" => "sometimes|boolean",
            "good_with_pets" => "sometimes|boolean",
            "health_status" => "sometimes|string|max:255",
            "images" => "sometimes|array",
            "images.*" => "image|max:8192",
            //"status" => "sometimes|string|max:255",
        ];
    }
}
