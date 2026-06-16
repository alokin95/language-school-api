<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port;

use App\Scheduling\Domain\ValueObject\ParticipantId;
use DateTimeImmutable;

interface LessonImportLedger
{
    public function hasBeenImported(DateTimeImmutable $date, ParticipantId $participantId, int $occurrence): bool;

    public function record(DateTimeImmutable $date, ParticipantId $participantId, int $occurrence): void;
}
