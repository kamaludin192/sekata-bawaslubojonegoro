<?php

namespace App\Models;

use App\Enums\StatusLembar;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'tahun_anggaran',
    'kode_butir',
    'nomor_lembar',
    'tanggal_catat',
    'pengusul_nama',
    'jabatan_pengusul',
    'pokok_bahasan',
    'catatan_notulen',
    'status_lembar',
    'created_by',
])]
class NotulenLembarPleno extends Model
{
    use SoftDeletes;

    protected $table = 'notulen_lembar_pleno';

    protected function casts(): array
    {
        return [
            'tahun_anggaran' => 'integer',
            'tanggal_catat' => 'date',
            'status_lembar' => StatusLembar::class,
        ];
    }

    public function scopeForTahunAnggaran(Builder $query, int $tahun): Builder
    {
        return $query->where('tahun_anggaran', $tahun);
    }

    public function scopeStatus(Builder $query, StatusLembar $status): Builder
    {
        return $query->where('status_lembar', $status->value);
    }

    public function scopeNomorLembar(Builder $query, string $nomorLembar): Builder
    {
        return $query->where('nomor_lembar', $nomorLembar);
    }

    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        $term = '%'.trim($keyword).'%';

        return $query->where(function (Builder $sub) use ($term): void {
            $sub->where('kode_butir', 'like', $term)
                ->orWhere('nomor_lembar', 'like', $term)
                ->orWhere('pokok_bahasan', 'like', $term)
                ->orWhere('pengusul_nama', 'like', $term)
                ->orWhere('catatan_notulen', 'like', $term);
        });
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class, 'tahun_anggaran', 'tahun');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function keputusanPleno(): HasOne
    {
        return $this->hasOne(KeputusanPleno::class, 'notulen_id');
    }
}
