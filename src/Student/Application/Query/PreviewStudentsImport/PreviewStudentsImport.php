<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

readonly class PreviewStudentsImport
{
    public function __construct(public string $file)
    {
    }
}
