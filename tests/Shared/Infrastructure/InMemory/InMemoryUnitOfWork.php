<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\InMemory;

use App\Package\Domain\Repository\UnitOfWork;

class InMemoryUnitOfWork implements UnitOfWork
{
    private bool $committed = false;

    public function commit(): void
    {
        $this->committed = true;
    }

    public function isCommitted(): bool
    {
        return $this->committed;
    }

    public function reset(): void
    {
        $this->committed = false;
    }
}
