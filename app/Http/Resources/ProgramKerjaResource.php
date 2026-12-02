<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ProgramKerja
 */
class ProgramKerjaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tahun_anggaran' => $this->tahun_anggaran,
            'kode_program' => $this->kode_program,
            'nama_program' => $this->nama_program,
            'penanggung_jawab' => $this->penanggung_jawab,
            'target_output' => $this->target_output,
            'capaian_persen' => $this->capaian_persen,
            'status_program' => $this->status_program instanceof \BackedEnum
                ? $this->status_program->value
                : (string) $this->status_program,
            'keterangan' => $this->keterangan,
            'renja_count' => isset($this->renja_kegiatan_count) ? (int) $this->renja_kegiatan_count : 0,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
