<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Command\ImportLessons;

use App\Shared\Domain\Collection\StringCollection;
use ArrayIterator;
use Countable;
use IteratorAggregate;

use function count;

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

    public function participantNames(): StringCollection
    {
        return StringCollection::fromArray(
            array_values(array_unique(
                array_map(static fn (LessonRow $row) => $row->participantName, $this->items),
            )),
        );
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
