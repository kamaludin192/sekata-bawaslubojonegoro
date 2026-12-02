<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        if ($actor === null) {
            return false;
        }

        $role = \App\Enums\UserRole::tryFrom((string) $this->input('role'));
        if ($role !== null) {
            return $actor->can('create', [\App\Models\User::class, $role]);
        }

        return $actor->can('viewAny', \App\Models\User::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nip' => ['nullable', 'string', 'max:30'],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'jabatan' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:120', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['sometimes', 'boolean'],
            'actor_password' => ['nullable', 'string'],
            'actor_totp_code' => ['nullable', 'string', 'max:32'],
        ];
    }
}
