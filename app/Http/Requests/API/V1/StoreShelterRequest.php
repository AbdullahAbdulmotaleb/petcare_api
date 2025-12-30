<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreShelterRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|unique:shelters,phone|max:255',
            'city' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'description' => 'required|string|max:255',
            'google_maps_link' => 'nullable|string|max:255',
            'work_hours' => 'sometimes|array',
            'work_hours.*.day' => 'required|string',
            'work_hours.*.from' => 'required|string',
            'work_hours.*.to' => 'required|string',
            'image' => 'nullable|array',
            'image.*' => 'image|max:8192',
        ];
    }
}
