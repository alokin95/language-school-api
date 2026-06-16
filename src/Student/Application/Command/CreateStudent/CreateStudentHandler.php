<?php

declare(strict_types=1);

namespace App\Student\Application\Command\CreateStudent;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Domain\Exception\InvalidArgumentException;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\Enum\StudentType;
use App\Student\Domain\Repository\StudentRepository;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

readonly class CreateStudentHandler implements CommandHandlerInterface
{
    public function __construct(
        private StudentRepository $studentRepository,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    public function __invoke(CreateStudent $createStudent): void
    {
        $type = StudentType::tryFrom($createStudent->type)
            ?? throw new InvalidArgumentException('student.type_unknown', ['type' => $createStudent->type]);

        $student = Student::create(
            $createStudent->id,
            $createStudent->firstName,
            $createStudent->lastName,
            $type,
            $createStudent->nickname,
            $createStudent->email,
            $createStudent->phone,
        );

        $this->studentRepository->save($student);

        foreach ($student->fireEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }
    }
}
