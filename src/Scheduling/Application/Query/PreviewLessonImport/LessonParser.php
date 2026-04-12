<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonImport;

use Generator;

interface LessonParser
{
    public function parse(string $file): Generator;

    public function supports(string $fileExtension): bool;
}
