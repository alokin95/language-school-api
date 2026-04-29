<?php

declare(strict_types=1);

namespace App\Student\Domain\ValueObject;

use App\Shared\Domain\Exception\InvalidArgumentException;

use function strlen;

readonly class StudentId
{
    public function __construct(public string $value)
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException('student.id_empty');
        }

        if (strlen($value) < 10) {
            throw new InvalidArgumentException('student.id_too_short');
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
