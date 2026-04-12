<?php

declare(strict_types=1);

namespace App\Student\Domain\ValueObject;

use InvalidArgumentException;

readonly class StudentId
{
    public function __construct(public string $value)
    {
        if (empty($value)) {
            throw new InvalidArgumentException('Student ID cannot be empty');
        }

        if (!preg_match('/^[0-9]+$/', $value)) {
            throw new InvalidArgumentException('Student ID must be a number');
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
