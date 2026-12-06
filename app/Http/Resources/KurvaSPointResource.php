<?php

namespace App\Http\Resources;

use App\Data\Anggaran\KurvaSPointData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KurvaSPointData
 */
class KurvaSPointResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'bulan' => $this->bulan,
            'label' => $this->label,
            'target_rpd' => $this->targetRpd,
            'aktual_serapan' => $this->aktualSerapan,
            'aktual_nominal' => $this->aktualNominal,
        ];
    }
}
