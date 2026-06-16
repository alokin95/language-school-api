<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Infrastructure\InMemory;

use App\Scheduling\Domain\Entity\Lesson;
use App\Scheduling\Domain\Repository\LessonRepository;
use App\Scheduling\Domain\ValueObject\LessonId;
use Symfony\Component\Uid\Ulid;

use function count;

class InMemoryLessonRepository implements LessonRepository
{
    /** @var array<string, Lesson> */
    private array $lessons = [];

    public function save(Lesson $lesson): void
    {
        $this->lessons[$lesson->id->value] = $lesson;
    }

    public function getNextId(): LessonId
    {
        return new LessonId(Ulid::generate());
    }

    public function all(): array
    {
        return array_values($this->lessons);
    }

    public function countAll(): int
    {
        return count($this->lessons);
    }
}
