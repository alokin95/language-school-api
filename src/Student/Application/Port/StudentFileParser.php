<?php

declare(strict_types=1);

namespace App\Student\Application\Port;

use Generator;

interface StudentFileParser
{
    /** @return Generator<string> normalized student full names */
    public function parse(string $filePath): Generator;
}
