<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Enum;

enum Status: string
{
    case Scheduled = 'scheduled';
    case Held = 'held';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
