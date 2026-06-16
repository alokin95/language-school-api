<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Enum;

enum EventType: string
{
    case LessonImported = 'scheduling.lesson.imported';
}
