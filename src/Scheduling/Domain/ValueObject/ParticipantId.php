<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\ValueObject;

use App\Shared\Domain\Exception\InvalidArgumentException;

readonly class ParticipantId
{
    public function __construct(public string $value)
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException('participant.id_empty');
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
