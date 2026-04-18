<?php

declare(strict_types=1);

namespace App\Student\Application\Command\CreateStudent;

use App\Student\Domain\Repository\StudentIdGenerator;
use App\Student\Domain\ValueObject\StudentId;

readonly class StudentCreator
{
    public function __construct(
        private CreateStudentHandler $createStudentHandler,
        private StudentIdGenerator $studentIdGenerator,
    ) {
    }

    public function create(CreateStudentDto $createStudentDto): StudentId
    {
        $studentId = $this->studentIdGenerator->getNextId();
        $createStudent = new CreateStudent(
            $studentId,
            $createStudentDto,
        );

        $this->createStudentHandler->handle($createStudent);

        return $studentId;
    }
}
