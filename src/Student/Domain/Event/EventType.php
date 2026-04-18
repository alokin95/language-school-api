<?php

declare(strict_types=1);

namespace App\Student\Domain\Event;

enum EventType: string
{
    case StudentImported = 'student.imported';
    case StudentCreated = 'student.created';
}
