<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Acceptance;

use App\Scheduling\Domain\Enum\LessonDraftStatus;
use App\Scheduling\Domain\Enum\StudentDraftStatus;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Ulid;

final class ListStudentDraftTest extends WebTestCase
{
    private function cleanTables(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $conn = $client->getContainer()->get(Connection::class);
        $conn->executeStatement('DELETE FROM lessons_draft');
        $conn->executeStatement('DELETE FROM students_draft');
        self::ensureKernelShutdown();
    }

    protected function setUp(): void
    {
        $this->cleanTables();
    }

    protected function tearDown(): void
    {
        $this->cleanTables();
        parent::tearDown();
    }

    private function insertDraft(string $rawName, StudentDraftStatus $status = StudentDraftStatus::Pending, int $lessons = 0): void
    {
        $client = self::createClient();
        $conn = $client->getContainer()->get(Connection::class);

        $id = Ulid::generate();
        $conn->insert('students_draft', [
            'id' => $id,
            'raw_name' => $rawName,
            'status' => $status->value,
        ]);

        for ($i = 0; $i < $lessons; ++$i) {
            $conn->insert('lessons_draft', [
                'id' => Ulid::generate(),
                'student_draft_id' => $id,
                'date' => '2025-0' . ($i + 1) . '-15',
                'time' => null,
                'amount' => 2000,
                'currency' => 'RSD',
                'lesson_status' => 'held',
                'payment_status' => 'paid',
                'status' => LessonDraftStatus::Pending->value,
            ]);
        }

        self::ensureKernelShutdown();
    }

    // ─── response shape ───────────────────────────────────────────────────────

    public function testReturns200(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/students/draft');

        self::assertSame(Response::HTTP_OK, $client->getResponse()->getStatusCode());
    }

    public function testResponseHasExpectedShape(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/students/draft');

        $body = json_decode($client->getResponse()->getContent(), true);

        self::assertArrayHasKey('items', $body);
        self::assertArrayHasKey('total', $body);
        self::assertArrayHasKey('page', $body);
        self::assertArrayHasKey('perPage', $body);
        self::assertArrayHasKey('totalPages', $body);
    }

    public function testEmptyDatabaseReturnsEmptyItems(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/students/draft');

        $body = json_decode($client->getResponse()->getContent(), true);

        self::assertSame([], $body['items']);
        self::assertSame(0, $body['total']);
    }

    // ─── filtering & data ─────────────────────────────────────────────────────

    public function testReturnsPendingDraftsByDefault(): void
    {
        $this->insertDraft('Ana Marić', StudentDraftStatus::Pending);
        $this->insertDraft('Petar Jović', StudentDraftStatus::Resolved);

        $client = self::createClient();
        $client->request('GET', '/api/students/draft');

        $body = json_decode($client->getResponse()->getContent(), true);

        self::assertSame(1, $body['total']);
        self::assertSame('Ana Marić', $body['items'][0]['rawName']);
    }

    public function testItemIncludesLessonCount(): void
    {
        $this->insertDraft('Ana Marić', StudentDraftStatus::Pending, lessons: 3);

        $client = self::createClient();
        $client->request('GET', '/api/students/draft');

        $body = json_decode($client->getResponse()->getContent(), true);

        self::assertSame(3, $body['items'][0]['lessonCount']);
    }

    public function testResolvedFilterReturnOnlyResolvedDrafts(): void
    {
        $this->insertDraft('Ana Marić', StudentDraftStatus::Pending);
        $this->insertDraft('Petar Jović', StudentDraftStatus::Resolved);

        $client = self::createClient();
        $client->request('GET', '/api/students/draft', ['status' => 'resolved']);

        $body = json_decode($client->getResponse()->getContent(), true);

        self::assertSame(1, $body['total']);
        self::assertSame('Petar Jović', $body['items'][0]['rawName']);
    }

    public function testTotalReflectsActiveStatusFilter(): void
    {
        $this->insertDraft('A', StudentDraftStatus::Pending);
        $this->insertDraft('B', StudentDraftStatus::Pending);
        $this->insertDraft('C', StudentDraftStatus::Resolved);

        $client = self::createClient();

        $client->request('GET', '/api/students/draft', ['status' => 'pending']);
        $pendingBody = json_decode($client->getResponse()->getContent(), true);

        $client->request('GET', '/api/students/draft', ['status' => 'resolved']);
        $resolvedBody = json_decode($client->getResponse()->getContent(), true);

        self::assertSame(2, $pendingBody['total']);
        self::assertSame(1, $resolvedBody['total']);
    }

    // ─── pagination ───────────────────────────────────────────────────────────

    public function testDefaultPageIs1(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/students/draft');

        $body = json_decode($client->getResponse()->getContent(), true);

        self::assertSame(1, $body['page']);
    }

    public function testCustomPageAndPerPage(): void
    {
        $this->insertDraft('A');
        $this->insertDraft('B');
        $this->insertDraft('C');

        $client = self::createClient();
        $client->request('GET', '/api/students/draft', ['page' => 2, 'perPage' => 2]);

        $body = json_decode($client->getResponse()->getContent(), true);

        self::assertSame(3, $body['total']);
        self::assertCount(1, $body['items']);
        self::assertSame(2, $body['page']);
        self::assertSame(2, $body['totalPages']);
    }
}
