<?php

namespace App\Http\Requests\API\V1;

use App\Enums\RolesEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminStoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Authorization is handled in the controller via policies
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
            'name' => 'required|string|max:15|regex:/^[a-zA-Z0-9_]+$/|unique:users,name',
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:255', 'unique:users,phone'],
            'city' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'role' => [
                'required',
                'string',
                Rule::in([
                    RolesEnum::OWNER->value,
                    RolesEnum::VET->value,
                    RolesEnum::SHELTER->value,
                    RolesEnum::MODERATOR->value,
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Username is required.',
            'name.max' => 'Username may not be greater than 15 characters.',
            'name.alpha_dash' => 'Username may only contain letters, numbers, dashes and underscores (no spaces).',
            'name.unique' => 'This username is already taken.',
            'email.required' => 'Email is required.',
            'email.email' => 'Email is invalid.',
            'email.unique' => 'Email is already in use.',
            'password.required' => 'Password is required.',
            'password.confirmed' => 'Passwords do not match.',
            'role.required' => 'Role is required.',
            'role.in' => 'The selected role is invalid.',
            'city.required' => 'City is required.',
            'address.required' => 'Address is required.',
        ];
    }
}
