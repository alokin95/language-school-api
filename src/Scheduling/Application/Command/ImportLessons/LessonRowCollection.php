<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Command\ImportLessons;

use ArrayIterator;
use Countable;
use IteratorAggregate;

use function count;

/** @implements IteratorAggregate<int, LessonRow> */
final readonly class LessonRowCollection implements IteratorAggregate, Countable
{
    /** @param LessonRow[] $items */
    public function __construct(private array $items = [])
    {
    }

    /** @param LessonRow[] $items */
    public static function fromArray(array $items): self
    {
        return new self($items);
    }

    /** @return ArrayIterator<int, LessonRow> */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }
}
