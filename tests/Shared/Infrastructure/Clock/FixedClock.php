<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Clock;

use App\Shared\Domain\Clock;
use DateMalformedStringException;
use DateTimeImmutable;

class FixedClock implements Clock
{
    private DateTimeImmutable $now;

    public function __construct(?DateTimeImmutable $now = null)
    {
        $this->now = $now ?? new DateTimeImmutable();
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }

    /**
     * @throws \DateMalformedStringException
     */
    public function create(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date);
    }
}
