<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReportRequest extends FormRequest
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
            'type' => 'sometimes|string',
            'title' => 'sometimes|string',
            'city' => 'sometimes|string',
            'location_description' => 'sometimes|string',
            'image' => 'sometimes|array',
            'image.*' => 'image|max:8192',
            'description' => 'sometimes|string',
            'species' => 'sometimes|string',
            'breed' => 'sometimes|string',
            'sex' => 'sometimes|string'
        ];
    }
}
