<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

readonly class StudentDto
{
    public function __construct(
        public string $firstName,
        public string $lastName,
    ) {
    }
}
