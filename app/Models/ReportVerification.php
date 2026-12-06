<?php

namespace App\Models;

use App\Enums\ReportType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'verification_code',
    'tahun_anggaran',
    'report_type',
    'summary_snapshot',
    'payload_sha256',
    'issued_by',
    'issued_at',
    'revoked_at',
    'revoked_by',
    'revoke_reason',
])]
class ReportVerification extends Model
{
    protected $table = 'report_verifications';

    protected function casts(): array
    {
        return [
            'tahun_anggaran' => 'integer',
            'report_type' => ReportType::class,
            'summary_snapshot' => 'array',
            'issued_by' => 'integer',
            'revoked_by' => 'integer',
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function scopeRevoked(Builder $query): Builder
    {
        return $query->whereNotNull('revoked_at');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }
}
