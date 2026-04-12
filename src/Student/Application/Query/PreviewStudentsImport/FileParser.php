<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

use Generator;

interface FileParser
{
    public function parse(string $file): Generator;

    public function supports(string $fileExtension): bool;
}
