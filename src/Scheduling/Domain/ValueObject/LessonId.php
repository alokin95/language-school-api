<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\ValueObject;

use InvalidArgumentException;

readonly class LessonId
{
    public function __construct(public string $value)
    {
        if (empty($this->value)) {
            throw new InvalidArgumentException('Lesson ID cannot be empty');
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
