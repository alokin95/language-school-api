<?php

declare(strict_types=1);

namespace App\Student\Application\Command\ConfirmStudentsImport;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Domain\Specification\Criteria\Criteria;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\Repository\StudentIdGenerator;
use App\Student\Domain\Repository\StudentRepository;
use App\Student\Domain\Repository\UnitOfWork;
use App\Student\Domain\Specification\StudentFirstNameEquals;
use App\Student\Domain\Specification\StudentLastNameEquals;

readonly class ConfirmStudentsImportHandler implements CommandHandlerInterface
{
    public function __construct(
        private StudentRepository $studentRepository,
        private UnitOfWork $unitOfWork,
        private StudentIdGenerator $studentIdGenerator,
    ) {
    }

    public function __invoke(ConfirmStudentsImport $command): void
    {
        if ($command->students->isEmpty()) {
            return;
        }

        $queryForExistingStudents = $this->buildQueryForExistingStudents($command->students);

        $existingStudentsMap = $this->createExistingStudentsMap($queryForExistingStudents);

        $this->createNewStudentsFromImport($command->students, $existingStudentsMap);

        $this->unitOfWork->commit();
    }

    private function buildQueryForExistingStudents(ConfirmStudentsImportCollection $students): ?Criteria
    {
        $criteria = null;

        foreach ($students as $student) {
            $currentCriterion = new StudentFirstNameEquals($student->firstName)
                ->and(new StudentLastNameEquals($student->lastName));

            if ($criteria === null) {
                $criteria = $currentCriterion;
                continue;
            }
            $criteria = $criteria->or($currentCriterion);
        }

        return $criteria;
    }

    private function createExistingStudentsMap(?Criteria $criteria = null): array
    {
        $lookup = [];

        /** @var Student[] $existingEntities */
        $existingEntities = $this->studentRepository->searchBy($criteria);

        foreach ($existingEntities as $existing) {
            $key = mb_strtolower($existing->firstName . '|' . $existing->lastName);
            $lookup[$key] = true;
        }

        return $lookup;
    }

    /** @param array<string, bool> $existingStudentsMap */
    private function createNewStudentsFromImport(ConfirmStudentsImportCollection $students, array $existingStudentsMap): void
    {
        foreach ($students as $student) {
            $key = mb_strtolower($student->firstName . '|' . $student->lastName);

            if (isset($existingStudentsMap[$key])) {
                continue;
            }

            $newStudent = Student::import(
                $this->studentIdGenerator->getNextId(),
                $student->firstName,
                $student->lastName,
            );

            $this->studentRepository->save($newStudent);

            $existingStudentsMap[$key] = true;
        }
    }
}
