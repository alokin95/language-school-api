<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure;

use App\Shared\Domain\Clock;
use DateTimeImmutable;
use Exception;
use InvalidArgumentException;

class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now');
    }

    public function create(string $date): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable($date);
        } catch (Exception) {
            throw new InvalidArgumentException('Unknown date format ' . $date);
        }
    }
}
