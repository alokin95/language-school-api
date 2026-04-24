<?php

declare(strict_types=1);

namespace App\Student\Application\Command\ConfirmStudentsImport;

use ArrayIterator;
use IteratorAggregate;

use function count;

/**
 * @implements IteratorAggregate<int, ConfirmStudentImportDto>
 */
class ConfirmStudentsImportCollection implements IteratorAggregate
{
    /** @param ConfirmStudentImportDto[] $students */
    public function __construct(public array $students = [])
    {
    }

    public static function create(): self
    {
        return new self();
    }

    public function add(ConfirmStudentImportDto $student): self
    {
        if ($this->contains($student)) {
            return $this;
        }

        return new self([...$this->students, $student]);
    }

    public function contains(ConfirmStudentImportDto $student): bool
    {
        return array_any($this->students, fn (ConfirmStudentImportDto $existing) => $existing->firstName === $student->firstName
            && $existing->lastName === $student->lastName);
    }

    public function isEmpty(): bool
    {
        return count($this->students) === 0;
    }

    /** @return ArrayIterator<int, ConfirmStudentImportDto> */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->students);
    }
}
