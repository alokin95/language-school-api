<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port;

use App\Scheduling\Domain\Enum\StudentDraftStatus;
use App\Shared\Application\Query\PaginatedResult;

interface StudentDraftQueryPort
{
    public function findByStatus(StudentDraftStatus $status, int $page, int $perPage): PaginatedResult;
}
