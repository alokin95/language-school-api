<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Doctrine;

use App\Shared\Specification\Criteria\Criteria;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\Repository\StudentIdGenerator;
use App\Student\Domain\ValueObject\StudentId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Ulid;

/**
 * @extends ServiceEntityRepository<Student>
 */
class StudentRepository extends ServiceEntityRepository implements \App\Student\Domain\Repository\StudentRepository, StudentIdGenerator
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly EntityManagerInterface $entityManager,
        private readonly DoctrineSpecificationResolver $doctrineSpecificationResolver,
    ) {
        parent::__construct($registry, Student::class);
    }

    public function searchBy(Criteria $criteria)
    {
        $qb = $this->createQueryBuilder('s');

        $this->doctrineSpecificationResolver->apply($qb, $criteria, 's');

        /** @var ?Student $student */
        $student = $qb->getQuery()->getResult();

        return $student;
    }

    public function getNextId(): StudentId
    {
        return new StudentId(new Ulid()->toString());
    }

    public function save(Student $student): void
    {
        $this->entityManager->persist($student);
    }
}
