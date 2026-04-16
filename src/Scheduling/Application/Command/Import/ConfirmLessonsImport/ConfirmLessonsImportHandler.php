<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Command\Import\ConfirmLessonsImport;

use App\Scheduling\Application\Port\PreviewLessonImport\ParticipantResolver;
use App\Scheduling\Domain\Entity\Lesson;
use App\Scheduling\Domain\Repository\LessonRepository;
use App\Scheduling\Domain\ValueObject\ParticipantId;
use App\Shared\Enum\Currency;
use App\Shared\ValueObject\Money;

readonly class ConfirmLessonsImportHandler
{
    public function __construct(
        private LessonRepository $lessonRepository,
        private ParticipantResolver $participantResolver,
    ) {
    }

    public function handle(ConfirmLessonsImport $importLessons): void
    {
        $createdLessons = [];

        foreach ($importLessons->lessonCollection as $lessonDto) {
            $lesson = $this->createLesson($lessonDto);
            $createdLessons[] = $lesson;
            $this->lessonRepository->save($lesson);
        }

        $this->fireEvents($createdLessons);
    }

    /** @param Lesson[] $createdLessons */
    private function fireEvents(array $createdLessons): void
    {
        foreach ($createdLessons as $lesson) {
            $lesson->fireEvents();
        }
    }

    private function createLesson(ConfirmLessonDto $lessonDto): Lesson
    {
        $lessonId = $this->lessonRepository->getNextId();
        $participantId = $this->getParticipantIdFromFullName($lessonDto->firstName, $lessonDto->lastname);

        return Lesson::import(
            $lessonId,
            $lessonDto->date,
            $participantId,
            new Money($lessonDto->amount, Currency::RSD),
            $lessonDto->paymentStatus,
            $lessonDto->status,
        );
    }

    private function getParticipantIdFromFullName(string $firstName, string $lastname): ParticipantId
    {
        $studentId = $this->participantResolver->getStudentByFullName($firstName, $lastname);

        return new ParticipantId($studentId->value);
    }
}
