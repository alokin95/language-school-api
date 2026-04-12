<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

use Generator;

readonly class PreviewStudentsImportHandler
{
    public function __construct(
        private FileParser $studentParser,
    ) {
    }

    public function handle(PreviewStudentsImport $command): Generator
    {
        yield from $this->studentParser->parse($command->file);
    }
}
