<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Repository;

use App\Scheduling\Domain\Entity\Lesson;
use App\Scheduling\Domain\ValueObject\LessonId;

interface LessonRepository
{
    public function save(Lesson $lesson): void;

    public function getNextId(): LessonId;

    public function countAll(): int;
}
