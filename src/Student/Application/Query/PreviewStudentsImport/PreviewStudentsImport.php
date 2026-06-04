<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

use App\Shared\Application\Query\Query;

readonly class PreviewStudentsImport implements Query
{
    public function __construct(public string $file)
    {
    }
}
