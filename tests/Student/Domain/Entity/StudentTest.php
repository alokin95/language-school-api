<?php

declare(strict_types=1);

namespace App\Tests\Student\Domain\Entity;

use App\Shared\Domain\Event\DomainEvent;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\ValueObject\StudentId;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Ulid;

final class StudentTest extends TestCase
{
    protected function setUp(): void
    {
        DomainEvent::setClock(new FixedClock());
    }

    private function makeId(): StudentId
    {
        return new StudentId(new Ulid()->toString());
    }

    public function testImportAllowsNullLastName(): void
    {
        $student = Student::import($this->makeId(), 'Četvrtaci', null);

        self::assertNull($student->lastName);
        self::assertSame('Četvrtaci', $student->fullName);
    }

    public function testImportWithLastNameBuildsFullName(): void
    {
        $student = Student::import($this->makeId(), 'Nikolina', 'Gagovic');

        self::assertSame('Gagovic', $student->lastName);
        self::assertSame('Nikolina Gagovic', $student->fullName);
    }

    public function testCreateRequiresLastName(): void
    {
        $this->expectException(\App\Shared\Domain\Exception\InvalidArgumentException::class);

        Student::create($this->makeId(), 'Ana', '', \App\Student\Domain\Enum\StudentType::OneOnOne);
    }

    public function testCreateRejectsEmptyFirstName(): void
    {
        $this->expectException(\App\Shared\Domain\Exception\InvalidArgumentException::class);

        Student::import($this->makeId(), '', null);
    }

    public function testImportRecordsEvent(): void
    {
        $student = Student::import($this->makeId(), 'Luka i Sofija', null);

        $events = $student->fireEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(\App\Student\Domain\Event\StudentImported::class, $events[0]);
    }
}
