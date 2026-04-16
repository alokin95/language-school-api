<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Doctrine;

use App\Scheduling\Domain\Entity\Lesson;
use App\Scheduling\Domain\Repository\LessonRepository;
use App\Scheduling\Domain\ValueObject\LessonId;
use App\Student\Infrastructure\Doctrine\DoctrineSpecificationResolver;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Ulid;

class DoctrineLessonRepository extends ServiceEntityRepository implements LessonRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly EntityManagerInterface $entityManager,
        private readonly DoctrineSpecificationResolver $doctrineSpecificationResolver,
    ) {
        parent::__construct($registry, Lesson::class);
    }

    public function save(Lesson $lesson): void
    {
        $this->entityManager->persist($lesson);
    }

    public function getNextId(): LessonId
    {
        return new LessonId(Ulid::generate());
    }
}
