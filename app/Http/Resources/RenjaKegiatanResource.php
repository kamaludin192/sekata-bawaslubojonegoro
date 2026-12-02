<?php

namespace App\Http\Resources;

use App\Infrastructure\Anggaran\MoneyDecimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\RenjaKegiatan
 */
class RenjaKegiatanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $paguSemula = MoneyDecimal::normalize((string) $this->pagu_semula);
        $pagu = MoneyDecimal::normalize((string) $this->pagu);
        $serapan = MoneyDecimal::normalize((string) $this->serapan);

        return [
            'id' => $this->id,
            'tahun_anggaran' => $this->tahun_anggaran,
            'program_id' => $this->program_id,
            'program' => $this->whenLoaded('programKerja', function () {
                if ($this->programKerja === null) {
                    return null;
                }

                return [
                    'id' => $this->programKerja->id,
                    'kode_program' => $this->programKerja->kode_program,
                    'nama_program' => $this->programKerja->nama_program,
                ];
            }),
            'kode_kegiatan' => $this->kode_kegiatan,
            'nama_kegiatan' => $this->nama_kegiatan,
            'kelompok_anggaran' => $this->kelompok_anggaran instanceof \BackedEnum
                ? $this->kelompok_anggaran->value
                : (string) $this->kelompok_anggaran,
            'tipe_kegiatan' => $this->tipe_kegiatan,
            'tanggal_kegiatan' => $this->tanggal_kegiatan?->toDateString(),
            'pagu_semula' => $paguSemula,
            'pagu' => $pagu,
            'serapan' => $serapan,
            'sisa_pagu' => MoneyDecimal::sub($pagu, $serapan),
            'serapan_persen' => MoneyDecimal::percentage($serapan, $pagu),
            'tahap_pencairan' => $this->tahap_pencairan instanceof \BackedEnum
                ? $this->tahap_pencairan->value
                : (string) $this->tahap_pencairan,
            'status_kegiatan' => $this->status_kegiatan instanceof \BackedEnum
                ? $this->status_kegiatan->value
                : (string) $this->status_kegiatan,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
