<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonImport;

use Generator;

readonly class PreviewLessonsImportHandler
{
    public function __construct(private LessonParser $lessonParser)
    {
    }

    public function handle(PreviewLessonsImport $importLessons): Generator
    {
        yield from $this->lessonParser->parse($importLessons->file);
    }
}
