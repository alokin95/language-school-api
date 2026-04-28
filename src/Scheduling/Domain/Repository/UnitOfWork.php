<?php

declare(strict_types=1);

namespace App\Scheduling\Domain\Repository;

interface UnitOfWork
{
    public function commit(): void;
}
