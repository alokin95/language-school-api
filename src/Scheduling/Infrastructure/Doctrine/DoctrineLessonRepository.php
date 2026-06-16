<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Doctrine;

use App\Scheduling\Domain\Entity\Lesson;
use App\Scheduling\Domain\Repository\LessonRepository;
use App\Scheduling\Domain\ValueObject\LessonId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Ulid;

/**
 * @extends ServiceEntityRepository<Lesson>
 */
class DoctrineLessonRepository extends ServiceEntityRepository implements LessonRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Lesson::class);
    }

    public function save(Lesson $lesson): void
    {
        $this->getEntityManager()->persist($lesson);
    }

    public function getNextId(): LessonId
    {
        return new LessonId(Ulid::generate());
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
