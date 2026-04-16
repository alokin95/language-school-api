<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Entity;

use App\Scheduling\Domain\Entity\Enum\PaymentStatus;
use App\Scheduling\Domain\Entity\Enum\Status;
use App\Scheduling\Domain\Event\LessonImported;
use App\Scheduling\Domain\ValueObject\LessonId;
use App\Scheduling\Domain\ValueObject\ParticipantId;
use App\Shared\Domain\Entity\AggregateRoot;
use App\Shared\ValueObject\Money;
use DateTimeImmutable;

class Lesson extends AggregateRoot
{
    public private(set) LessonId $id {
        get => $this->id;
    }

    public private(set) DateTimeImmutable $date {
        get => $this->date;
    }

    public private(set) Money $amount {
        get => $this->amount;
    }

    public private(set) PaymentStatus $paymentStatus {
        get => $this->paymentStatus;
    }

    public private(set) Status $status {
        get => $this->status;
    }

    public private(set) ParticipantId $participantId {
        get => $this->participantId;
    }

    public function __construct(LessonId $id)
    {
        $this->id = $id;
    }

    public static function import(
        LessonId $id,
        DateTimeImmutable $date,
        ParticipantId $participantId,
        Money $amount,
        PaymentStatus $paymentStatus,
        Status $status,
    ): self {
        $lesson = new self($id);
        $lesson->date = $date;
        $lesson->amount = $amount;
        $lesson->paymentStatus = $paymentStatus;
        $lesson->status = $status;
        $lesson->participantId = $participantId;

        $lesson->recordEvent(new LessonImported());

        return $lesson;
    }
}
