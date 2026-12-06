<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\NotulenLembarPleno
 */
class NotulenLembarPlenoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tahun_anggaran' => $this->tahun_anggaran,
            'kode_butir' => $this->kode_butir,
            'nomor_lembar' => $this->nomor_lembar,
            'tanggal_catat' => $this->tanggal_catat?->toDateString(),
            'pengusul_nama' => $this->pengusul_nama,
            'jabatan_pengusul' => $this->jabatan_pengusul,
            'pokok_bahasan' => $this->pokok_bahasan,
            'catatan_notulen' => $this->catatan_notulen,
            'status_lembar' => $this->status_lembar instanceof \BackedEnum
                ? $this->status_lembar->value
                : (string) $this->status_lembar,
            'keputusan_count' => isset($this->keputusan_pleno_count) ? (int) $this->keputusan_pleno_count : 0,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
