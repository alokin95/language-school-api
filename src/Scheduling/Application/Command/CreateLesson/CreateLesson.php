<?php

namespace App\Scheduling\Application\Command\CreateLesson;

use App\Shared\Application\Command\SyncCommand;

readonly class CreateLesson implements SyncCommand
{
    public function __construct(public string $id, public string $studentId, public string $packageId)
    {

    }
}
