<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nip' => $this->nip,
            'nama_lengkap' => $this->nama_lengkap,
            'jabatan' => $this->jabatan,
            'email' => $this->email,
            'role' => $this->role instanceof \BackedEnum ? $this->role->value : (string) $this->role,
            'is_active' => $this->is_active,
            'must_change_password' => $this->must_change_password,
            'two_factor_confirmed' => $this->two_factor_confirmed_at !== null,
            'last_login' => $this->last_login?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
