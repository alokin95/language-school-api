<?php

declare(strict_types=1);

namespace App\Shared\Domain\Entity;

abstract class AggregateRoot
{
    /** @var object[] */
    private array $domainEvents = [];

    protected function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    /** @return object[] */
    public function fireEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }
}
