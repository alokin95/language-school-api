<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Doctrine\Types;

use App\Scheduling\Domain\ValueObject\LessonSchedule;
use DateInvalidTimeZoneException;
use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

use function is_array;
use function is_string;
use function json_decode;
use function json_encode;

class LessonScheduleType extends Type
{
    public const string NAME = 'lesson_schedule';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'JSON';
    }

    /**
     * @throws DateMalformedStringException
     * @throws DateInvalidTimeZoneException
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?LessonSchedule
    {
        if ($value === null) {
            return null;
        }

        $data = is_string($value) ? json_decode($value, true) : $value;

        if (!is_array($data)) {
            return null;
        }

        $date = $data['date'] ?? null;
        $time = $data['time'] ?? null;
        $tz = $data['tz'] ?? null;

        if (!is_string($date) || !is_string($tz)) {
            return null;
        }

        return new LessonSchedule(
            new DateTimeImmutable($date),
            is_string($time) ? $time : null,
            new DateTimeZone($tz),
        );
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if (!$value instanceof LessonSchedule) {
            return null;
        }

        return json_encode([
            'date' => $value->date->format('Y-m-d'),
            'time' => $value->time,
            'tz' => $value->timezone->getName(),
        ]) ?: null;
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
