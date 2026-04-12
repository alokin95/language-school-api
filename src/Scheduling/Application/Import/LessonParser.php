<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Import;

interface LessonParser
{
    public function parse(string $file);
}
