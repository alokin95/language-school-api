<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonsImport;

use App\Shared\Application\Query\Query;

readonly class PreviewLessonsImport implements Query
{
    public function __construct(public string $file)
    {
    }
}
