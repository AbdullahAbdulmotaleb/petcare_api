<?php

namespace App\Http\Requests\API\V1;

use App\Enums\RolesEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        $userId = $this->route('user') instanceof \App\Models\User ? $this->route('user')->id : $this->route('user');

        return [
            'name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('users', 'name')->ignore($userId),
            ],
            'email' => [
                'sometimes',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => 'sometimes|string|min:8|max:255|confirmed',
            'current_password' => 'required_with:password|string',
            'phone' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('users', 'phone')->ignore($userId),
            ],
            'city' => 'sometimes|string|max:255',
            'address' => 'sometimes|string|max:255',
            'avatar' => 'sometimes|image|max:8192',
            'role' => [
                'sometimes',
                'string',
                Rule::in(array_column(RolesEnum::cases(), 'value')),
            ],
        ];
    }
}

