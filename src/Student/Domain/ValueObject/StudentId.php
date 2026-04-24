<?php

declare(strict_types=1);

namespace App\Student\Domain\ValueObject;

use InvalidArgumentException;

use function strlen;

readonly class StudentId
{
    public function __construct(public string $value)
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException('Student ID cannot be empty');
        }

        if (strlen($value) < 10) {
            throw new InvalidArgumentException('Student ID is too short to be unique');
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
