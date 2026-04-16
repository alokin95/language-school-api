<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Command\Import\ConfirmLessonsImport;

use ArrayIterator;
use IteratorAggregate;

/**
 * @implements IteratorAggregate<int, ConfirmLessonDto>
 */
class ConfirmLessonImportCollection implements IteratorAggregate
{
    /** @var array<int, ConfirmLessonDto> */
    private array $items = [];

    public function add(ConfirmLessonDto $lessonDto): void
    {
        $this->items[] = $lessonDto;
    }

    /**
     * @return ArrayIterator<int, ConfirmLessonDto>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }
}
