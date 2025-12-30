<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Foundation\Http\FormRequest;

class ModerateAdoptionRequest extends FormRequest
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
            'moderation_status' => 'required|string|in:approved,rejected,escalated',
            'moderation_reason' => 'required_if:moderation_status,rejected,escalated|string|max:255',
            'escalated_to' => 'required_if:moderation_status,escalated|integer|exists:users,id',
        ];
    }

   
}
