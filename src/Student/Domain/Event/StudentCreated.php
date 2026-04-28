<?php

declare(strict_types=1);

namespace App\Student\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;
use App\Student\Domain\Enum\EventType;
use App\Student\Domain\Enum\StudentType;
use App\Student\Domain\ValueObject\StudentId;

class StudentCreated extends DomainEvent
{
    public function __construct(
        public readonly StudentId   $id,
        public readonly string      $firstName,
        public readonly string      $lastName,
        public readonly StudentType $type,
        public readonly ?string     $nickname,
        public readonly ?string     $email,
        public readonly ?string     $phone,
    ) {
        parent::__construct();
    }

    public function eventType(): string
    {
        return EventType::StudentCreated->value;
    }

    public function payload(): array
    {
        return [
            'id' => $this->id->value,
            'firstName' => $this->firstName,
            'lastName' => $this->lastName,
            'type' => $this->type->value,
            'nickname' => $this->nickname,
            'email' => $this->email,
            'phone' => $this->phone,
        ];
    }
}
