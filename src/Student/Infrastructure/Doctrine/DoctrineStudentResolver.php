<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Doctrine;

use App\Scheduling\Application\Port\PreviewLessonImport\ParticipantResolver;
use App\Scheduling\Application\Port\PreviewLessonImport\ResolvedParticipant;
use App\Scheduling\Application\Port\PreviewLessonImport\ResolvedParticipantCollection;
use App\Scheduling\Application\Port\PreviewLessonImport\UnresolvedParticipant;
use App\Scheduling\Application\Port\PreviewLessonImport\UnresolvedParticipantCollection;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\Repository\StudentRepository;
use App\Student\Domain\Specification\StudentFirstNamesIn;
use App\Student\Domain\Specification\StudentLastNamesIn;

readonly class DoctrineStudentResolver implements ParticipantResolver
{
    public function __construct(
        private StudentRepository $studentRepository,
    ) {
    }

    public function bulkResolveByName(UnresolvedParticipantCollection $unresolvedParticipantCollection): ResolvedParticipantCollection
    {
        $resolvedParticipants = new ResolvedParticipantCollection();

        $unresolvedStudents = $unresolvedParticipantCollection->all();

        if (empty($unresolvedStudents)) {
            return $resolvedParticipants;
        }

        $firstNames = array_unique(array_map(fn (UnresolvedParticipant $p) => $p->firstName, $unresolvedStudents));
        $lastNames = array_unique(array_map(fn (UnresolvedParticipant $p) => $p->lastName, $unresolvedStudents));

        $criteria = new StudentFirstNamesIn($firstNames)
            ->and(new StudentLastNamesIn($lastNames));

        $students = $this->studentRepository->searchBy($criteria);

        $lookup = [];
        /** @var Student $student */
        foreach ($students as $student) {
            $key = $student->firstName . "\0" . $student->lastName;
            $lookup[$key] = $student;
        }

        foreach ($unresolvedStudents as $unresolvedStudent) {
            $key = $unresolvedStudent->firstName . "\0" . $unresolvedStudent->lastName;
            if (!isset($lookup[$key])) {
                continue;
            }
            $student = $lookup[$key];
            $resolvedParticipants->add(
                new ResolvedParticipant(
                    $student->firstName,
                    $student->lastName,
                    $student->id->value,
                ),
            );
        }

        return $resolvedParticipants;
    }

    /**
     * @param array $ids <int, int>
     */
    public function bulkCheckIds(array $ids): bool
    {
        return false;
    }
}
