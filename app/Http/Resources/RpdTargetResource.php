<?php

namespace App\Http\Resources;

use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\RpdTarget;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RpdTarget
 */
class RpdTargetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'bulan' => $this->bulan,
            'target_kumulatif_persen' => MoneyDecimal::normalize((string) $this->target_kumulatif_persen),
            'updated_by' => $this->updated_by,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
