<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Application\Query;

use App\Scheduling\Application\Port\StudentDraftQueryPort;
use App\Scheduling\Application\Query\ListStudentDraft\ListStudentDraft;
use App\Scheduling\Application\Query\ListStudentDraft\ListStudentDraftHandler;
use App\Scheduling\Domain\Enum\StudentDraftStatus;
use App\Shared\Application\Query\PaginatedResult;
use PHPUnit\Framework\TestCase;

final class ListStudentDraftHandlerTest extends TestCase
{
    public function testDelegatesQueryToPort(): void
    {
        $expected = new PaginatedResult(items: [], total: 0, page: 1, perPage: 20);

        $port = $this->createStub(StudentDraftQueryPort::class);
        $port->method('findByStatus')->willReturn($expected);

        $handler = new ListStudentDraftHandler($port);
        $result = $handler(new ListStudentDraft());

        self::assertSame($expected, $result);
    }

    public function testPassesStatusToPort(): void
    {
        $port = $this->createMock(StudentDraftQueryPort::class);
        $port->expects(self::once())
            ->method('findByStatus')
            ->with(StudentDraftStatus::Resolved, 1, 20)
            ->willReturn(new PaginatedResult(items: [], total: 0, page: 1, perPage: 20));

        $handler = new ListStudentDraftHandler($port);
        $handler(new ListStudentDraft(status: StudentDraftStatus::Resolved));
    }

    public function testPassesPaginationToPort(): void
    {
        $port = $this->createMock(StudentDraftQueryPort::class);
        $port->expects(self::once())
            ->method('findByStatus')
            ->with(StudentDraftStatus::Pending, 3, 10)
            ->willReturn(new PaginatedResult(items: [], total: 0, page: 3, perPage: 10));

        $handler = new ListStudentDraftHandler($port);
        $handler(new ListStudentDraft(page: 3, perPage: 10));
    }
}
