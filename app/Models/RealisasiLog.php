<?php

namespace App\Models;

use App\Enums\TahapPencairan;
use App\Infrastructure\Anggaran\MoneyCast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'renja_id',
    'tanggal_realisasi',
    'serapan_sebelum',
    'serapan_sesudah',
    'selisih_realisasi',
    'tahap_pencairan',
    'catatan',
    'created_by',
])]
class RealisasiLog extends Model
{
    protected $table = 'realisasi_logs';

    protected function casts(): array
    {
        return [
            'renja_id' => 'integer',
            'tanggal_realisasi' => 'immutable_date',
            'serapan_sebelum' => MoneyCast::class,
            'serapan_sesudah' => MoneyCast::class,
            'selisih_realisasi' => MoneyCast::class,
            'tahap_pencairan' => TahapPencairan::class,
        ];
    }

    public function scopeForRenja(Builder $query, int $renjaId): Builder
    {
        return $query->where('renja_id', $renjaId)->orderByDesc('tanggal_realisasi')->orderByDesc('id');
    }

    public function scopeForPeriode(Builder $query, string $startDate, string $endDate): Builder
    {
        return $query
            ->whereDate('tanggal_realisasi', '>=', $startDate)
            ->whereDate('tanggal_realisasi', '<=', $endDate);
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
