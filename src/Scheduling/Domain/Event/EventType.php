<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Event;

enum EventType: string
{
    case LessonAttended = 'scheduling.lesson.attended';
    case LessonImported = 'scheduling.lesson.imported';
}
