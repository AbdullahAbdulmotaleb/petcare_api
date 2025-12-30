<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Foundation\Http\FormRequest;

class StorePetRequest extends FormRequest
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
            "name" => "required|string|max:255",
            "species" => "required|string|max:255",
            "breed" => "required|string|max:255",
            "sex" => "required|string|max:255",
            "age" => "required|string|max:255",
            "description" => "required|string",
            "size" => "nullable|string|max:255",
            "color" => "nullable|string|max:255",
            "vaccinated" => "nullable|boolean",
            "neutered" => "nullable|boolean",
            "good_with_kids" => "nullable|boolean",
            "good_with_pets" => "nullable|boolean",
            "health_status" => "nullable|string|max:255",
            "images" => "required|array",
            "images.*" => "image|max:8192",
            //"status" => "required|string|max:255",

        ];
    }
}
