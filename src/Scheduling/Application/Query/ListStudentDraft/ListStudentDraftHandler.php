<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\ListStudentDraft;

use App\Scheduling\Application\Port\StudentDraftQueryPort;
use App\Shared\Application\Query\PaginatedResult;
use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class ListStudentDraftHandler implements QueryHandlerInterface
{
    public function __construct(private StudentDraftQueryPort $query)
    {
    }

    public function __invoke(ListStudentDraft $query): PaginatedResult
    {
        return $this->query->findByStatus($query->status, $query->page, $query->perPage);
    }
}
