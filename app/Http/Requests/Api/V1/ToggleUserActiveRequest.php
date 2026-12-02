<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ToggleUserActiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $target = $this->route('user');

        return $actor !== null
            && $target instanceof \App\Models\User
            && $actor->can('toggleActive', $target);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
            'actor_password' => ['nullable', 'string'],
            'actor_totp_code' => ['nullable', 'string', 'max:32'],
        ];
    }
}
