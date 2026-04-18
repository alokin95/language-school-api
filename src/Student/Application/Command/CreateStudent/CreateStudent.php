<?php

declare(strict_types=1);

namespace App\Student\Application\Command\CreateStudent;

use App\Student\Domain\ValueObject\StudentId;

readonly class CreateStudent
{
    public function __construct(public StudentId $id, public CreateStudentDto $createStudentDto)
    {
    }
}
