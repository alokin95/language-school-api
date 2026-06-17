<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port;

use App\Scheduling\Application\Command\ImportLessons\LessonRow;
use Generator;

interface LessonFileParser
{
    /** @return Generator<LessonRow> */
    public function parse(string $filePath): Generator;
}
