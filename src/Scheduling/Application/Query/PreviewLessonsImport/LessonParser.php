<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonsImport;

use Generator;

interface LessonParser
{
    /**
     * @return Generator<ParsedRowDto>
     */
    public function parse(string $file): Generator;
}
