<?php

namespace App\Student\Application\Command\ConfirmStudentsImport;

readonly class ConfirmStudentImportDto
{
    public function __construct(public string $firstName, public string $lastName)
    {

    }
}
