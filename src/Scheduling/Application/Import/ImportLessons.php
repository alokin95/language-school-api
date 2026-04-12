<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Import;

readonly class ImportLessons
{
    public function __construct(public string $file)
    {
    }
}
