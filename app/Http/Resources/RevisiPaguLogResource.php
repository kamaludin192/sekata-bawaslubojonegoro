<?php

namespace App\Http\Resources;

use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\RevisiPaguLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RevisiPaguLog
 */
class RevisiPaguLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'renja_id' => $this->renja_id,
            'nomor_revisi' => $this->nomor_revisi,
            'pagu_sebelum' => MoneyDecimal::normalize((string) $this->pagu_sebelum),
            'pagu_sesudah' => MoneyDecimal::normalize((string) $this->pagu_sesudah),
            'selisih_pagu' => MoneyDecimal::sub((string) $this->pagu_sesudah, (string) $this->pagu_sebelum),
            'keterangan' => $this->keterangan,
            'created_by' => $this->created_by,
            'creator_name' => $this->whenLoaded('creator', fn () => $this->creator?->nama_lengkap),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
