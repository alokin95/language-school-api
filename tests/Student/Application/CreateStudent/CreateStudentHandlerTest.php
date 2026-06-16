<?php

declare(strict_types=1);

namespace App\Tests\Student\Application\CreateStudent;

use App\Shared\Application\Event\EventDispatcher;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\Exception\InvalidArgumentException;
use App\Student\Application\Command\CreateStudent\CreateStudent;
use App\Student\Application\Command\CreateStudent\CreateStudentHandler;
use App\Student\Domain\Enum\StudentType;
use App\Student\Domain\Event\StudentCreated;
use App\Student\Domain\ValueObject\StudentId;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use App\Tests\Student\Infrastructure\InMemory\InMemoryStudentRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Ulid;

final class CreateStudentHandlerTest extends TestCase
{
    private InMemoryStudentRepository $repository;
    private CreateStudentHandler $handler;

    protected function setUp(): void
    {
        DomainEvent::setClock(new FixedClock());
        $this->repository = new InMemoryStudentRepository();
        $this->handler = new CreateStudentHandler($this->repository, $this->nullDispatcher());
    }

    public function testCreatesStudentAndPersists(): void
    {
        ($this->handler)($this->command());

        self::assertSame(1, $this->repository->countAll());
    }

    public function testCreatedStudentHasCorrectFields(): void
    {
        $id = new StudentId(new Ulid()->toString());
        ($this->handler)(new CreateStudent(
            id: $id,
            firstName: 'Ana',
            lastName: 'Petrović',
            type: StudentType::OneOnOne->value,
            phone: '+381641234567',
            nickname: 'Aca',
            email: 'ana@test.com',
        ));

        $student = $this->repository->all()[0];
        self::assertSame('Ana', $student->firstName);
        self::assertSame('Petrović', $student->lastName);
        self::assertSame(StudentType::OneOnOne, $student->type);
        self::assertSame('+381641234567', $student->phone);
        self::assertSame('Aca', $student->nickname);
        self::assertSame('ana@test.com', $student->email);
    }

    public function testFiresStudentCreatedEvent(): void
    {
        $dispatchedEvents = [];
        $dispatcher = new class($dispatchedEvents) implements EventDispatcher {
            public function __construct(private array &$events)
            {
            }

            public function dispatch(object $event): void
            {
                $this->events[] = $event;
            }
        };

        $handler = new CreateStudentHandler($this->repository, $dispatcher);
        ($handler)($this->command());

        self::assertCount(1, $dispatchedEvents);
        self::assertInstanceOf(StudentCreated::class, $dispatchedEvents[0]);
    }

    public function testUnknownTypeThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('student.type_unknown');

        ($this->handler)(new CreateStudent(
            id: new StudentId(new Ulid()->toString()),
            firstName: 'Ana',
            lastName: 'Petrović',
            type: 'unicorn',
        ));
    }

    public function testEmptyFirstNameThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('student.first_name_empty');

        ($this->handler)(new CreateStudent(
            id: new StudentId(new Ulid()->toString()),
            firstName: '  ',
            lastName: 'Petrović',
            type: StudentType::OneOnOne->value,
        ));
    }

    private function command(): CreateStudent
    {
        return new CreateStudent(
            id: new StudentId(new Ulid()->toString()),
            firstName: 'Marko',
            lastName: 'Nikolić',
            type: StudentType::OneOnOne->value,
        );
    }

    private function nullDispatcher(): EventDispatcher
    {
        return new class implements EventDispatcher {
            public function dispatch(object $event): void
            {
            }
        };
    }
}
