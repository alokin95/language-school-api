<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonsImport;

final readonly class ParsedRowDto
{
    /**
     * @param array<int, mixed> $rawRow
     */
    public function __construct(
        public bool $isValid,
        public array $rawRow,
        public ?LessonDto $lesson = null,
        public ?string $errorMessage = null,
    ) {
    }
}
