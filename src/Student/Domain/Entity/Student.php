<?php

declare(strict_types=1);

namespace App\Student\Domain\Entity;

use App\Shared\Domain\Entity\AggregateRoot;
use App\Shared\Domain\Exception\InvalidArgumentException;
use App\Student\Domain\Enum\StudentType;
use App\Student\Domain\Event\StudentCreated;
use App\Student\Domain\Event\StudentImported;
use App\Student\Domain\ValueObject\StudentId;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'students')]
class Student extends AggregateRoot
{
    #[ORM\Id]
    #[ORM\Column(type: 'student_id')]
    #[ORM\GeneratedValue(strategy: 'NONE')]
    public private(set) StudentId $id {
        get => $this->id;
        set {
            $this->id = $value;
        }
    }

    #[ORM\Column(type: 'string', length: 255)]
    public private(set) string $firstName {
        get => $this->firstName;
        set {
            $this->firstName = $value;
        }
    }

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    public private(set) ?string $lastName {
        get => $this->lastName;
        set {
            $this->lastName = $value;
        }
    }

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    public ?string $nickname {
        get => $this->nickname;
        set {
            $this->nickname = $value;
        }
    }

    public ?string $email {
        get => $this->email;
        set {
            $this->email = $value;
        }
    }

    public ?string $phone {
        get => $this->phone;
        set {
            $this->phone = $value;
        }
    }

    public StudentType $type {
        get => $this->type;
        set {
            $this->type = $value;
        }
    }

    public string $fullName {
        get => $this->lastName !== null
            ? $this->firstName . ' ' . $this->lastName
            : $this->firstName;
    }

    private function __construct(
        StudentId $id,
        string $firstName,
        ?string $lastName,
        StudentType $type = StudentType::OneOnOne,
        ?string $nickname = null,
        ?string $email = null,
        ?string $phone = null,
    ) {
        if (trim($firstName) === '') {
            throw new InvalidArgumentException('student.first_name_empty');
        }

        $this->id = $id;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->type = $type;
        $this->nickname = $nickname;
        $this->email = $email;
        $this->phone = $phone;
    }

    public static function import(StudentId $id, string $firstName, ?string $lastName, ?string $email = null): self
    {
        $student = new self($id, $firstName, $lastName, StudentType::OneOnOne, null, $email);
        $student->recordEvent(new StudentImported($id, $firstName, $lastName));

        return $student;
    }

    public static function create(
        StudentId $id,
        string $firstName,
        string $lastName,
        StudentType $type,
        ?string $nickname = null,
        ?string $email = null,
        ?string $phone = null,
    ): self {
        if (trim($lastName) === '') {
            throw new InvalidArgumentException('student.last_name_empty');
        }

        $student = new self($id, $firstName, $lastName, $type, $nickname, $email, $phone);

        $student->recordEvent(new StudentCreated($id, $firstName, $lastName, $type, $nickname, $email, $phone));

        return $student;
    }
}
