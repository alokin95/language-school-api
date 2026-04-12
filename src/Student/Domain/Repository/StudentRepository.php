<?php

declare(strict_types=1);

namespace App\Student\Domain\Repository;

use App\Student\Domain\Entity\Student;
use App\Student\Domain\ValueObject\StudentId;

interface StudentRepository
{
    public function save(Student $student): void;

    public function getNextId(): StudentId;
}
