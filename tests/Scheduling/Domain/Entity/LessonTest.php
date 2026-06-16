<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Domain\Entity;

use App\Scheduling\Domain\Entity\Lesson;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Scheduling\Domain\Event\LessonImported;
use App\Scheduling\Domain\ValueObject\LessonId;
use App\Scheduling\Domain\ValueObject\ParticipantId;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\Money;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Ulid;

final class LessonTest extends TestCase
{
    protected function setUp(): void
    {
        DomainEvent::setClock(new FixedClock());
    }

    public function testImportSetsAllFields(): void
    {
        $id = new LessonId(Ulid::generate());
        $date = new DateTimeImmutable('2025-10-15');
        $participantId = new ParticipantId('student-abc');
        $amount = new Money(2000, Currency::RSD);

        $lesson = Lesson::import($id, $date, $participantId, 'Ana Marković', $amount, PaymentStatus::Paid, Status::Completed);

        self::assertTrue($lesson->id->equals($id));
        self::assertSame('2025-10-15', $lesson->date->format('Y-m-d'));
        self::assertTrue($lesson->amount->equals($amount));
        self::assertSame(PaymentStatus::Paid, $lesson->paymentStatus);
        self::assertSame(Status::Completed, $lesson->status);
        self::assertSame('student-abc', $lesson->participantId->value);
    }

    public function testImportRecordsLessonImportedEvent(): void
    {
        $lesson = Lesson::import(
            new LessonId(Ulid::generate()),
            new DateTimeImmutable('2025-10-15'),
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
    }
}
