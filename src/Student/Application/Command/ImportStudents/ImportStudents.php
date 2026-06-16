<?php

declare(strict_types=1);

namespace App\Student\Application\Command\ImportStudents;

use App\Shared\Domain\Collection\StringCollection;

final readonly class ImportStudents
{
    public function __construct(
        public StringCollection $names,
    ) {
    }
}
