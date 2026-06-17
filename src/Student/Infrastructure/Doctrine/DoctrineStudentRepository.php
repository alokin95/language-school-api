<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Doctrine;

use App\Shared\Domain\Specification\Criteria\Criteria;
use App\Shared\Infrastructure\Doctrine\SpecificationResolver;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\Repository\StudentIdGenerator;
use App\Student\Domain\Repository\StudentRepository;
use App\Student\Domain\Repository\Students;
use App\Student\Domain\ValueObject\StudentId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Ulid;

/**
 * @extends ServiceEntityRepository<Student>
 */
class DoctrineStudentRepository extends ServiceEntityRepository implements StudentRepository, StudentIdGenerator
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly SpecificationResolver $specificationResolver,
    ) {
        parent::__construct($registry, Student::class);
    }

    public function save(Student $student): void
    {
        $this->getEntityManager()->persist($student);
    }

    public function searchBy(?Criteria $criteria = null): Students
    {
        $qb = $this->createQueryBuilder('s');

        if ($criteria) {
            $this->specificationResolver->apply($qb, $criteria, 's');
        }

        /** @var Student[] $students */
        $students = $qb->getQuery()->getResult();

        return new Students($students);
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getNextId(): StudentId
    {
        return new StudentId(new Ulid()->toString());
    }
}
