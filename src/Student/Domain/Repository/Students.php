<?php

declare(strict_types=1);

namespace App\Student\Domain\Repository;

use App\Student\Domain\Entity\Student;
use ArrayIterator;
use IteratorAggregate;

/**
 * @implements IteratorAggregate<int, Student>
 */
final readonly class Students implements IteratorAggregate
{
    /** @param Student[] $items */
    public function __construct(private array $items = [])
    {
    }

    /** @return ArrayIterator<int, Student> */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }
}
