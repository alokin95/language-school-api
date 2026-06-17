<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Application\ImportLessons;

use App\Scheduling\Application\Command\ImportLessons\ImportLessons;
use App\Scheduling\Application\Command\ImportLessons\ImportLessonsHandler;
use App\Scheduling\Application\Command\ImportLessons\LessonRow;
use App\Scheduling\Application\Command\ImportLessons\LessonRowCollection;
use App\Scheduling\Application\Port\ParticipantIdMap;
use App\Scheduling\Application\Port\ParticipantImportResolver;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Shared\Application\Event\EventDispatcher;
use App\Shared\Domain\Collection\StringCollection;
use App\Shared\Domain\Event\DomainEvent;
use App\Tests\Scheduling\Infrastructure\InMemory\InMemoryLessonImportLedger;
use App\Tests\Scheduling\Infrastructure\InMemory\InMemoryLessonRepository;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ImportLessonsHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        DomainEvent::setClock(new FixedClock());
    }

    private function makeRow(string $name, string $date = '2025-10-15', int $amountCents = 2000): LessonRow
    {
        return new LessonRow(
            participantName: $name,
            date: new DateTimeImmutable($date),
            status: Status::Completed,
            paymentStatus: PaymentStatus::Paid,
            amountCents: $amountCents,
        );
    }

    private function stubResolver(array $names): ParticipantImportResolver
    {
        $idMap = new ParticipantIdMap();
        foreach ($names as $name) {
            $idMap->set($name, 'participant-' . md5($name));
        }

        return new class($idMap) implements ParticipantImportResolver {
            public function __construct(private readonly ParticipantIdMap $idMap)
            {
            }

            public function resolveAll(StringCollection $names): ParticipantIdMap
            {
                return $this->idMap;
            }
        };
    }

    private function nullDispatcher(): EventDispatcher
    {
        return new class implements EventDispatcher {
            public function dispatch(object $event): void
            {
            }
        };
    }

    public function testImportsLessonsForResolvedParticipants(): void
    {
        $repo = new InMemoryLessonRepository();
        $handler = new ImportLessonsHandler($this->stubResolver(['Ana']), $repo, new InMemoryLessonImportLedger(), $this->nullDispatcher());

        $handler(new ImportLessons(LessonRowCollection::fromArray([$this->makeRow('Ana')])));

        self::assertSame(1, $repo->countAll());
    }

    public function testSkipsLessonWhenParticipantNotResolved(): void
    {
        $repo = new InMemoryLessonRepository();
        $handler = new ImportLessonsHandler($this->stubResolver([]), $repo, new InMemoryLessonImportLedger(), $this->nullDispatcher());

        $handler(new ImportLessons(LessonRowCollection::fromArray([$this->makeRow('Unknown')])));

        self::assertSame(0, $repo->countAll());
    }

    public function testSkipsDuplicateLessons(): void
    {
        $repo = new InMemoryLessonRepository();
        $handler = new ImportLessonsHandler($this->stubResolver(['Ana']), $repo, new InMemoryLessonImportLedger(), $this->nullDispatcher());

        $row = $this->makeRow('Ana');
        $handler(new ImportLessons(LessonRowCollection::fromArray([$row])));
        $handler(new ImportLessons(LessonRowCollection::fromArray([$row])));

        self::assertSame(1, $repo->countAll());
    }

    public function testDryRunDoesNotPersist(): void
    {
        $repo = new InMemoryLessonRepository();
        $handler = new ImportLessonsHandler($this->stubResolver(['Ana']), $repo, new InMemoryLessonImportLedger(), $this->nullDispatcher());

        $handler(new ImportLessons(LessonRowCollection::fromArray([$this->makeRow('Ana')]), dryRun: true));

        self::assertSame(0, $repo->countAll());
    }

    public function testImportsBothOccurrencesOfSameDateParticipant(): void
    {
        $repo = new InMemoryLessonRepository();
        $ledger = new InMemoryLessonImportLedger();
        $handler = new ImportLessonsHandler($this->stubResolver(['Ana']), $repo, $ledger, $this->nullDispatcher());

        $row = $this->makeRow('Ana', '2025-10-15');
        $handler(new ImportLessons(LessonRowCollection::fromArray([$row, $row])));

        self::assertSame(2, $repo->countAll());
    }

    public function testSecondRunSkipsAlreadyImported(): void
    {
        $repo = new InMemoryLessonRepository();
        $ledger = new InMemoryLessonImportLedger();
        $handler = new ImportLessonsHandler($this->stubResolver(['Ana']), $repo, $ledger, $this->nullDispatcher());

        $row = $this->makeRow('Ana', '2025-10-15');
        $collection = LessonRowCollection::fromArray([$row, $row]);

        $handler(new ImportLessons($collection));
        $handler(new ImportLessons($collection));

        self::assertSame(2, $repo->countAll());
    }

    public function testHandlerIsVoid(): void
    {
        $repo = new InMemoryLessonRepository();
        $handler = new ImportLessonsHandler($this->stubResolver(['Ana']), $repo, new InMemoryLessonImportLedger(), $this->nullDispatcher());

        $result = $handler(new ImportLessons(LessonRowCollection::fromArray([$this->makeRow('Ana')])));

        self::assertNull($result);
    }
}
