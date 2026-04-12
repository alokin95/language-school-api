<?php

declare(strict_types=1);

namespace App\Student\Domain\Entity;

use App\Shared\Domain\Entity\AggregateRoot;
use App\Student\Domain\ValueObject\StudentId;

class Student extends AggregateRoot
{
    public private(set) StudentId $id {
        get => $this->id;
    }

    public private(set) string $firstName {
        get => $this->firstName;
    }

    public private(set) string $lastName {
        get => $this->lastName;
    }

    public string $fullName {
        get => $this->firstName . ' ' . $this->lastName;
    }

    public function __construct(StudentId $id, string $firstName, string $lastName)
    {
        $this->id = $id;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
    }
}
