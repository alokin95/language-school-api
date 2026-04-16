<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Query;

use App\Student\Application\Query\PreviewStudentsImport\ExistingStudentSet;
use App\Student\Application\Query\PreviewStudentsImport\ExistingStudentsQuery;
use App\Student\Application\Query\PreviewStudentsImport\StudentCollection;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\Repository\StudentRepository;
use App\Student\Domain\Specification\StudentFirstNameEquals;
use App\Student\Domain\Specification\StudentLastNameEquals;

use function count;

readonly class RepositoryExistingStudentsQuery implements ExistingStudentsQuery
{
    public function __construct(private StudentRepository $studentRepository)
    {
    }

    public function findExistingIn(StudentCollection $students): ExistingStudentSet
    {
        if (0 === count($students->students)) {
            return new ExistingStudentSet([]);
        }

        $criteria = null;

        foreach ($students as $student) {
            $currentCriterion = new StudentFirstNameEquals($student->firstName)
                ->and(new StudentLastNameEquals($student->lastName));

            if (null === $criteria) {
                $criteria = $currentCriterion;
                continue;
            }

            $criteria = $criteria->or($currentCriterion);
        }

        /** @var Student[] $existingEntities */
        $existingEntities = $this->studentRepository->searchBy($criteria);

        $lowercaseNames = [];
        foreach ($existingEntities as $student) {
            $key = mb_strtolower($student->firstName . '|' . $student->lastName);
            $lowercaseNames[$key] = true;
        }

        return new ExistingStudentSet($lowercaseNames);
    }
}
