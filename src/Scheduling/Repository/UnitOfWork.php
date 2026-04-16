<?php

declare(strict_types=1);

namespace App\Scheduling\Repository;

interface UnitOfWork
{
    public function commit(): void;
}
