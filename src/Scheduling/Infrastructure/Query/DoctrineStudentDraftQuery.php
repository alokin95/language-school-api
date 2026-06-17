<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Query;

use App\Scheduling\Application\Port\StudentDraftQueryPort;
use App\Scheduling\Application\Query\ListStudentDraft\StudentDraftView;
use App\Scheduling\Domain\Enum\StudentDraftStatus;
use App\Shared\Application\Query\PaginatedResult;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Pagerfanta\Doctrine\DBAL\QueryAdapter;
use Pagerfanta\Pagerfanta;

use function is_string;

final readonly class DoctrineStudentDraftQuery implements StudentDraftQueryPort
{
    public function __construct(private Connection $connection)
    {
    }

    public function findByStatus(StudentDraftStatus $status, int $page, int $perPage): PaginatedResult
    {
        $qb = $this->connection->createQueryBuilder()
            ->select('sd.id', 'sd.raw_name', 'COUNT(ld.id) AS lesson_count', 'MIN(ld.date) AS first_lesson_date', 'MAX(ld.date) AS last_lesson_date')
            ->from('students_draft', 'sd')
            ->leftJoin('sd', 'lessons_draft', 'ld', 'ld.student_draft_id = sd.id')
            ->where('sd.status = :status')
            ->setParameter('status', $status->value)
            ->groupBy('sd.id')
            ->orderBy('sd.raw_name', 'ASC');

        $pager = new Pagerfanta(new QueryAdapter(
            $qb,
            function (QueryBuilder $qb): void {
                $qb->select('COUNT(DISTINCT sd.id)')
                    ->resetOrderBy()
                    ->resetGroupBy();
            },
        ));

        $pager->setMaxPerPage($perPage);
        $pager->setCurrentPage($page);

        $rows = array_values(iterator_to_array($pager->getCurrentPageResults()));

        $items = array_map(fn (array $row): StudentDraftView => new StudentDraftView(
            id: (string) $row['id'],
            rawName: (string) $row['raw_name'],
            lessonCount: (int) $row['lesson_count'],
            firstLessonDate: is_string($row['first_lesson_date']) ? $row['first_lesson_date'] : null,
            lastLessonDate: is_string($row['last_lesson_date']) ? $row['last_lesson_date'] : null,
        ), $rows);

        return new PaginatedResult(
            items: $items,
            total: $pager->getNbResults(),
            page: $pager->getCurrentPage(),
            perPage: $pager->getMaxPerPage(),
        );
    }
}
