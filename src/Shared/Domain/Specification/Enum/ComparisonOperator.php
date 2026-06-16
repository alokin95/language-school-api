<?php

declare(strict_types=1);

namespace App\Shared\Domain\Specification\Enum;

enum ComparisonOperator
{
    case Equals;
    case NotEquals;
    case GreaterThan;
    case GreaterThanOrEquals;
    case LessThan;
    case LessThanOrEquals;
    case Like;
    case In;
}
