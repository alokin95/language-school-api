<?php

declare(strict_types=1);

namespace App\Tests\Package\Infrastructure\InMemory;

use App\Package\Domain\Entity\Package;
use App\Package\Domain\Repository\PackageRepository;
use App\Package\Domain\ValueObject\PackageId;

class InMemoryPackageRepository implements PackageRepository
{
    /** @var array<string, Package> */
    private array $packages = [];

    public function save(Package $package): void
    {
        $this->packages[(string) $package->packageId] = $package;
    }

    public function existsByName(string $name): bool
    {
        foreach ($this->packages as $package) {
            if ($package->name === $name) {
                return true;
            }
        }

        return false;
    }

    public function findById(PackageId $packageId): ?Package
    {
        return $this->packages[(string) $packageId] ?? null;
    }

    /** @return Package[] */
    public function all(): array
    {
        return array_values($this->packages);
    }
}
