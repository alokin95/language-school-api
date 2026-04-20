<?php

declare(strict_types=1);

namespace App\Package\Infrastructure\Doctrine;

use App\Package\Domain\Repository\UnitOfWork;
use Doctrine\ORM\EntityManagerInterface;

readonly class DoctrineUnitOfWork implements UnitOfWork
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function commit(): void
    {
        $this->entityManager->flush();
    }
}
