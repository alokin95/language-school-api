<?php

declare(strict_types=1);

namespace App\Student\Application\Command\ConfirmStudentsImport;

readonly class ConfirmStudentsImport
{
    public function __construct(
        public ConfirmStudentsImportCollection $students,
    ) {
    }
}
