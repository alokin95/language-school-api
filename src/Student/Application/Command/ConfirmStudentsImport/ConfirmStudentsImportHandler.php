<?php

declare(strict_types=1);

namespace App\Student\Application\Command\ConfirmStudentsImport;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Domain\Specification\Criteria\Criteria;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\Repository\StudentIdGenerator;
use App\Student\Domain\Repository\StudentRepository;
use App\Student\Domain\Specification\StudentFirstNameEquals;
use App\Student\Domain\Specification\StudentLastNameEquals;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

readonly class ConfirmStudentsImportHandler implements CommandHandlerInterface
{
    public function __construct(
        private StudentRepository $studentRepository,
        private StudentIdGenerator $studentIdGenerator,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    public function __invoke(ConfirmStudentsImport $command): void
    {
        if ($command->students->isEmpty()) {
            return;
        }

        $existingStudentsMap = $this->buildExistingStudentsMap($command->students);

        foreach ($command->students as $student) {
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

            foreach ($newStudent->fireEvents() as $event) {
                $this->eventDispatcher->dispatch($event);
            }
        }
    }

    /** @return array<string, true> */
    private function buildExistingStudentsMap(ConfirmStudentsImportCollection $students): array
    {
        $criteria = $this->buildCriteria($students);
        $existingStudents = $this->studentRepository->searchBy($criteria);

        $map = [];
        foreach ($existingStudents as $student) {
            $map[mb_strtolower($student->firstName . '|' . $student->lastName)] = true;
        }

        return $map;
    }

    private function buildCriteria(ConfirmStudentsImportCollection $students): ?Criteria
    {
        $criteria = null;

        foreach ($students as $student) {
            $pair = new StudentFirstNameEquals($student->firstName)
                ->and(new StudentLastNameEquals($student->lastName));

            $criteria = $criteria === null ? $pair : $criteria->or($pair);
        }

        return $criteria;
    }
}
