<?php

namespace App\Enums;

enum UserRole: string
{
    case Master = 'Master';
    case Admin = 'Admin';
    case User = 'User';

    public function label(): string
    {
        return match ($this) {
            self::Master => 'Pimpinan (Master)',
            self::Admin => 'Administrator Tunggal & Notulen',
            self::User => 'Staf Pelaksana',
        };
    }
}
