<?php

declare(strict_types=1);

namespace App\Student\Application\Command\CreateStudent;

use App\Student\Domain\Enum\Type;

class CreateStudentDto
{
    public Type $type;

    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly ?string $phone = null,
        public readonly ?string $nickname = null,
        public readonly ?string $email = null,
    ) {
        $this->type = Type::OneOnOne;
    }
}
