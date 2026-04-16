<?php

declare(strict_types=1);

namespace App\Student\Domain\Entity;

use App\Shared\Domain\Entity\AggregateRoot;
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
    }

    #[ORM\Column(type: 'string', length: 255)]
    public private(set) string $firstName {
        get => $this->firstName;
    }

    #[ORM\Column(type: 'string', length: 255)]
    public private(set) string $lastName {
        get => $this->lastName;
    }

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $nickname {
        get => $this->nickname;
        set {
            $this->nickname = $value;
        }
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
