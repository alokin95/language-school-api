<?php

declare(strict_types=1);

namespace App\Student\Domain\Repository;

use App\Student\Domain\ValueObject\StudentId;

interface StudentIdGenerator
{
    public function getNextId(): StudentId;
}
