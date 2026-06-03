<?php

declare(strict_types=1);

namespace App\Package\Infrastructure\Doctrine;

use App\Package\Domain\Entity\Package;
use App\Package\Domain\Repository\PackageIdGenerator;
use App\Package\Domain\Repository\PackageRepository;
use App\Package\Domain\ValueObject\PackageId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Ulid;

/**
 * @extends ServiceEntityRepository<Package>
 */
class DoctrinePackageRepository extends ServiceEntityRepository implements PackageIdGenerator, PackageRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct($registry, Package::class);
    }

    public function generateId(): PackageId
    {
        return new PackageId(new Ulid()->toString());
    }

    public function save(Package $package): void
    {
        $this->entityManager->persist($package);
    }

    public function existsByName(string $name): bool
    {
        return $this->count(['name' => $name]) > 0;
    }
}
