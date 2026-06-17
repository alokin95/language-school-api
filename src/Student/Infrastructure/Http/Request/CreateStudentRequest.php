<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Http\Request;

use App\Student\Application\Command\CreateStudent\CreateStudent;
use App\Student\Domain\Enum\StudentType;
use App\Student\Domain\ValueObject\StudentId;

class CreateStudentRequest
{
    // TODO: expose type as a request field once the admin UI supports selecting student type
    public StudentType $type;

    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly ?string $phone = null,
        public readonly ?string $nickname = null,
        public readonly ?string $email = null,
    ) {
        $this->type = StudentType::OneOnOne;
    }

    public function toCommand(StudentId $studentId): CreateStudent
    {
        return new CreateStudent(
            id: $studentId,
            firstName: $this->firstName,
            lastName: $this->lastName,
            type: $this->type->value,
            phone: $this->phone,
            nickname: $this->nickname,
            email: $this->email,
        );
    }
}
