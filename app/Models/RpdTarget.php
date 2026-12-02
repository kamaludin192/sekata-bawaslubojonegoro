<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahun_anggaran',
    'bulan',
    'target_kumulatif_persen',
    'updated_by',
])]
class RpdTarget extends Model
{
    /** @var list<string> */
    public const DEFAULT_CURVE = [
        '5.00',
        '12.00',
        '20.00',
        '28.00',
        '36.00',
        '45.00',
        '54.00',
        '63.00',
        '72.00',
        '82.00',
        '91.00',
        '100.00',
    ];

    protected $table = 'rpd_targets';

    protected function casts(): array
    {
        return [
            'tahun_anggaran' => 'integer',
            'bulan' => 'integer',
            'target_kumulatif_persen' => 'decimal:2',
        ];
    }

    public function scopeForTahun(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun_anggaran', $tahun)->orderBy('bulan');
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class, 'tahun_anggaran', 'tahun');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
