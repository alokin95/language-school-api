<?php

declare(strict_types=1);

namespace App\Student\Domain\Repository;

interface UnitOfWork
{
    public function commit(): void;
}
