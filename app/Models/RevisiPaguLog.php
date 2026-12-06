<?php

namespace App\Models;

use App\Infrastructure\Anggaran\MoneyCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'renja_id',
    'nomor_revisi',
    'pagu_sebelum',
    'pagu_sesudah',
    'keterangan',
    'created_by',
])]
class RevisiPaguLog extends Model
{
    protected $table = 'revisi_pagu_logs';

    protected function casts(): array
    {
        return [
            'renja_id' => 'integer',
            'pagu_sebelum' => MoneyCast::class,
            'pagu_sesudah' => MoneyCast::class,
        ];
    }

    public function scopeForRenja(Builder $query, int $renjaId): Builder
    {
        return $query->where('renja_id', $renjaId)->orderByDesc('id');
    }

    public function renja(): BelongsTo
    {
        return $this->belongsTo(RenjaKegiatan::class, 'renja_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
