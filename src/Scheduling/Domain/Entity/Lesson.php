<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Entity;

use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Scheduling\Domain\Event\LessonImported;
use App\Scheduling\Domain\ValueObject\LessonId;
use App\Scheduling\Domain\ValueObject\ParticipantId;
use App\Shared\Domain\Entity\AggregateRoot;
use App\Shared\Domain\ValueObject\Money;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'lessons')]
class Lesson extends AggregateRoot
{
    #[ORM\Id]
    #[ORM\Column(type: 'lesson_id')]
    #[ORM\GeneratedValue(strategy: 'NONE')]
    public private(set) LessonId $id {
        get => $this->id;
        set => $this->id = $value;
    }

    #[ORM\Column(type: 'date_immutable')]
    public private(set) DateTimeImmutable $date {
        get => $this->date;
        set => $this->date = $value;
    }

    #[ORM\Column(type: 'money')]
    public private(set) Money $amount {
        get => $this->amount;
        set => $this->amount = $value;
    }

    #[ORM\Column(type: 'string', enumType: PaymentStatus::class)]
    public private(set) PaymentStatus $paymentStatus {
        get => $this->paymentStatus;
        set => $this->paymentStatus = $value;
    }

    #[ORM\Column(type: 'string', enumType: Status::class)]
    public private(set) Status $status {
        get => $this->status;
        set => $this->status = $value;
    }

    #[ORM\Column(type: 'participant_id')]
    public private(set) ParticipantId $participantId {
        get => $this->participantId;
        set => $this->participantId = $value;
    }

    private function __construct(LessonId $id)
    {
        $this->id = $id;
    }

    public static function import(
        LessonId $id,
        DateTimeImmutable $date,
        ParticipantId $participantId,
        string $participantName,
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

        $lesson->recordEvent(new LessonImported($id, $date, $participantId, $participantName, $amount, $paymentStatus, $status));

        return $lesson;
    }
}
