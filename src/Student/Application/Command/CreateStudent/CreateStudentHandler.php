<?php

declare(strict_types=1);

namespace App\Student\Application\Command\CreateStudent;

use App\Student\Domain\Entity\Student;
use App\Student\Domain\Repository\StudentRepository;
use App\Student\Domain\Repository\UnitOfWork;

readonly class CreateStudentHandler
{
    public function __construct(
        private StudentRepository $studentRepository,
        private UnitOfWork $unitOfWork,
    ) {
    }

    public function handle(CreateStudent $createStudent): void
    {
        $student = Student::create(
            $createStudent->id,
            $createStudent->createStudentDto->firstName,
            $createStudent->createStudentDto->lastName,
            $createStudent->createStudentDto->type,
            $createStudent->createStudentDto->nickname,
            $createStudent->createStudentDto->email,
            $createStudent->createStudentDto->phone,
        );

        $this->studentRepository->save($student);

        $this->unitOfWork->commit();

        $student->fireEvents();
    }
}
