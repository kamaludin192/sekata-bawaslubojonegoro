<?php

namespace App\Data\Audit;

use App\Models\User;

readonly class AuditLogEntryData
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function __construct(
        public string $action,
        public ?User $actor = null,
        public ?string $entityType = null,
        public ?int $entityId = null,
        public ?array $oldValues = null,
        public ?array $newValues = null,
        public string $ipAddress = '127.0.0.1',
        public ?string $userAgent = null,
        public string $fallbackEmail = 'system@cli.local',
        public string $fallbackRole = 'System',
    ) {}
}
