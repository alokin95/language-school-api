<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Event;

use App\Scheduling\Domain\Enum\EventType;
use App\Shared\Domain\Event\DomainEvent;

class LessonImported extends DomainEvent
{
    public function eventType(): string
    {
        return EventType::LessonImported->value;
    }

    public function payload(): array
    {
        return [];
    }
}
