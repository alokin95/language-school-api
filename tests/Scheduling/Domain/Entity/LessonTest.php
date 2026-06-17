<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Domain\Entity;

use App\Scheduling\Domain\Entity\Lesson;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Scheduling\Domain\Event\LessonImported;
use App\Scheduling\Domain\ValueObject\LessonId;
use App\Scheduling\Domain\ValueObject\LessonSchedule;
use App\Scheduling\Domain\ValueObject\ParticipantId;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\Money;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Ulid;

final class LessonTest extends TestCase
{
    protected function setUp(): void
    {
        DomainEvent::setClock(new FixedClock());
    }

    private function makeSchedule(string $date = '2025-10-15', ?string $time = null): LessonSchedule
    {
        return new LessonSchedule(new DateTimeImmutable($date), $time, new DateTimeZone('Europe/Belgrade'));
    }

    public function testImportSetsAllFields(): void
    {
        $id = new LessonId(Ulid::generate());
        $schedule = $this->makeSchedule('2025-10-15', '10:30');
        $participantId = new ParticipantId('student-abc');
        $amount = new Money(2000, Currency::RSD);

        $lesson = Lesson::import($id, $schedule, $participantId, 'Ana Marković', $amount, PaymentStatus::Paid, Status::Completed);

        self::assertTrue($lesson->id->equals($id));
        self::assertSame('2025-10-15', $lesson->schedule->date->format('Y-m-d'));
        self::assertSame('10:30', $lesson->schedule->time);
        self::assertSame('Europe/Belgrade', $lesson->schedule->timezone->getName());
        self::assertTrue($lesson->amount->equals($amount));
        self::assertSame(PaymentStatus::Paid, $lesson->paymentStatus);
        self::assertSame(Status::Completed, $lesson->status);
        self::assertSame('student-abc', $lesson->participantId->value);
    }

    public function testImportWithNullTime(): void
    {
        $schedule = $this->makeSchedule('2025-10-15', null);
        $lesson = Lesson::import(
            new LessonId(Ulid::generate()),
            $schedule,
            new ParticipantId('student-abc'),
            'Ana Marković',
            new Money(2000, Currency::RSD),
            PaymentStatus::Paid,
            Status::Completed,
        );

        self::assertNull($lesson->schedule->time);
    }

    public function testImportRecordsLessonImportedEvent(): void
    {
        $lesson = Lesson::import(
            new LessonId(Ulid::generate()),
            $this->makeSchedule(),
            new ParticipantId('student-abc'),
            'Ana Marković',
            new Money(2000, Currency::RSD),
            PaymentStatus::Paid,
            Status::Completed,
        );

        $events = $lesson->fireEvents();
        self::assertCount(1, $events);

        /** @var LessonImported $event */
        $event = $events[0];
        self::assertInstanceOf(LessonImported::class, $event);
        self::assertSame('Ana Marković', $event->participantName);
        self::assertSame('2025-10-15', $event->schedule->date->format('Y-m-d'));
    }
}
