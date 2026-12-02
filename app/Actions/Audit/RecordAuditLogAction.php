<?php

namespace App\Actions\Audit;

use App\Contracts\ClockInterface;
use App\Data\Audit\AuditLogEntryData;
use App\Models\AuditLog;

final readonly class RecordAuditLogAction
{
    /** @var list<string> */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'temporary_password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'recovery_code',
        'totp_code',
        'actor_password',
        'actor_totp_code',
    ];

    public function __construct(
        private ClockInterface $clock,
    ) {}

    public function execute(AuditLogEntryData $data): AuditLog
    {
        $actor = $data->actor;
        $roleSnapshot = $actor !== null
            ? ($actor->role instanceof \BackedEnum ? (string) $actor->role->value : (string) $actor->role)
            : $data->fallbackRole;

        return AuditLog::create([
            'user_id' => $actor?->id,
            'user_email_snapshot' => $actor?->email ?? $data->fallbackEmail,
            'user_role_snapshot' => $roleSnapshot,
            'action' => $data->action,
            'entity_type' => $data->entityType,
            'entity_id' => $data->entityId,
            'ip_address' => substr($data->ipAddress, 0, 45),
            'user_agent' => $data->userAgent !== null ? mb_substr($data->userAgent, 0, 255) : null,
            'old_values' => $data->oldValues !== null ? $this->sanitize($data->oldValues) : null,
            'new_values' => $data->newValues !== null ? $this->sanitize($data->newValues) : null,
            'created_at' => $this->clock->now(),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    private function sanitize(array $payload): array
    {
        $sanitized = [];

        foreach ($payload as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitize($value);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }
}
