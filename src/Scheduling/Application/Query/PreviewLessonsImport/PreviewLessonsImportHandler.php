<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonsImport;

use App\Scheduling\Application\Port\PreviewLessonImport\ParticipantResolver;
use App\Scheduling\Application\Port\PreviewLessonImport\UnresolvedParticipant;
use App\Scheduling\Application\Port\PreviewLessonImport\UnresolvedParticipantCollection;
use Generator;

use function count;

readonly class PreviewLessonsImportHandler
{
    public function __construct(
        private LessonParser $lessonParser,
        private ParticipantResolver $studentResolver,
    ) {
    }

    public function __invoke(PreviewLessonsImport $importLessons): Generator
    {
        $bufferSize = 100;
        $lessonBuffer = [];
        $unresolvedParticipantsCollection = new UnresolvedParticipantCollection();

        foreach ($this->lessonParser->parse($importLessons->file) as $row) {
            if (!$row->isValid) {
                yield $row;
                continue;
            }

            $lessonBuffer[] = $row;

            $unresolvedParticipantsCollection->add(
                new UnresolvedParticipant($row->lesson->firstName, $row->lesson->lastName),
            );

            if (count($lessonBuffer) >= $bufferSize) {
                $this->studentResolver->bulkResolveByName($unresolvedParticipantsCollection);
                yield from $lessonBuffer;
                $lessonBuffer = [];
                $unresolvedParticipantsCollection = new UnresolvedParticipantCollection();
            }
        }

        if (count($lessonBuffer) > 0) {
            $this->studentResolver->bulkResolveByName($unresolvedParticipantsCollection);
            yield from $lessonBuffer;
        }
    }
}
