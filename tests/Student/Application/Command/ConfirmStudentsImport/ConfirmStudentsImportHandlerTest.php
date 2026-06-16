<?php

declare(strict_types=1);

namespace App\Tests\Student\Application\Command\ConfirmStudentsImport;

use App\Shared\Domain\Event\DomainEvent;
use App\Student\Application\Command\ConfirmStudentsImport\ConfirmStudentImportDto;
use App\Student\Application\Command\ConfirmStudentsImport\ConfirmStudentsImport;
use App\Student\Application\Command\ConfirmStudentsImport\ConfirmStudentsImportCollection;
use App\Student\Application\Command\ConfirmStudentsImport\ConfirmStudentsImportHandler;
use App\Student\Domain\Event\StudentImported;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use App\Tests\Student\Infrastructure\InMemory\InMemoryStudentRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

/**
 * Unit test — tests ConfirmStudentsImportHandler in isolation.
 *
 * Unit test: all dependencies are replaced with in-memory fakes. Verifies
 * deduplication logic (within-batch and cross-batch), aggregate creation,
 * and event dispatching — without touching the database.
 */
class ConfirmStudentsImportHandlerTest extends TestCase
{
    private InMemoryStudentRepository $repository;
    private EventDispatcher $dispatcher;
    private ConfirmStudentsImportHandler $handler;

    protected function setUp(): void
    {
        DomainEvent::setClock(new FixedClock());
        $this->repository = new InMemoryStudentRepository();
        $this->dispatcher = new EventDispatcher();
        $this->handler = new ConfirmStudentsImportHandler($this->repository, $this->repository, $this->dispatcher);
    }

    public function testImportsNewStudents(): void
    {
        $collection = ConfirmStudentsImportCollection::create()
            ->add(new ConfirmStudentImportDto('Ana', 'Marić'))
            ->add(new ConfirmStudentImportDto('Petar', 'Jović'));

        ($this->handler)(new ConfirmStudentsImport($collection));

        $this->assertSame(2, $this->repository->count());
    }

    public function testSkipsAlreadyExistingStudents(): void
    {
        $collection = ConfirmStudentsImportCollection::create()
            ->add(new ConfirmStudentImportDto('Ana', 'Marić'));

        ($this->handler)(new ConfirmStudentsImport($collection));
        ($this->handler)(new ConfirmStudentsImport($collection));

        $this->assertSame(1, $this->repository->count());
    }

    public function testSkipsDuplicatesWithinSameBatch(): void
    {
        $collection = new ConfirmStudentsImportCollection([
            new ConfirmStudentImportDto('Ana', 'Marić'),
            new ConfirmStudentImportDto('Ana', 'Marić'),
        ]);

        ($this->handler)(new ConfirmStudentsImport($collection));

        $this->assertSame(1, $this->repository->count());
    }

    public function testEmptyCollectionImportsNothing(): void
    {
        ($this->handler)(new ConfirmStudentsImport(ConfirmStudentsImportCollection::create()));

        $this->assertSame(0, $this->repository->count());
    }

    public function testDispatchesStudentImportedEventForEachNewStudent(): void
    {
        $dispatchedEvents = [];
        $this->dispatcher->addListener(StudentImported::class, function (StudentImported $event) use (&$dispatchedEvents): void {
            $dispatchedEvents[] = $event;
        });

        $collection = ConfirmStudentsImportCollection::create()
            ->add(new ConfirmStudentImportDto('Ana', 'Marić'))
            ->add(new ConfirmStudentImportDto('Petar', 'Jović'));

        ($this->handler)(new ConfirmStudentsImport($collection));

        $this->assertCount(2, $dispatchedEvents);
        $this->assertSame('Ana', $dispatchedEvents[0]->firstName);
        $this->assertSame('Petar', $dispatchedEvents[1]->firstName);
    }

    public function testDoesNotDispatchEventForSkippedStudents(): void
    {
        $collection = ConfirmStudentsImportCollection::create()
            ->add(new ConfirmStudentImportDto('Ana', 'Marić'));

        ($this->handler)(new ConfirmStudentsImport($collection));

        $dispatchedEvents = [];
        $this->dispatcher->addListener(StudentImported::class, function (StudentImported $event) use (&$dispatchedEvents): void {
            $dispatchedEvents[] = $event;
        });

        ($this->handler)(new ConfirmStudentsImport($collection));

        $this->assertCount(0, $dispatchedEvents);
    }
}
