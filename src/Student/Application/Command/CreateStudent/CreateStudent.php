<?php

declare(strict_types=1);

namespace App\Student\Application\Command\CreateStudent;

use App\Student\Domain\ValueObject\StudentId;

readonly class CreateStudent
{
    public function __construct(
        public StudentId $id,
        public string $firstName,
        public string $lastName,
        public string $type,
        public ?string $phone = null,
        public ?string $nickname = null,
        public ?string $email = null,
    ) {
    }
}
