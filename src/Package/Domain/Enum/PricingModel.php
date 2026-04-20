<?php

declare(strict_types=1);

namespace App\Package\Domain\Enum;

enum PricingModel: string
{
    case FlatRate = 'flat-rate';
    case PerLesson = 'per-lesson';
}
