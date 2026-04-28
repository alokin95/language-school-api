<?php

declare(strict_types=1);

namespace App\Student\Domain\Repository;

use App\Shared\Domain\Specification\Criteria\Criteria;
use App\Student\Domain\Entity\Student;
use Doctrine\Common\Collections\Collection;

interface StudentRepository
{
    public function save(Student $student): void;

    /**
     * @return Collection<int, Student>
     */
    public function searchBy(?Criteria $criteria = null): Collection;
}
