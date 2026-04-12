<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Import;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

class LessonCollection implements IteratorAggregate
{
    private array $items = [];

    public function add(object $item): void
    {
        $this->items[] = $item;
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
