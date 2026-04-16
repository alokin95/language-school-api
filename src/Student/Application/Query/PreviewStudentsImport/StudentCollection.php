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
    public function __construct(public array $students = [])
    {
    }

    public static function create(): self
    {
        return new self();
    }

    public function add(StudentDto $student): self
    {
        if ($this->contains($student)) {
            return $this;
        }

        return new self([...$this->students, $student]);
    }

    public function contains(StudentDto $student): bool
    {
        return array_any($this->students, fn (StudentDto $existing) => $existing->firstName === $student->firstName
            && $existing->lastName === $student->lastName);
    }

    /** @return ArrayIterator<int, StudentDto> */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->students);
    }
}
