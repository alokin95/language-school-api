<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Doctrine;

use App\Scheduling\Application\Port\LessonImportLedger;
use App\Scheduling\Domain\ValueObject\ParticipantId;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;

final readonly class DoctrineLessonImportLedger implements LessonImportLedger
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @throws Exception
     */
    public function hasBeenImported(DateTimeImmutable $date, ParticipantId $participantId, int $occurrence): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT 1 FROM lesson_import_ledger WHERE date = ? AND participant_id = ? AND occurrence = ?',
            [$date->format('Y-m-d'), $participantId->value, $occurrence],
        );
    }

    /**
     * @throws Exception
     */
    public function record(DateTimeImmutable $date, ParticipantId $participantId, int $occurrence): void
    {
        $this->connection->insert('lesson_import_ledger', [
            'date' => $date->format('Y-m-d'),
            'participant_id' => $participantId->value,
            'occurrence' => $occurrence,
        ]);
    }
}
