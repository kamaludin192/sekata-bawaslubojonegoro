<?php

namespace App\Http\Resources;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property string $id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property int $last_activity
 */
class DeviceSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $currentSessionId = $request->hasSession() ? $request->session()->getId() : null;

        return [
            'id' => $this->id,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'last_activity' => CarbonImmutable::createFromTimestamp($this->last_activity, config('app.timezone', 'Asia/Jakarta'))->toIso8601String(),
            'is_current' => $currentSessionId !== null && hash_equals($currentSessionId, (string) $this->id),
        ];
    }
}
