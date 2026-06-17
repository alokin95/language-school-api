<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Entity;

use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Scheduling\Domain\ValueObject\LessonId;
use App\Scheduling\Domain\ValueObject\LessonSchedule;
use App\Shared\Domain\Entity\AggregateRoot;
use App\Shared\Domain\ValueObject\Money;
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

    #[ORM\Column(type: 'lesson_schedule')]
    public private(set) LessonSchedule $schedule {
        get => $this->schedule;
        set => $this->schedule = $value;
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

    // Participants for standalone lessons live in lesson_participants join table (not here).
    // For engagement lessons, participants come from the Engagement aggregate.

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    public private(set) ?string $engagementId {
        get => $this->engagementId;
        set => $this->engagementId = $value;
    }

    // Snapshot of the package template at lesson creation time.
    // "system_standalone" for standalone/consultation lessons.
    #[ORM\Column(type: 'string', length: 255)]
    public private(set) string $packageTemplateId {
        get => $this->packageTemplateId;
        set => $this->packageTemplateId = $value;
    }

    private function __construct(LessonId $id)
    {
        $this->id = $id;
        $this->engagementId = null;
    }

    /**
     * Creates a standalone lesson (no engagement).
     * Participants are tracked separately in lesson_participants.
     * Use packageTemplateId = 'system_standalone' when no package applies.
     */
    public static function standalone(
        LessonId $id,
        LessonSchedule $schedule,
        string $packageTemplateId,
        Money $amount,
        PaymentStatus $paymentStatus,
        Status $status,
    ): self {
        $lesson = new self($id);
        $lesson->schedule = $schedule;
        $lesson->packageTemplateId = $packageTemplateId;
        $lesson->amount = $amount;
        $lesson->paymentStatus = $paymentStatus;
        $lesson->status = $status;
        $lesson->engagementId = null;

        return $lesson;
    }

    /**
     * Creates a lesson belonging to an engagement.
     * packageTemplateId is a snapshot from the engagement's package at creation time.
     */
    public static function forEngagement(
        LessonId $id,
        LessonSchedule $schedule,
        string $engagementId,
        string $packageTemplateId,
        Money $amount,
        PaymentStatus $paymentStatus,
        Status $status,
    ): self {
        $lesson = new self($id);
        $lesson->schedule = $schedule;
        $lesson->engagementId = $engagementId;
        $lesson->packageTemplateId = $packageTemplateId;
        $lesson->amount = $amount;
        $lesson->paymentStatus = $paymentStatus;
        $lesson->status = $status;

        return $lesson;
    }
}
