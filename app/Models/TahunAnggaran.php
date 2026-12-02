<?php

namespace App\Models;

use App\Enums\TahunAnggaranStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tahun',
    'label',
    'status',
    'created_by',
])]
class TahunAnggaran extends Model
{
    protected $table = 'tahun_anggarans';

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'status' => TahunAnggaranStatus::class,
        ];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('tahun');
    }

    public function scopeWithStatus(Builder $query, TahunAnggaranStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rpdTargets(): HasMany
    {
        return $this->hasMany(RpdTarget::class, 'tahun_anggaran', 'tahun')->orderBy('bulan');
    }

    public function programKerja(): HasMany
    {
        return $this->hasMany(ProgramKerja::class, 'tahun_anggaran', 'tahun');
    }

    public function renjaKegiatan(): HasMany
    {
        return $this->hasMany(RenjaKegiatan::class, 'tahun_anggaran', 'tahun');
    }
}
