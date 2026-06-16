<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Event;

use App\Scheduling\Domain\Enum\EventType;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Scheduling\Domain\ValueObject\LessonId;
use App\Scheduling\Domain\ValueObject\ParticipantId;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\Money;
use DateTimeImmutable;

class LessonImported extends DomainEvent
{
    public function __construct(
        public readonly LessonId $id,
        public readonly DateTimeImmutable $date,
        public readonly ParticipantId $participantId,
        public readonly string $participantName,
        public readonly Money $amount,
        public readonly PaymentStatus $paymentStatus,
        public readonly Status $status,
    ) {
        parent::__construct();
    }

    public function eventType(): string
    {
        return EventType::LessonImported->value;
    }

    public function payload(): array
    {
        return [
            'id' => $this->id->value,
            'date' => $this->date->format('Y-m-d'),
            'participantId' => $this->participantId->value,
            'participantName' => $this->participantName,
            'amountCents' => $this->amount->amount,
            'currency' => $this->amount->currency->value,
            'paymentStatus' => $this->paymentStatus->value,
            'status' => $this->status->value,
        ];
    }
}
