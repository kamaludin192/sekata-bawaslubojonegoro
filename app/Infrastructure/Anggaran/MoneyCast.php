<?php

namespace App\Infrastructure\Anggaran;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * SQLite stores `decimal(15,2)` columns with NUMERIC affinity, i.e. as REAL.
 * PHP's default `(string)` cast of a float only keeps 14 significant digits,
 * which silently rounds large rupiah amounts. Formatting through
 * `number_format()` recovers the exact two-decimal value because an IEEE-754
 * double guarantees 15 significant decimal digits of round-trip accuracy.
 *
 * All arithmetic still happens in bcmath via {@see MoneyDecimal}; this cast
 * only governs the storage boundary.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
final class MoneyCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return MoneyDecimal::normalize(
            number_format((float) $value, MoneyDecimal::SCALE, '.', ''),
        );
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return MoneyDecimal::normalize((string) $value);
    }
}
