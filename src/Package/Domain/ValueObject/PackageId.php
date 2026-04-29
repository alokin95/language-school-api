<?php

declare(strict_types=1);

namespace App\Package\Domain\ValueObject;

use App\Shared\Domain\Exception\InvalidArgumentException;

readonly class PackageId
{
    public function __construct(public string $value)
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException('package.id_empty');
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(PackageId $other): bool
    {
        return $this->value === $other->value;
    }
}
