<?php

declare(strict_types=1);

namespace App\Student\Domain\Repository;

use App\Shared\Domain\Specification\Criteria\Criteria;
use App\Student\Domain\Entity\Student;

interface StudentRepository
{
    public function save(Student $student): void;

    public function searchBy(?Criteria $criteria = null): Students;

    public function countAll(): int;
}
