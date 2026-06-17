<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Infrastructure\Console;

use App\Scheduling\Application\Command\ImportLessons\LessonRow;
use App\Scheduling\Application\Command\ImportLessons\LessonRowCollection;
use App\Scheduling\Application\Port\LessonFileParser;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Scheduling\Infrastructure\Console\ImportLessonsCommand;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Generator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Acceptance test for ImportLessonsCommand.
 *
 * Each test runs in a transaction rolled back in tearDown so the staging
 * tables remain clean between runs.
 *
 * Setup: bin/console doctrine:migrations:migrate --env=test --no-interaction
 */
final class ImportLessonsCommandTest extends KernelTestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection = self::getContainer()->get(Connection::class);
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();
        self::ensureKernelShutdown();
        parent::tearDown();
    }

    // ─── helpers ─────────────────────────────────────────────────────────────

    private function makeRow(
        string $name = 'Ana Marić',
        string $date = '2025-01-15',
        int $amountCents = 2000,
        Status $status = Status::Held,
        PaymentStatus $paymentStatus = PaymentStatus::Paid,
    ): LessonRow {
        return new LessonRow(
            participantName: $name,
            date: new DateTimeImmutable($date),
            status: $status,
            paymentStatus: $paymentStatus,
            amountCents: $amountCents,
        );
    }

    private function stubParser(LessonRow ...$rows): LessonFileParser
    {
        return new class($rows) implements LessonFileParser {
            public function __construct(private readonly array $rows)
            {
            }

            public function parse(string $filePath): Generator
            {
                yield from $this->rows;
            }
        };
    }

    private function runCommand(LessonFileParser $parser, array $options = []): CommandTester
    {
        $command = new ImportLessonsCommand($parser, $this->connection);
        $tester = new CommandTester($command);
        $tester->execute(array_merge(['filepath' => __FILE__], $options));

        return $tester;
    }

    private function countStudentDrafts(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM students_draft');
    }

    private function countLessonDrafts(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM lessons_draft');
    }

    // ─── student draft creation ───────────────────────────────────────────────

    public function testCreatesOneStudentDraftPerUniqueName(): void
    {
        $this->runCommand($this->stubParser(
            $this->makeRow('Ana Marić'),
            $this->makeRow('Petar Jović'),
        ));

        self::assertSame(2, $this->countStudentDrafts());
    }

    public function testSameNameProducesOnlyOneStudentDraft(): void
    {
        $this->runCommand($this->stubParser(
            $this->makeRow('Ana Marić', '2025-01-15'),
            $this->makeRow('Ana Marić', '2025-01-22'),
        ));

        self::assertSame(1, $this->countStudentDrafts());
    }

    public function testStudentDraftStoredWithPendingStatus(): void
    {
        $this->runCommand($this->stubParser($this->makeRow('Ana Marić')));

        $row = $this->connection->fetchAssociative(
            "SELECT * FROM students_draft WHERE raw_name = 'Ana Marić'",
        );

        self::assertNotFalse($row);
        self::assertSame('pending', $row['status']);
        self::assertSame('Ana Marić', $row['raw_name']);
    }

    // ─── lesson draft creation ────────────────────────────────────────────────

    public function testCreatesOneLessonDraftPerRow(): void
    {
        $this->runCommand($this->stubParser(
            $this->makeRow('Ana Marić', '2025-01-15'),
            $this->makeRow('Ana Marić', '2025-01-22'),
        ));

        self::assertSame(2, $this->countLessonDrafts());
    }

    public function testLessonDraftStoresAllFields(): void
    {
        $this->runCommand($this->stubParser(
            $this->makeRow('Ana Marić', '2025-03-10', 3000, Status::Held, PaymentStatus::Paid),
        ));

        $row = $this->connection->fetchAssociative(
            "SELECT * FROM lessons_draft WHERE date = '2025-03-10'",
        );

        self::assertNotFalse($row);
        self::assertSame('2025-03-10', $row['date']);
        self::assertSame(3000, (int) $row['amount']);
        self::assertSame('RSD', $row['currency']);
        self::assertSame('held', $row['lesson_status']);
        self::assertSame('paid', $row['payment_status']);
        self::assertSame('pending', $row['status']);
    }

    public function testLessonDraftStoredForCancelledLesson(): void
    {
        $this->runCommand($this->stubParser(
            $this->makeRow('Ana Marić', '2025-03-10', 0, Status::Cancelled, PaymentStatus::Unpaid),
        ));

        $row = $this->connection->fetchAssociative(
            "SELECT * FROM lessons_draft WHERE date = '2025-03-10'",
        );

        self::assertNotFalse($row);
        self::assertSame('cancelled', $row['lesson_status']);
        self::assertSame('unpaid', $row['payment_status']);
        self::assertSame(0, (int) $row['amount']);
    }

    // ─── dedup ────────────────────────────────────────────────────────────────

    public function testSecondRunSkipsDuplicateLessonDraft(): void
    {
        $row = $this->makeRow('Ana Marić', '2025-01-15');
        $this->runCommand($this->stubParser($row));
        $this->runCommand($this->stubParser($row));

        self::assertSame(1, $this->countLessonDrafts());
    }

    public function testSecondRunDoesNotCreateDuplicateStudentDraft(): void
    {
        $row = $this->makeRow('Ana Marić', '2025-01-15');
        $this->runCommand($this->stubParser($row));
        $this->runCommand($this->stubParser($row));

        self::assertSame(1, $this->countStudentDrafts());
    }

    public function testTwoLessonsOnSameDayForSameStudentBothPersisted(): void
    {
        $this->runCommand($this->stubParser(
            $this->makeRow('Ana Marić', '2025-01-15'),
            $this->makeRow('Ana Marić', '2025-01-15'),
        ));

        self::assertSame(2, $this->countLessonDrafts());
    }

    public function testThirdRunOfSameDayPairStillSkipsDuplicates(): void
    {
        $row = $this->makeRow('Ana Marić', '2025-01-15');
        $this->runCommand($this->stubParser($row, $row));
        $this->runCommand($this->stubParser($row, $row));

        self::assertSame(2, $this->countLessonDrafts());
    }

    // ─── dry run ──────────────────────────────────────────────────────────────

    public function testDryRunDoesNotWriteStudentDrafts(): void
    {
        $this->runCommand($this->stubParser($this->makeRow()), ['--dry-run' => true]);

        self::assertSame(0, $this->countStudentDrafts());
    }

    public function testDryRunDoesNotWriteLessonDrafts(): void
    {
        $this->runCommand($this->stubParser($this->makeRow()), ['--dry-run' => true]);

        self::assertSame(0, $this->countLessonDrafts());
    }

    public function testDryRunReturnsSuccess(): void
    {
        $tester = $this->runCommand($this->stubParser($this->makeRow()), ['--dry-run' => true]);

        self::assertSame(0, $tester->getStatusCode());
    }

    // ─── edge cases ──────────────────────────────────────────────────────────

    public function testEmptyFileProducesNoDrafts(): void
    {
        $this->runCommand($this->stubParser());

        self::assertSame(0, $this->countStudentDrafts());
        self::assertSame(0, $this->countLessonDrafts());
    }

    public function testCommandReturnsSuccessOnValidFile(): void
    {
        $tester = $this->runCommand($this->stubParser($this->makeRow()));

        self::assertSame(0, $tester->getStatusCode());
    }

    public function testLessonDraftLinkedToCorrectStudentDraft(): void
    {
        $this->runCommand($this->stubParser($this->makeRow('Ana Marić', '2025-06-01')));

        $draft = $this->connection->fetchAssociative(
            "SELECT id FROM students_draft WHERE raw_name = 'Ana Marić'",
        );
        $lesson = $this->connection->fetchAssociative(
            "SELECT * FROM lessons_draft WHERE date = '2025-06-01'",
        );

        self::assertNotFalse($draft);
        self::assertNotFalse($lesson);
        self::assertSame($draft['id'], $lesson['student_draft_id']);
    }
}
