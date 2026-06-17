<?php /** @noinspection PhpPublicPropertyModifierCanBeOmittedInspection */
/** @noinspection PhpPublicPropertyModifierCanBeOmittedInspection */
/** @noinspection PhpPublicPropertyModifierCanBeOmittedInspection */
/** @noinspection PhpPublicPropertyModifierCanBeOmittedInspection */
/** @noinspection PhpPublicPropertyModifierCanBeOmittedInspection */
/** @noinspection PhpPublicPropertyModifierCanBeOmittedInspection */

declare(strict_types=1);

namespace App\Scheduling\Domain\Entity;

use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Scheduling\Domain\Event\LessonImported;
use App\Scheduling\Domain\ValueObject\LessonId;
use App\Scheduling\Domain\ValueObject\LessonSchedule;
use App\Scheduling\Domain\ValueObject\ParticipantId;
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
        LessonSchedule $schedule,
        ParticipantId $participantId,
        string $participantName,
        Money $amount,
        PaymentStatus $paymentStatus,
        Status $status,
    ): self {
        $lesson = new self($id);
        $lesson->schedule = $schedule;
        $lesson->amount = $amount;
        $lesson->paymentStatus = $paymentStatus;
        $lesson->status = $status;
        $lesson->participantId = $participantId;

        $lesson->recordEvent(new LessonImported($id, $schedule, $participantId, $participantName, $amount, $paymentStatus, $status));

        return $lesson;
    }
}
