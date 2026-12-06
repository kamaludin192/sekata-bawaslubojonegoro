<?php

namespace Tests\Support;

use App\Contracts\ClockInterface;
use Carbon\CarbonImmutable;

final class FakeClock implements ClockInterface
{
    public function __construct(
        private CarbonImmutable $now,
    ) {}

    public function now(): CarbonImmutable
    {
        return $this->now;
    }

    public function set(CarbonImmutable $now): void
    {
        $this->now = $now;
    }
}
