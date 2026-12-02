<?php

namespace App\Models;

use App\Enums\ProgramStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'tahun_anggaran',
    'kode_program',
    'nama_program',
    'penanggung_jawab',
    'target_output',
    'capaian_persen',
    'status_program',
    'keterangan',
])]
class ProgramKerja extends Model
{
    use SoftDeletes;

    protected $table = 'program_kerja';

    protected function casts(): array
    {
        return [
            'tahun_anggaran' => 'integer',
            'capaian_persen' => 'integer',
            'status_program' => ProgramStatus::class,
        ];
    }

    public function scopeForTahunAnggaran(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun_anggaran', $tahun);
    }

    public function scopeStatus(Builder $query, ProgramStatus $status): Builder
    {
        return $query->where('status_program', $status->value);
    }

    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        $term = '%'.trim($keyword).'%';

        return $query->where(function (Builder $sub) use ($term): void {
            $sub->where('kode_program', 'like', $term)
                ->orWhere('nama_program', 'like', $term)
                ->orWhere('penanggung_jawab', 'like', $term);
        });
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class, 'tahun_anggaran', 'tahun');
    }

    public function renjaKegiatan(): HasMany
    {
        return $this->hasMany(RenjaKegiatan::class, 'program_id');
    }
}
