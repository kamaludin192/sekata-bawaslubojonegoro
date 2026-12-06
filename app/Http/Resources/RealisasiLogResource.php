<?php

namespace App\Http\Resources;

use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\RealisasiLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RealisasiLog
 */
class RealisasiLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'renja_id' => $this->renja_id,
            'tanggal_realisasi' => $this->tanggal_realisasi?->toDateString(),
            'serapan_sebelum' => MoneyDecimal::normalize((string) $this->serapan_sebelum),
            'serapan_sesudah' => MoneyDecimal::normalize((string) $this->serapan_sesudah),
            'selisih_realisasi' => MoneyDecimal::normalize((string) $this->selisih_realisasi),
            'is_koreksi_turun' => MoneyDecimal::compare((string) $this->selisih_realisasi, '0.00') < 0,
            'tahap_pencairan' => $this->tahap_pencairan instanceof \BackedEnum
                ? $this->tahap_pencairan->value
                : (string) $this->tahap_pencairan,
            'catatan' => $this->catatan,
            'created_by' => $this->created_by,
            'creator_name' => $this->whenLoaded('creator', fn () => $this->creator?->nama_lengkap),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
