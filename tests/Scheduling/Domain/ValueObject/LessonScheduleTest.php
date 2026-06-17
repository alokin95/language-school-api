<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Domain\ValueObject;

use App\Scheduling\Domain\ValueObject\LessonSchedule;
use App\Shared\Domain\Exception\InvalidArgumentException;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class LessonScheduleTest extends TestCase
{
    private function make(string $date = '2025-10-15', ?string $time = null, string $tz = 'Europe/Belgrade'): LessonSchedule
    {
        return new LessonSchedule(new DateTimeImmutable($date), $time, new DateTimeZone($tz));
    }

    public function testStoresFields(): void
    {
        $schedule = $this->make('2025-10-15', '10:30', 'Europe/Belgrade');

        self::assertSame('2025-10-15', $schedule->date->format('Y-m-d'));
        self::assertSame('10:30', $schedule->time);
        self::assertSame('Europe/Belgrade', $schedule->timezone->getName());
    }

    public function testNullTimeIsAllowed(): void
    {
        $schedule = $this->make('2025-10-15', null);

        self::assertNull($schedule->time);
    }

    public function testRejectsInvalidTimeFormat(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->make('2025-10-15', '10:30:00');
    }

    public function testRejectsTimeWithLetters(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->make('2025-10-15', 'ab:cd');
    }

    public function testEqualsReturnsTrueForSameValues(): void
    {
        $a = $this->make('2025-10-15', '10:30', 'Europe/Belgrade');
        $b = $this->make('2025-10-15', '10:30', 'Europe/Belgrade');

        self::assertTrue($a->equals($b));
    }

    public function testEqualsReturnsFalseForDifferentDate(): void
    {
        $a = $this->make('2025-10-15', '10:30');
        $b = $this->make('2025-10-16', '10:30');

        self::assertFalse($a->equals($b));
    }

    public function testEqualsReturnsFalseForDifferentTime(): void
    {
        $a = $this->make('2025-10-15', '10:30');
        $b = $this->make('2025-10-15', '11:00');

        self::assertFalse($a->equals($b));
    }

    public function testEqualsReturnsFalseForDifferentTimezone(): void
    {
        $a = $this->make('2025-10-15', '10:30', 'Europe/Belgrade');
        $b = $this->make('2025-10-15', '10:30', 'UTC');

        self::assertFalse($a->equals($b));
    }
}
