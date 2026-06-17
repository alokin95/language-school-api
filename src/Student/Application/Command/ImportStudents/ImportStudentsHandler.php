<?php

declare(strict_types=1);

namespace App\Student\Application\Command\ImportStudents;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Application\Event\EventDispatcher;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\Repository\StudentIdGenerator;
use App\Student\Domain\Repository\StudentRepository;
use App\Student\Domain\Specification\StudentFirstNameEquals;
use App\Student\Domain\Specification\StudentLastNameEquals;

use function count;
use function explode;
use function mb_strlen;

readonly class ImportStudentsHandler implements CommandHandlerInterface
{
    public function __construct(
        private StudentRepository $studentRepository,
        private StudentIdGenerator $studentIdGenerator,
        private EventDispatcher $eventDispatcher,
    ) {
    }

    public function __invoke(ImportStudents $command): void
    {
        foreach ($command->names as $name) {
            [$firstName, $lastName] = $this->splitName($name);

            $criteria = new StudentFirstNameEquals($firstName)
                ->and(new StudentLastNameEquals($lastName));

            $existing = $this->studentRepository->searchBy($criteria);

            foreach ($existing as $ignored) {
                continue 2;
            }

            $student = Student::import(
                $this->studentIdGenerator->getNextId(),
                $firstName,
                $lastName,
            );

            $this->studentRepository->save($student);

            foreach ($student->fireEvents() as $event) {
                $this->eventDispatcher->dispatch($event);
            }
        }
    }

    /** @return array{string, ?string} [firstName, lastName] */
    private function splitName(string $name): array
    {
        $parts = explode(' ', $name, 2);

        if (count($parts) === 2 && $this->looksLikeLastName($parts[1])) {
            return [$parts[0], $parts[1]];
        }

        return [$name, null];
    }

    private function looksLikeLastName(string $part): bool
    {
        return !str_contains($part, ' ')
            && !preg_match('/\bi\b/ui', $part)
            && mb_strlen($part) > 1;
    }
}
