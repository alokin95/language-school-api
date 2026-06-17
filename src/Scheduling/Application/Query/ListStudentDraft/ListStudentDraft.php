<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\ListStudentDraft;

use App\Scheduling\Domain\Enum\StudentDraftStatus;
use App\Shared\Application\Query\Query;

final readonly class ListStudentDraft implements Query
{
    public function __construct(
        public StudentDraftStatus $status = StudentDraftStatus::Pending,
        public int $page = 1,
        public int $perPage = 20,
    ) {
    }
}
