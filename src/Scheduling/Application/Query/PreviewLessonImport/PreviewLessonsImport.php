<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonImport;

readonly class PreviewLessonsImport
{
    public function __construct(public string $file)
    {
    }
}
