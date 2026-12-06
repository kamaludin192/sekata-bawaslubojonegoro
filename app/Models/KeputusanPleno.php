<?php

namespace App\Models;

use App\Enums\StatusPleno;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'kode_pleno',
    'tahun_anggaran',
    'notulen_id',
    'asal_usulan',
    'nomor_sidang',
    'tanggal_rapat',
    'isi_keputusan',
    'pelaksana_id',
    'tenggat_waktu',
    'status_tindak_lanjut',
    'lampiran_bukti',
    'lampiran_original_name',
    'lampiran_mime',
    'catatan_penyelesaian',
    'created_by',
])]
class KeputusanPleno extends Model
{
    use SoftDeletes;

    protected $table = 'keputusan_pleno';

    protected function casts(): array
    {
        return [
            'tahun_anggaran' => 'integer',
            'tanggal_rapat' => 'date',
            'tenggat_waktu' => 'date',
            'status_tindak_lanjut' => StatusPleno::class,
        ];
    }

    public function scopeForTahunAnggaran(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun_anggaran', $tahun);
    }

    public function scopeStatus(Builder $query, StatusPleno $status): Builder
    {
        return $query->where('status_tindak_lanjut', $status->value);
    }

    public function scopeNomorSidang(Builder $query, string $nomorSidang): Builder
    {
        return $query->where('nomor_sidang', $nomorSidang);
    }

    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        $term = '%'.trim($keyword).'%';

        return $query->where(function (Builder $sub) use ($term): void {
            $sub->where('kode_pleno', 'like', $term)
                ->orWhere('nomor_sidang', 'like', $term)
                ->orWhere('isi_keputusan', 'like', $term)
                ->orWhere('asal_usulan', 'like', $term);
        });
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class, 'tahun_anggaran', 'tahun');
    }

    public function notulen(): BelongsTo
    {
        return $this->belongsTo(NotulenLembarPleno::class, 'notulen_id');
    }

    public function pelaksana(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelaksana_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
