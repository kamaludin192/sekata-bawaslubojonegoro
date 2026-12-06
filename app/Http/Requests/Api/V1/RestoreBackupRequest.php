<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class RestoreBackupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (! $this->filled('current_password') && $this->filled('actor_password')) {
            $merge['current_password'] = $this->input('actor_password');
        }

        if (! $this->filled('totp_code') && $this->filled('actor_totp_code')) {
            $merge['totp_code'] = $this->input('actor_totp_code');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'backup_zip' => ['required', 'file', 'mimes:zip', 'max:102400'],
            'current_password' => ['required', 'string'],
            'totp_code' => ['required', 'string', 'max:64'],
        ];
    }
}
