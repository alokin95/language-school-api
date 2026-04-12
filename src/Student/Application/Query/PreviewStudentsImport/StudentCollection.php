<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

use ArrayIterator;
use IteratorAggregate;

/**
 * @implements IteratorAggregate<int, StudentDto>
 */
class StudentCollection implements IteratorAggregate
{
    /** @var StudentDto[] */
    private array $items = [];

    public function add(StudentDto $studentDto): void
    {
        $this->items[] = $studentDto;
    }

    /** @return ArrayIterator<int, StudentDto> */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }
}
