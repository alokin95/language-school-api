<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use DateTimeImmutable;
use InvalidArgumentException;

interface Clock
{
    public function now(): DateTimeImmutable;

    /** @throws InvalidArgumentException */
    public function create(string $date): DateTimeImmutable;
}
