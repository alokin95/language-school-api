<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Enum;

enum LessonDraftStatus: string
{
    case Pending = 'pending';
    case Resolved = 'resolved';
    case Skipped = 'skipped';
}
