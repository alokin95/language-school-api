<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Entity;

use App\Scheduling\Domain\ValueObject\LessonId;
use App\Shared\Domain\Entity\AggregateRoot;

class Lesson extends AggregateRoot
{
    public private(set) LessonId $id {
        get => $this->id;
    }

    public function __construct(LessonId $id)
    {
        $this->id = $id;
    }
}
