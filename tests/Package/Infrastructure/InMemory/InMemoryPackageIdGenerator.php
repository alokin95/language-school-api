<?php

declare(strict_types=1);

namespace App\Tests\Package\Infrastructure\InMemory;

use App\Package\Domain\Repository\PackageIdGenerator;
use App\Package\Domain\ValueObject\PackageId;

readonly class InMemoryPackageIdGenerator implements PackageIdGenerator
{
    public function __construct(private string $fixedId = '01JK3S6V5Z8S9P3Q1B4R7T9W2Y')
    {
    }

    public function generateId(): PackageId
    {
        return new PackageId($this->fixedId);
    }
}
