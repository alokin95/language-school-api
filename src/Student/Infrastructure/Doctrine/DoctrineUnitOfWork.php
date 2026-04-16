<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Doctrine;

use App\Student\Domain\Repository\UnitOfWork;
use Doctrine\ORM\EntityManagerInterface;
use Exception;

readonly class DoctrineUnitOfWork implements UnitOfWork
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @throws Exception
     */
    public function commit(): void
    {
        $this->entityManager->flush();
    }
}
