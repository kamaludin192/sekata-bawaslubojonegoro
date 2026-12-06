<?php

namespace App\Infrastructure\Qr\Builders;

use App\Contracts\ReportPayloadBuilderInterface;
use App\Enums\ReportType;
use InvalidArgumentException;

/**
 * [OCP] Resolves the builder registered for a ReportType. New report types
 * are added by registering a new builder — never by editing this registry
 * or IssueReportQrAction.
 */
final class ReportPayloadBuilderRegistry
{
    /** @param iterable<ReportPayloadBuilderInterface> $builders */
    public function __construct(
        private readonly iterable $builders,
    ) {}

    public function forType(ReportType $type): ReportPayloadBuilderInterface
    {
        foreach ($this->builders as $builder) {
            if ($builder->supports($type)) {
                return $builder;
            }
        }

        throw new InvalidArgumentException("Tidak ada builder payload publik untuk tipe laporan [{$type->value}].");
    }
}
