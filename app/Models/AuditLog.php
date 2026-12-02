<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'user_id',
    'user_email_snapshot',
    'user_role_snapshot',
    'action',
    'entity_type',
    'entity_id',
    'ip_address',
    'user_agent',
    'old_values',
    'new_values',
    'created_at',
])]
class AuditLog extends Model
{
    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = null;

    protected $table = 'audit_logs';

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('AuditLog bersifat append-only dan tidak dapat diperbarui.');
        });

        static::deleting(function (): void {
            throw new LogicException('AuditLog bersifat append-only dan tidak dapat dihapus.');
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $options
     */
    public function update(array $attributes = [], array $options = []): bool
    {
        throw new LogicException('AuditLog bersifat append-only dan tidak dapat diperbarui.');
    }

    public function delete(): ?bool
    {
        throw new LogicException('AuditLog bersifat append-only dan tidak dapat dihapus.');
    }

    public function forceDelete(): ?bool
    {
        throw new LogicException('AuditLog bersifat append-only dan tidak dapat dihapus.');
    }

    public function scopeAction(Builder $query, string $action): Builder
    {
        return $query->where('action', $action);
    }

    public function scopeOperationalOnly(Builder $query): Builder
    {
        return $query
            ->where('action', 'not like', 'auth.%')
            ->where('action', 'not like', 'security.%')
            ->where('action', 'not like', 'system.%')
            ->where('action', '!=', 'user.reset_security');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
