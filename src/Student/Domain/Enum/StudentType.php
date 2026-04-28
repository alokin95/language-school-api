<?php

declare(strict_types=1);

namespace App\Student\Domain\Enum;

enum StudentType: string
{
    case Platform = 'platform';
    case OneOnOne = 'one-on-one';
    case Both = 'both';
}
