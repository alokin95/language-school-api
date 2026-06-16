<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Command\ImportLessons;

use App\Shared\Application\Command\SyncCommand;
use App\Shared\Domain\Collection\StringCollection;

final readonly class ImportLessons implements SyncCommand
{
    public function __construct(
        public LessonRowCollection $lessonRows,
        public bool $dryRun = false,
    ) {
    }

    public function participantNames(): StringCollection
    {
        return $this->lessonRows->participantNames();
    }
}
