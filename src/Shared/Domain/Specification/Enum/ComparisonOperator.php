<?php

declare(strict_types=1);

namespace App\Shared\Domain\Specification\Enum;

enum ComparisonOperator
{
    case Like;
    case Equals;
    case GreaterThan;
    case GreaterThanOrEquals;
    case LessThan;
    case LessThanOrEquals;
    case NotEquals;
    case In;
}
