<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'min:7', 'max:32'],
            'role' => ['required', Rule::enum(UserRole::class)->only([UserRole::Owner, UserRole::Driver])],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.required' => 'Please pick how you want to use ParkEasy.',
            'role.Illuminate\\Validation\\Rules\\Enum' => 'The selected role is invalid.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validatedData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        return [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => UserRole::from((int) $data['role']),
            'password' => $data['password'],
        ];
    }

    /**
     * Persist the validated user data and return the new model.
     */
    public function persist(): User
    {
        $payload = $this->validatedData();

        return User::create([
            'name' => $payload['name'],
            'email' => $payload['email'],
            'phone' => $payload['phone'],
            'role' => $payload['role'],
            'password' => $payload['password'],
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function ensureRoleIsAllowed(): void
    {
        $role = $this->input('role');

        if ($role === null) {
            return;
        }

        if (! in_array((int) $role, [UserRole::Owner->value, UserRole::Driver->value], true)) {
            throw ValidationException::withMessages([
                'role' => 'Admin accounts cannot be self-registered.',
            ]);
        }
    }
}
