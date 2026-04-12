<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Entity\Enum;

enum Status: string
{
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
