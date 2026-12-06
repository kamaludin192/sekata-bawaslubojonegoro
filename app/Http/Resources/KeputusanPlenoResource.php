<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\KeputusanPleno
 */
class KeputusanPlenoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'kode_pleno' => $this->kode_pleno,
            'tahun_anggaran' => $this->tahun_anggaran,
            'notulen_id' => $this->notulen_id,
            'asal_usulan' => $this->asal_usulan,
            'nomor_sidang' => $this->nomor_sidang,
            'tanggal_rapat' => $this->tanggal_rapat?->toDateString(),
            'isi_keputusan' => $this->isi_keputusan,
            'pelaksana_id' => $this->pelaksana_id,
            'pelaksana' => $this->relationLoaded('pelaksana') && $this->pelaksana !== null
                ? [
                    'id' => $this->pelaksana->id,
                    'nama_lengkap' => $this->pelaksana->nama_lengkap,
                    'jabatan' => $this->pelaksana->jabatan,
                ]
                : null,
            'tenggat_waktu' => $this->tenggat_waktu?->toDateString(),
            'status_tindak_lanjut' => $this->status_tindak_lanjut instanceof \BackedEnum
                ? $this->status_tindak_lanjut->value
                : (string) $this->status_tindak_lanjut,
            'has_lampiran_bukti' => $this->lampiran_bukti !== null,
            'lampiran_original_name' => $this->lampiran_original_name,
            'lampiran_mime' => $this->lampiran_mime,
            'catatan_penyelesaian' => $this->catatan_penyelesaian,
            'is_mine' => $user !== null && $this->pelaksana_id === $user->id,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
