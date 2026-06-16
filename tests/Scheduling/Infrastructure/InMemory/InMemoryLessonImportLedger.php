<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Infrastructure\InMemory;

use App\Scheduling\Application\Port\LessonImportLedger;
use App\Scheduling\Domain\ValueObject\ParticipantId;
use DateTimeImmutable;

final class InMemoryLessonImportLedger implements LessonImportLedger
{
    /** @var array<string, true> */
    private array $records = [];

    public function hasBeenImported(DateTimeImmutable $date, ParticipantId $participantId, int $occurrence): bool
    {
        return isset($this->records[$this->key($date, $participantId, $occurrence)]);
    }

    public function record(DateTimeImmutable $date, ParticipantId $participantId, int $occurrence): void
    {
        $this->records[$this->key($date, $participantId, $occurrence)] = true;
    }

    private function key(DateTimeImmutable $date, ParticipantId $participantId, int $occurrence): string
    {
        return $date->format('Y-m-d') . '-' . $participantId->value . '-' . $occurrence;
    }
}
