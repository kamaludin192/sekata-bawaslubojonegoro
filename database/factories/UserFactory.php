<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nip' => fake()->numerify('##################'),
            'nama_lengkap' => fake()->name(),
            'jabatan' => 'Staf Pelaksana',
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('Bawaslu2026!Secure'),
            'role' => UserRole::User,
            'is_active' => true,
            'must_change_password' => true,
            'failed_login_attempts' => 0,
        ];
    }

    public function master(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Master,
            'jabatan' => 'Pimpinan Bawaslu',
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Admin,
            'jabatan' => 'Administrator Tunggal & Notulen',
        ]);
    }
}
