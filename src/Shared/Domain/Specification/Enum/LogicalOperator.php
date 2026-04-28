<?php

declare(strict_types=1);

namespace App\Shared\Domain\Specification\Enum;

enum LogicalOperator
{
    case And;
    case Or;
}
