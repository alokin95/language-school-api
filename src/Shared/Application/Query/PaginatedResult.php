<?php

declare(strict_types=1);

namespace App\Shared\Application\Query;

final readonly class PaginatedResult
{
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {
    }

    public function totalPages(): int
    {
        if ($this->perPage === 0) {
            return 0;
        }

        return (int) ceil($this->total / $this->perPage);
    }
}
