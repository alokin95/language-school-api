<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Enum;

enum Status: string
{
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
