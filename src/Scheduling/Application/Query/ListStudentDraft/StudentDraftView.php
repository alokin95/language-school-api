<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\ListStudentDraft;

final readonly class StudentDraftView
{
    public function __construct(
        public string $id,
        public string $rawName,
        public int $lessonCount,
        public ?string $firstLessonDate,
        public ?string $lastLessonDate,
    ) {
    }
}
