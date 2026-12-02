<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $target = $this->route('user');
        if ($actor === null || ! $target instanceof \App\Models\User) {
            return false;
        }

        $newRole = \App\Enums\UserRole::tryFrom((string) $this->input('role'));

        return $actor->can('update', [$target, $newRole]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nip' => ['nullable', 'string', 'max:30'],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'jabatan' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['required', 'boolean'],
            'actor_password' => ['nullable', 'string'],
            'actor_totp_code' => ['nullable', 'string', 'max:32'],
        ];
    }
}
