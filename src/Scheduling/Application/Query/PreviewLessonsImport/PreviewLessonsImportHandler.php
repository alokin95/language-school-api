<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonsImport;

use App\Scheduling\Application\Port\PreviewLessonImport\ParticipantResolver;
use App\Scheduling\Application\Port\PreviewLessonImport\ResolvedParticipant;
use App\Scheduling\Application\Port\PreviewLessonImport\ResolvedParticipantCollection;
use App\Scheduling\Application\Port\PreviewLessonImport\UnresolvedParticipant;
use App\Scheduling\Application\Port\PreviewLessonImport\UnresolvedParticipantCollection;
use App\Shared\Application\Query\QueryHandlerInterface;
use Generator;

use function count;

readonly class PreviewLessonsImportHandler implements QueryHandlerInterface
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
        $unresolvedParticipants = UnresolvedParticipantCollection::create();

        foreach ($this->lessonParser->parse($importLessons->file) as $row) {
            if (!$row->isValid) {
                yield PreviewRowReadModel::fromParsedRow($row, null);
                continue;
            }

            $lessonBuffer[] = $row;
            $unresolvedParticipants = $unresolvedParticipants->add(
                new UnresolvedParticipant($row->firstName, $row->lastName),
            );

            if (count($lessonBuffer) >= $bufferSize) {
                yield from $this->resolveAndFlush($lessonBuffer, $unresolvedParticipants);
                $lessonBuffer = [];
                $unresolvedParticipants = UnresolvedParticipantCollection::create();
            }
        }

        if (count($lessonBuffer) > 0) {
            yield from $this->resolveAndFlush($lessonBuffer, $unresolvedParticipants);
        }
    }

    private function resolveAndFlush(array $lessonBuffer, UnresolvedParticipantCollection $unresolvedParticipants): Generator
    {
        $resolved = $this->studentResolver->bulkResolveByName($unresolvedParticipants);
        $resolvedByName = $this->indexByName($resolved);

        foreach ($lessonBuffer as $row) {
            $key = $row->firstName . '|' . $row->lastName;
            yield PreviewRowReadModel::fromParsedRow($row, $resolvedByName[$key] ?? null);
        }
    }

    /** @return array<string, ResolvedParticipant> */
    private function indexByName(ResolvedParticipantCollection $collection): array
    {
        $map = [];
        foreach ($collection->all() as $participant) {
            $map[$participant->firstName . '|' . $participant->lastName] = $participant;
        }

        return $map;
    }
}
