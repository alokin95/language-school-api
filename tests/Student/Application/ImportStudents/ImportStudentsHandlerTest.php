<?php

declare(strict_types=1);

namespace App\Tests\Student\Application\ImportStudents;

use App\Shared\Application\Event\EventDispatcher;
use App\Shared\Domain\Collection\StringCollection;
use App\Shared\Domain\Event\DomainEvent;
use App\Student\Application\Command\ImportStudents\ImportStudents;
use App\Student\Application\Command\ImportStudents\ImportStudentsHandler;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use App\Tests\Student\Infrastructure\InMemory\InMemoryStudentRepository;
use PHPUnit\Framework\TestCase;

final class ImportStudentsHandlerTest extends TestCase
{
    private InMemoryStudentRepository $repo;
    private ImportStudentsHandler $handler;

    protected function setUp(): void
    {
        DomainEvent::setClock(new FixedClock());
        $this->repo = new InMemoryStudentRepository();
        $this->handler = new ImportStudentsHandler(
            $this->repo,
            $this->repo,
            new class implements EventDispatcher {
                public function dispatch(object $event): void
                {
                }
            },
        );
    }

    private function handle(array $names): void
    {
        ($this->handler)(new ImportStudents(StringCollection::fromArray($names)));
    }

    public function testCreatesStudentsFromNames(): void
    {
        $this->handle(['Elena Nedeljkovic', 'Mihailo Zunic']);

        self::assertSame(2, $this->repo->countAll());
    }

    public function testSplitsFirstAndLastName(): void
    {
        $this->handle(['Elena Nedeljkovic']);

        $students = $this->repo->all();
        self::assertSame('Elena', $students[0]->firstName);
        self::assertSame('Nedeljkovic', $students[0]->lastName);
    }

    public function testNameWithConjunctionStoredAsSingleFirstName(): void
    {
        $this->handle(['Jasmina I Bosko']);

        $students = $this->repo->all();
        self::assertSame('Jasmina I Bosko', $students[0]->firstName);
        self::assertNull($students[0]->lastName);
    }

    public function testSkipsDuplicateOnSecondRun(): void
    {
        $this->handle(['Elena Nedeljkovic']);
        $this->handle(['Elena Nedeljkovic']);

        self::assertSame(1, $this->repo->countAll());
    }

    public function testIdempotentWithMultipleNames(): void
    {
        $this->handle(['Elena Nedeljkovic', 'Mihailo Zunic']);
        $this->handle(['Elena Nedeljkovic', 'Mihailo Zunic', 'Katarina Cobic']);

        self::assertSame(3, $this->repo->countAll());
    }

    public function testHandlerIsVoid(): void
    {
        $result = ($this->handler)(new ImportStudents(StringCollection::fromArray(['Ana'])));

        self::assertNull($result);
    }
}
