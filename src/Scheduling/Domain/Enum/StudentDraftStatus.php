<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Enum;

enum StudentDraftStatus: string
{
    case Pending = 'pending';
    case Resolved = 'resolved';
}
