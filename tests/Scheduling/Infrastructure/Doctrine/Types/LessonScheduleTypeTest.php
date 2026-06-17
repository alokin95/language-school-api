<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Infrastructure\Doctrine\Types;

use App\Scheduling\Domain\ValueObject\LessonSchedule;
use App\Scheduling\Infrastructure\Doctrine\Types\LessonScheduleType;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use PHPUnit\Framework\TestCase;

final class LessonScheduleTypeTest extends TestCase
{
    private LessonScheduleType $type;
    private MySQLPlatform $platform;

    protected function setUp(): void
    {
        $this->type = new LessonScheduleType();
        $this->platform = new MySQLPlatform();
    }

    public function testConvertsToDatabase(): void
    {
        $schedule = new LessonSchedule(
            new DateTimeImmutable('2025-10-15'),
            '10:30',
            new DateTimeZone('Europe/Belgrade'),
        );

        $result = $this->type->convertToDatabaseValue($schedule, $this->platform);

        self::assertIsString($result);
        $data = json_decode($result, true);
        self::assertSame('2025-10-15', $data['date']);
        self::assertSame('10:30', $data['time']);
        self::assertSame('Europe/Belgrade', $data['tz']);
    }

    public function testConvertsNullTimeToDatabase(): void
    {
        $schedule = new LessonSchedule(
            new DateTimeImmutable('2025-10-15'),
            null,
            new DateTimeZone('Europe/Belgrade'),
        );

        $result = $this->type->convertToDatabaseValue($schedule, $this->platform);
        $data = json_decode($result, true);

        self::assertArrayHasKey('time', $data);
        self::assertNull($data['time']);
    }

    public function testConvertsToPHP(): void
    {
        $json = '{"date":"2025-10-15","time":"10:30","tz":"Europe/Belgrade"}';

        $result = $this->type->convertToPHPValue($json, $this->platform);

        self::assertInstanceOf(LessonSchedule::class, $result);
        self::assertSame('2025-10-15', $result->date->format('Y-m-d'));
        self::assertSame('10:30', $result->time);
        self::assertSame('Europe/Belgrade', $result->timezone->getName());
    }

    public function testConvertsToPHPWithNullTime(): void
    {
        $json = '{"date":"2025-10-15","time":null,"tz":"Europe/Belgrade"}';

        $result = $this->type->convertToPHPValue($json, $this->platform);

        self::assertNull($result->time);
    }

    public function testConvertsToPHPWithNullValue(): void
    {
        self::assertNull($this->type->convertToPHPValue(null, $this->platform));
    }

    public function testRoundtrip(): void
    {
        $original = new LessonSchedule(
            new DateTimeImmutable('2025-10-15'),
            '14:00',
            new DateTimeZone('Europe/Belgrade'),
        );

        $db = $this->type->convertToDatabaseValue($original, $this->platform);
        $restored = $this->type->convertToPHPValue($db, $this->platform);

        self::assertTrue($original->equals($restored));
    }
}
