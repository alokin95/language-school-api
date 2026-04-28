<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Enum;

enum PaymentStatus: string
{
    case Paid = 'paid';
    case Unpaid = 'unpaid';
}
