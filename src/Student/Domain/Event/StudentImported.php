<?php

declare(strict_types=1);

namespace App\Student\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;

class StudentImported extends DomainEvent
{
    public function eventType(): string
    {
        return EventType::StudentImported->value;
    }

    public function payload(): array
    {
        return [];
    }
}
