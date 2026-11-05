<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only profile fields are accepted; role, status and password are never editable here.
     * shop_name is only a rule for sellers, so it is dropped from validated() for customers.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('customer') ?? $this->route('seller');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'phone' => ['nullable', 'string', 'max:50'],
        ];

        if ($user->isSeller()) {
            $rules['shop_name'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }
}
