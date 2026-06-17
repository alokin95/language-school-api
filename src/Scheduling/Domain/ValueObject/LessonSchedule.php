<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\ValueObject;

use App\Shared\Domain\Exception\InvalidArgumentException;
use DateTimeImmutable;
use DateTimeZone;

readonly class LessonSchedule
{
    public function __construct(
        public DateTimeImmutable $date,
        public ?string $time,
        public DateTimeZone $timezone,
    ) {
        if ($time !== null && !preg_match('/^\d{2}:\d{2}$/', $time)) {
            throw new InvalidArgumentException('lesson_schedule.invalid_time_format');
        }
    }

    public function equals(self $other): bool
    {
        return $this->date->format('Y-m-d') === $other->date->format('Y-m-d')
            && $this->time === $other->time
            && $this->timezone->getName() === $other->timezone->getName();
    }
}
