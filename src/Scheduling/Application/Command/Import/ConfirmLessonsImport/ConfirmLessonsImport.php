<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Command\Import\ConfirmLessonsImport;

readonly class ConfirmLessonsImport
{
    public function __construct(public ConfirmLessonImportCollection $lessonCollection)
    {
    }
}
