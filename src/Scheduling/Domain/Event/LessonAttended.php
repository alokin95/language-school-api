<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;

class LessonAttended extends DomainEvent
{
    public function __construct()
    {
        parent::__construct();
    }

    public function eventType(): string
    {
        return EventType::LessonAttended->value;
    }

    public function payload(): array
    {
        return [];
    }
}
