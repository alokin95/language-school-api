<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Doctrine;

use App\Shared\Domain\Specification\Criteria\Criteria;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\Repository\StudentIdGenerator;
use App\Student\Domain\ValueObject\StudentId;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Ulid;

/**
 * @extends ServiceEntityRepository<Student>
 */
class DoctrineStudentRepository extends ServiceEntityRepository implements \App\Student\Domain\Repository\StudentRepository, StudentIdGenerator
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly EntityManagerInterface $entityManager,
        private readonly DoctrineSpecificationResolver $doctrineSpecificationResolver,
    ) {
        parent::__construct($registry, Student::class);
    }

    // TODO This needs to be moved to the query page of the CQRS

    /**
     * @return Collection<int, Student>
     */
    public function searchBy(?Criteria $criteria = null): Collection
    {
        $qb = $this->createQueryBuilder('s');

        if ($criteria) {
            $this->doctrineSpecificationResolver->apply($qb, $criteria, 's');
        }

        return $qb->getQuery()->getResult();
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
