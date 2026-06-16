<?php

declare(strict_types=1);

namespace App\Student\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;
use App\Student\Domain\Enum\EventType;
use App\Student\Domain\ValueObject\StudentId;

class StudentImported extends DomainEvent
{
    public function __construct(
        public readonly StudentId $id,
        public readonly string $firstName,
        public readonly ?string $lastName,
    ) {
        parent::__construct();
    }

    public function eventType(): string
    {
        return EventType::StudentImported->value;
    }

    public function payload(): array
    {
        return [
            'id' => $this->id->value,
            'firstName' => $this->firstName,
            'lastName' => $this->lastName,
        ];
    }
}
