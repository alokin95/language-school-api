<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

interface ExistingStudentsQuery
{
    public function findExistingIn(StudentCollection $students): ExistingStudentSet;
}
