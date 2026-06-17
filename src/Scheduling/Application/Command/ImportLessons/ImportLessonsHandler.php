<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Command\ImportLessons;

use App\Scheduling\Application\Port\LessonImportLedger;
use App\Scheduling\Application\Port\ParticipantImportResolver;
use App\Scheduling\Domain\Entity\Lesson;
use App\Scheduling\Domain\Repository\LessonRepository;
use App\Scheduling\Domain\ValueObject\LessonSchedule;
use App\Scheduling\Domain\ValueObject\ParticipantId;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Application\Event\EventDispatcher;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\ValueObject\Money;
use DateTimeZone;

readonly class ImportLessonsHandler implements CommandHandlerInterface
{
    public function __construct(
        private ParticipantImportResolver $participantResolver,
        private LessonRepository $lessonRepository,
        private LessonImportLedger $importLedger,
        private EventDispatcher $eventDispatcher,
    ) {
    }

    public function __invoke(ImportLessons $command): void
    {
        $idMap = $this->participantResolver->resolveAll($command->participantNames());

        /** @var array<string, int> $occurrenceCount tracks how many times each (date-participantId) has been seen this batch */
        $occurrenceCount = [];

        foreach ($command->lessonRows as $row) {
            $rawId = $idMap->resolveId($row->participantName);

            if ($rawId === null) {
                continue;
            }

            $participantId = new ParticipantId($rawId);
            $baseKey = $row->date->format('Y-m-d') . '-' . $rawId;
            $occurrenceCount[$baseKey] = ($occurrenceCount[$baseKey] ?? 0) + 1;
            $occurrence = $occurrenceCount[$baseKey];

            if ($this->importLedger->hasBeenImported($row->date, $participantId, $occurrence)) {
                continue;
            }

            $lesson = Lesson::import(
                $this->lessonRepository->getNextId(),
                new LessonSchedule($row->date, null, new DateTimeZone('Europe/Belgrade')),
                $participantId,
                $row->participantName,
                new Money($row->amountCents, Currency::RSD),
                $row->paymentStatus,
                $row->status,
            );

            if (!$command->dryRun) {
                $this->lessonRepository->save($lesson);
                $this->importLedger->record($row->date, $participantId, $occurrence);

                foreach ($lesson->fireEvents() as $event) {
                    $this->eventDispatcher->dispatch($event);
                }
            }
        }
    }
}
