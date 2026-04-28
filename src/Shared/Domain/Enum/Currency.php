<?php

declare(strict_types=1);

namespace App\Shared\Domain\Enum;

enum Currency: string
{
    case RSD = 'RSD';
    case EUR = 'EUR';
}
