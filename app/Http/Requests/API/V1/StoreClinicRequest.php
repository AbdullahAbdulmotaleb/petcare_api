<?php

namespace App\Http\Requests\API\V1;

use App\Models\Clinic;
use Illuminate\Foundation\Http\FormRequest;

class StoreClinicRequest extends FormRequest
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
            'description' => 'required|string',
            'years_of_experience' => 'nullable|string',
            'phone' => 'required|string|unique:clinics,phone',
            'city' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'google_maps_link' => 'nullable|string|max:255',
            'work_hours' => 'required|array',
            'work_hours.*.day' => 'required|string',
            'work_hours.*.from' => 'required|string',
            'work_hours.*.to' => 'required|string',
            'services' => 'required|array',
            'services.*' => 'string|max:255',
            'image' => 'nullable|image|max:8192', // up to 8MB, matches ImageService
        ];
    }

}
