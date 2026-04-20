<?php

declare(strict_types=1);

namespace App\Package\Domain\ValueObject;

readonly class PackageId
{
    public function __construct(public string $value)
    {
    }

    public function __toString()
    {
        return $this->value;
    }

    public function equals(PackageId $other): bool
    {
        return $this->value === $other->value;
    }
}
