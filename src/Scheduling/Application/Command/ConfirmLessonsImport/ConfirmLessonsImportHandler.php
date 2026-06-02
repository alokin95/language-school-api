<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Command\ConfirmLessonsImport;

use App\Scheduling\Domain\Entity\Lesson;
use App\Scheduling\Domain\Repository\LessonRepository;
use App\Scheduling\Domain\ValueObject\ParticipantId;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\ValueObject\Money;

readonly class ConfirmLessonsImportHandler implements CommandHandlerInterface
{
    public function __construct(
        private LessonRepository $lessonRepository,
    ) {
    }

    public function __invoke(ConfirmLessonsImport $importLessons): void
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

    // TODO Fix this class!
    private function createLesson(ConfirmLessonDto $lessonDto): Lesson
    {
        $lessonId = $this->lessonRepository->getNextId();
        //        $participantId = $this->getParticipantIdFromFullName($lessonDto->firstName, $lessonDto->lastname);
        $participantId = new ParticipantId('id');

        return Lesson::import(
            $lessonId,
            $lessonDto->date,
            $participantId,
            new Money($lessonDto->amount, Currency::RSD),
            $lessonDto->paymentStatus,
            $lessonDto->status,
        );
    }
}
