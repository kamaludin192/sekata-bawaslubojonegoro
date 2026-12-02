<?php

namespace App\Infrastructure\Clock;

use App\Contracts\ClockInterface;
use Carbon\CarbonImmutable;

final readonly class SystemClock implements ClockInterface
{
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.timezone', 'Asia/Jakarta'));
    }
}
