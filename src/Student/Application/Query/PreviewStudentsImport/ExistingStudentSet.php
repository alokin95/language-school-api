<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

readonly class ExistingStudentSet
{
    /**
     * @param array<string, bool> $lowercaseNames
     */
    public function __construct(private array $lowercaseNames = [])
    {
    }

    public function contains(StudentDto $student): bool
    {
        $key = mb_strtolower($student->firstName . '|' . $student->lastName);

        return isset($this->lowercaseNames[$key]);
    }
}
