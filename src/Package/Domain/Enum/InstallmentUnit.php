<?php

declare(strict_types=1);

namespace App\Package\Domain\Enum;

enum InstallmentUnit: string
{
    case Lessons = 'lessons';
    case Days = 'days';
}
