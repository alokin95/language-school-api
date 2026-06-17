<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Infrastructure\Query;

use App\Scheduling\Application\Query\ListStudentDraft\StudentDraftView;
use App\Scheduling\Domain\Enum\LessonDraftStatus;
use App\Scheduling\Domain\Enum\StudentDraftStatus;
use App\Scheduling\Infrastructure\Query\DoctrineStudentDraftQuery;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Ulid;

final class DoctrineStudentDraftQueryTest extends KernelTestCase
{
    private Connection $connection;
    private DoctrineStudentDraftQuery $query;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection = self::getContainer()->get(Connection::class);
        $this->query = self::getContainer()->get(DoctrineStudentDraftQuery::class);
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();
        self::ensureKernelShutdown();
        parent::tearDown();
    }

    // ─── helpers ─────────────────────────────────────────────────────────────

    private function insertStudentDraft(string $rawName, StudentDraftStatus $status = StudentDraftStatus::Pending): string
    {
        $id = Ulid::generate();
        $this->connection->insert('students_draft', [
            'id' => $id,
            'raw_name' => $rawName,
            'status' => $status->value,
        ]);

        return $id;
    }

    private function insertLessonDraft(string $studentDraftId, string $date = '2025-01-15'): void
    {
        $this->connection->insert('lessons_draft', [
            'id' => Ulid::generate(),
            'student_draft_id' => $studentDraftId,
            'date' => $date,
            'time' => null,
            'amount' => 2000,
            'currency' => 'RSD',
            'lesson_status' => 'held',
            'payment_status' => 'paid',
            'status' => LessonDraftStatus::Pending->value,
        ]);
    }

    // ─── basic filtering ─────────────────────────────────────────────────────

    public function testReturnsOnlyPendingDrafts(): void
    {
        $this->insertStudentDraft('Ana Marić', StudentDraftStatus::Pending);
        $this->insertStudentDraft('Petar Jović', StudentDraftStatus::Resolved);

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 20);

        self::assertCount(1, $result->items);
        self::assertSame('Ana Marić', $result->items[0]->rawName);
    }

    public function testReturnsOnlyResolvedDraftsWhenRequested(): void
    {
        $this->insertStudentDraft('Ana Marić', StudentDraftStatus::Pending);
        $this->insertStudentDraft('Petar Jović', StudentDraftStatus::Resolved);

        $result = $this->query->findByStatus(StudentDraftStatus::Resolved, 1, 20);

        self::assertCount(1, $result->items);
        self::assertSame('Petar Jović', $result->items[0]->rawName);
    }

    public function testEmptyTableReturnsEmptyResult(): void
    {
        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 20);

        self::assertCount(0, $result->items);
        self::assertSame(0, $result->total);
    }

    // ─── lesson count ─────────────────────────────────────────────────────────

    public function testLessonCountIsZeroWhenNoDraftsExist(): void
    {
        $this->insertStudentDraft('Ana Marić');

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 20);

        self::assertSame(0, $result->items[0]->lessonCount);
    }

    public function testLessonCountMatchesLinkedDrafts(): void
    {
        $id = $this->insertStudentDraft('Ana Marić');
        $this->insertLessonDraft($id, '2025-01-15');
        $this->insertLessonDraft($id, '2025-01-22');
        $this->insertLessonDraft($id, '2025-01-29');

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 20);

        self::assertSame(3, $result->items[0]->lessonCount);
    }

    public function testLessonCountIsPerStudentDraft(): void
    {
        $idA = $this->insertStudentDraft('Ana Marić');
        $idB = $this->insertStudentDraft('Petar Jović');

        $this->insertLessonDraft($idA, '2025-01-15');
        $this->insertLessonDraft($idA, '2025-01-22');
        $this->insertLessonDraft($idB, '2025-02-01');

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 20);

        $byName = [];
        foreach ($result->items as $item) {
            $byName[$item->rawName] = $item->lessonCount;
        }

        self::assertSame(2, $byName['Ana Marić']);
        self::assertSame(1, $byName['Petar Jović']);
    }

    // ─── date range ──────────────────────────────────────────────────────────

    public function testFirstAndLastLessonDateNullWhenNoLessons(): void
    {
        $this->insertStudentDraft('Ana Marić');

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 20);

        self::assertNull($result->items[0]->firstLessonDate);
        self::assertNull($result->items[0]->lastLessonDate);
    }

    public function testFirstAndLastLessonDateCorrect(): void
    {
        $id = $this->insertStudentDraft('Ana Marić');
        $this->insertLessonDraft($id, '2025-03-01');
        $this->insertLessonDraft($id, '2025-05-10');
        $this->insertLessonDraft($id, '2025-01-15');

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 20);

        self::assertSame('2025-01-15', $result->items[0]->firstLessonDate);
        self::assertSame('2025-05-10', $result->items[0]->lastLessonDate);
    }

    // ─── ordering ─────────────────────────────────────────────────────────────

    public function testResultsOrderedByRawNameAscending(): void
    {
        $this->insertStudentDraft('Zoran Nikolić');
        $this->insertStudentDraft('Ana Marić');
        $this->insertStudentDraft('Milica Pavić');

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 20);

        self::assertSame('Ana Marić', $result->items[0]->rawName);
        self::assertSame('Milica Pavić', $result->items[1]->rawName);
        self::assertSame('Zoran Nikolić', $result->items[2]->rawName);
    }

    // ─── pagination ───────────────────────────────────────────────────────────

    public function testTotalReflectsAllMatchingRows(): void
    {
        $this->insertStudentDraft('A');
        $this->insertStudentDraft('B');
        $this->insertStudentDraft('C');

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 2);

        self::assertSame(3, $result->total);
        self::assertCount(2, $result->items);
    }

    public function testPageTwoReturnsCorrectItems(): void
    {
        $this->insertStudentDraft('A');
        $this->insertStudentDraft('B');
        $this->insertStudentDraft('C');

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 2, 2);

        self::assertCount(1, $result->items);
        self::assertSame('C', $result->items[0]->rawName);
    }

    public function testReturnedItemsAreStudentDraftViews(): void
    {
        $this->insertStudentDraft('Ana Marić');

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 20);

        self::assertInstanceOf(StudentDraftView::class, $result->items[0]);
    }

    public function testItemsAreSequentiallyIndexed(): void
    {
        $this->insertStudentDraft('A');
        $this->insertStudentDraft('B');

        $result = $this->query->findByStatus(StudentDraftStatus::Pending, 1, 20);

        self::assertArrayHasKey(0, $result->items);
        self::assertArrayHasKey(1, $result->items);
    }
}
