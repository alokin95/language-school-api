<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Query;

use App\Scheduling\Application\Port\PreviewLessonImport\ParticipantResolver;
use App\Scheduling\Application\Port\PreviewLessonImport\ResolvedParticipant;
use App\Scheduling\Application\Port\PreviewLessonImport\ResolvedParticipantCollection;
use App\Scheduling\Application\Port\PreviewLessonImport\UnresolvedParticipant;
use App\Scheduling\Application\Port\PreviewLessonImport\UnresolvedParticipantCollection;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;

readonly class ReadModelParticipantResolver implements ParticipantResolver
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @throws Exception
     */
    public function bulkResolveByName(UnresolvedParticipantCollection $unresolvedParticipantCollection): ResolvedParticipantCollection
    {
        $resolvedParticipants = ResolvedParticipantCollection::create();
        $unresolvedStudents = $unresolvedParticipantCollection->all();

        if (empty($unresolvedStudents)) {
            return $resolvedParticipants;
        }

        $firstNames = array_unique(array_map(fn (UnresolvedParticipant $p) => $p->firstName, $unresolvedStudents));
        $lastNames = array_unique(array_map(fn (UnresolvedParticipant $p) => $p->lastName, $unresolvedStudents));

        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, first_name, last_name FROM student_read_model WHERE first_name IN (?) AND last_name IN (?)',
            [$firstNames, $lastNames],
            [ArrayParameterType::STRING, ArrayParameterType::STRING],
        );

        $lookup = [];
        foreach ($rows as $row) {
            $key = $row['first_name'] . "\0" . $row['last_name'];
            $lookup[$key] = $row;
        }

        foreach ($unresolvedStudents as $unresolved) {
            $key = $unresolved->firstName . "\0" . $unresolved->lastName;

            if (!isset($lookup[$key])) {
                continue;
            }

            $resolvedParticipants = $resolvedParticipants->add(new ResolvedParticipant(
                $unresolved->firstName,
                $unresolved->lastName,
                $lookup[$key]['id'],
            ));
        }

        return $resolvedParticipants;
    }
}
