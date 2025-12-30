<?php

namespace App\Http\Requests\API;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use App\Enums\RolesEnum;

class RegisterRequest extends FormRequest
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
            'name' => 'required|string|max:15|alpha_dash|unique:users,name',
            'email' => 'required|email|string|unique:users,email',
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'phone' => 'nullable|string',
            'city' => 'required|string',
            'address' => 'required|string',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:8192',
            'role' => [
                'required',
                'string',
                Rule::in([
                    RolesEnum::OWNER->value,
                    RolesEnum::VET->value,
                    RolesEnum::SHELTER->value
                ])
            ]

        ];
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $name = $this->input('name');

        $data = [];

        if (!is_null($email) && $email !== '') {
            $data['email'] = strtolower(trim((string) $email));
        }
        if (!is_null($name) && $name !== '') {
            $data['name'] = strtolower(trim((string) $name));
        }

        if (!empty($data)) {
            $this->merge($data);
        }
    }

    public function messages()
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
            'role.in' => 'The selected role is invalid.',
            'city.required' => 'City is required.',
            'address.required' => 'Address is required.'
        ];
    }
}
