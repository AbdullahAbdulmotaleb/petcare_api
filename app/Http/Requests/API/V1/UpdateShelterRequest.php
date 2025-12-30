<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShelterRequest extends FormRequest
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
        $shelter = $this->route('shelter');
        $id = is_object($shelter) ? $shelter->id : $shelter;

        return [
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|unique:shelters,phone,' . $id . '|max:255',
            'city' => 'sometimes|string|max:255',
            'address' => 'sometimes|string|max:255',
            'description' => 'sometimes|string|max:255',
            'google_maps_link' => 'sometimes|string|max:255',
            'work_hours' => 'sometimes|array',
            'work_hours.*.day' => 'sometimes|string',
            'work_hours.*.from' => 'sometimes|string',
            'work_hours.*.to' => 'sometimes|string',
            'image' => 'sometimes|array',
            'image.*' => 'image|max:8192',
        ];
    }
}
