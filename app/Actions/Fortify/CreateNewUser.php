<?php

namespace App\Actions\Fortify;

use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Models\User;
use App\Rules\ValidRut;
use App\Support\Rut;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $customerType = $input['customer_type'] ?? CustomerType::Persona->value;

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'customer_type' => ['required', Rule::enum(CustomerType::class)],
            'rut' => [
                $customerType === CustomerType::Empresa->value ? 'required' : 'nullable',
                'string',
                'max:12',
                new ValidRut,
            ],
            'business_name' => [
                $customerType === CustomerType::Empresa->value ? 'required' : 'nullable',
                'string',
                'max:255',
            ],
            'business_activity' => [
                $customerType === CustomerType::Empresa->value ? 'required' : 'nullable',
                'string',
                'max:255',
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'role' => UserRole::Cliente,
            'customer_type' => $customerType,
            'rut' => ! empty($input['rut']) ? Rut::format($input['rut']) : null,
            'business_name' => $input['business_name'] ?? null,
            'business_activity' => $input['business_activity'] ?? null,
            'phone' => $input['phone'] ?? null,
        ]);
    }
}
