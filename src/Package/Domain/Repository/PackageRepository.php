<?php

declare(strict_types=1);

namespace App\Package\Domain\Repository;

use App\Package\Domain\Entity\Package;

interface PackageRepository
{
    public function save(Package $package): void;

    public function existsByName(string $name): bool;
}
