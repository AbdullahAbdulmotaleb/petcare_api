<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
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
            'type' => 'required|string',
            'title' => 'required|string',
            'city' => 'required|string',
            'location_description' => 'required|string',
            'image' => 'required|array',
            'image.*' => 'image|max:8192',
            'description' => 'required|string',
            'species' => 'nullable|string',
            'breed' => 'nullable|string',
            'sex' => 'nullable|string'
        ];
    }
}
