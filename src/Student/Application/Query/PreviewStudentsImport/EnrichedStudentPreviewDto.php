<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

readonly class EnrichedStudentPreviewDto
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public bool $alreadyExists,
        public ?string $studentId = null,
    ) {
    }
}
