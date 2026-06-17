<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Domain\Entity;

use App\Scheduling\Domain\Entity\Lesson;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Scheduling\Domain\ValueObject\LessonId;
use App\Scheduling\Domain\ValueObject\LessonSchedule;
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

    private function makeId(): LessonId
    {
        return new LessonId(Ulid::generate());
    }

    private function makeSchedule(string $date = '2025-10-15', ?string $time = null): LessonSchedule
    {
        return new LessonSchedule(new DateTimeImmutable($date), $time, new DateTimeZone('Europe/Belgrade'));
    }

    private function makeAmount(): Money
    {
        return new Money(2000, Currency::RSD);
    }

    // ─── standalone() ────────────────────────────────────────────

    public function testStandaloneSetsAllFields(): void
    {
        $id = $this->makeId();
        $schedule = $this->makeSchedule('2025-10-15', '10:30');
        $amount = $this->makeAmount();

        $lesson = Lesson::standalone($id, $schedule, 'system_standalone', $amount, PaymentStatus::Unpaid, Status::Scheduled);

        self::assertTrue($lesson->id->equals($id));
        self::assertSame('2025-10-15', $lesson->schedule->date->format('Y-m-d'));
        self::assertSame('10:30', $lesson->schedule->time);
        self::assertSame('Europe/Belgrade', $lesson->schedule->timezone->getName());
        self::assertTrue($lesson->amount->equals($amount));
        self::assertSame(PaymentStatus::Unpaid, $lesson->paymentStatus);
        self::assertSame(Status::Scheduled, $lesson->status);
        self::assertSame('system_standalone', $lesson->packageTemplateId);
        self::assertNull($lesson->engagementId);
    }

    public function testStandaloneWithCustomPackage(): void
    {
        $lesson = Lesson::standalone(
            $this->makeId(),
            $this->makeSchedule(),
            'tpl_01',
            $this->makeAmount(),
            PaymentStatus::Paid,
            Status::Held,
        );

        self::assertSame('tpl_01', $lesson->packageTemplateId);
        self::assertNull($lesson->engagementId);
    }

    public function testStandaloneWithNullTime(): void
    {
        $lesson = Lesson::standalone(
            $this->makeId(),
            $this->makeSchedule('2025-10-15', null),
            'system_standalone',
            $this->makeAmount(),
            PaymentStatus::Unpaid,
            Status::Scheduled,
        );

        self::assertNull($lesson->schedule->time);
    }

    public function testStandaloneFiresNoEvents(): void
    {
        $lesson = Lesson::standalone(
            $this->makeId(),
            $this->makeSchedule(),
            'system_standalone',
            $this->makeAmount(),
            PaymentStatus::Unpaid,
            Status::Scheduled,
        );

        self::assertCount(0, $lesson->fireEvents());
    }

    // ─── forEngagement() ─────────────────────────────────────────

    public function testForEngagementSetsAllFields(): void
    {
        $id = $this->makeId();
        $schedule = $this->makeSchedule('2025-11-01', '17:00');
        $amount = $this->makeAmount();

        $lesson = Lesson::forEngagement($id, $schedule, 'eng-xyz', 'tpl_02', $amount, PaymentStatus::NotApplicable, Status::Scheduled);

        self::assertTrue($lesson->id->equals($id));
        self::assertSame('2025-11-01', $lesson->schedule->date->format('Y-m-d'));
        self::assertSame('17:00', $lesson->schedule->time);
        self::assertTrue($lesson->amount->equals($amount));
        self::assertSame(PaymentStatus::NotApplicable, $lesson->paymentStatus);
        self::assertSame(Status::Scheduled, $lesson->status);
        self::assertSame('eng-xyz', $lesson->engagementId);
        self::assertSame('tpl_02', $lesson->packageTemplateId);
    }

    public function testForEngagementFiresNoEvents(): void
    {
        $lesson = Lesson::forEngagement(
            $this->makeId(),
            $this->makeSchedule(),
            'eng-xyz',
            'tpl_02',
            $this->makeAmount(),
            PaymentStatus::NotApplicable,
            Status::Scheduled,
        );

        self::assertCount(0, $lesson->fireEvents());
    }

    // ─── packageTemplateId snapshot ──────────────────────────────

    public function testStandaloneUsesSystemStandaloneByDefault(): void
    {
        $lesson = Lesson::standalone(
            $this->makeId(),
            $this->makeSchedule(),
            'system_standalone',
            $this->makeAmount(),
            PaymentStatus::Unpaid,
            Status::Scheduled,
        );

        self::assertSame('system_standalone', $lesson->packageTemplateId);
    }

    public function testForEngagementSnapshotsPackageTemplateId(): void
    {
        $lesson = Lesson::forEngagement(
            $this->makeId(),
            $this->makeSchedule(),
            'eng-1',
            'tpl_99',
            $this->makeAmount(),
            PaymentStatus::NotApplicable,
            Status::Scheduled,
        );

        self::assertSame('tpl_99', $lesson->packageTemplateId);
    }

    // ─── participant ownership ────────────────────────────────────

    public function testStandaloneHasNoEngagement(): void
    {
        $lesson = Lesson::standalone(
            $this->makeId(),
            $this->makeSchedule(),
            'system_standalone',
            $this->makeAmount(),
            PaymentStatus::Unpaid,
            Status::Scheduled,
        );

        self::assertNull($lesson->engagementId);
    }

    public function testForEngagementHasEngagementId(): void
    {
        $lesson = Lesson::forEngagement(
            $this->makeId(),
            $this->makeSchedule(),
            'eng-abc',
            'tpl_01',
            $this->makeAmount(),
            PaymentStatus::NotApplicable,
            Status::Scheduled,
        );

        self::assertNotNull($lesson->engagementId);
        self::assertSame('eng-abc', $lesson->engagementId);
    }
}
