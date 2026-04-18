<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

use App\Shared\Domain\Clock;
use App\Shared\Infrastructure\SystemClock;
use DateTimeImmutable;

abstract class DomainEvent
{
    private static Clock $clock;

    abstract public function eventType(): string;

    /** @return array<string, mixed> */
    abstract public function payload(): array;

    protected DateTimeImmutable $happenedAt;

    public function __construct()
    {
        $this->happenedAt = self::$clock->now();
    }

    public static function setClock(Clock $clock): void
    {
        self::$clock = $clock;
    }
}
