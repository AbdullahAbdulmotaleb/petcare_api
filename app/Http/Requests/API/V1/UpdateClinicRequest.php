<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClinicRequest extends FormRequest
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
        $clinic = $this->route('clinic');
        $id = is_object($clinic) ? $clinic->id : $clinic;

        return [
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'years_of_experience' => 'sometimes|string',
            'phone' => 'sometimes|string|unique:clinics,phone,' . $id,
            'city' => 'sometimes|string|max:255',
            'address' => 'sometimes|string|max:255',
            'google_maps_link' => 'sometimes|string|max:255',
            'work_hours' => 'sometimes|array',
            'work_hours.*.day' => 'sometimes|string',
            'work_hours.*.from' => 'sometimes|string',
            'work_hours.*.to' => 'sometimes|string',
            'services' => 'sometimes|array',
            'services.*' => 'string|max:255',
            'image' => 'sometimes|image|max:8192', // up to 8MB, matches ImageService
        ];
    }
}
