<?php

namespace App\Models;

use App\Enums\KelompokAnggaran;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'tahun_anggaran',
    'program_id',
    'kode_kegiatan',
    'nama_kegiatan',
    'kelompok_anggaran',
    'tipe_kegiatan',
    'tanggal_kegiatan',
    'pagu_semula',
    'pagu',
    'serapan',
    'tahap_pencairan',
    'status_kegiatan',
])]
class RenjaKegiatan extends Model
{
    use SoftDeletes;

    protected $table = 'renja_kegiatan';

    protected function casts(): array
    {
        return [
            'tahun_anggaran' => 'integer',
            'program_id' => 'integer',
            'tanggal_kegiatan' => 'immutable_date',
            'pagu_semula' => 'decimal:2',
            'pagu' => 'decimal:2',
            'serapan' => 'decimal:2',
            'kelompok_anggaran' => KelompokAnggaran::class,
            'tahap_pencairan' => TahapPencairan::class,
            'status_kegiatan' => RenjaStatus::class,
        ];
    }

    public function scopeForTahunAnggaran(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun_anggaran', $tahun);
    }

    public function scopeStatus(Builder $query, RenjaStatus $status): Builder
    {
        return $query->where('status_kegiatan', $status->value);
    }

    public function scopeKelompok(Builder $query, KelompokAnggaran $kelompok): Builder
    {
        return $query->where('kelompok_anggaran', $kelompok->value);
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query
            ->whereNotNull('tanggal_kegiatan')
            ->orderBy('tanggal_kegiatan')
            ->orderBy('kode_kegiatan');
    }

    public function scopeUnscheduled(Builder $query): Builder
    {
        return $query
            ->whereNull('tanggal_kegiatan')
            ->orderBy('kode_kegiatan');
    }

    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        $term = '%'.trim($keyword).'%';

        return $query->where(function (Builder $sub) use ($term): void {
            $sub->where('kode_kegiatan', 'like', $term)
                ->orWhere('nama_kegiatan', 'like', $term)
                ->orWhere('tipe_kegiatan', 'like', $term);
        });
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class, 'tahun_anggaran', 'tahun');
    }

    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class, 'program_id');
    }
}
