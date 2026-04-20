<?php

declare(strict_types=1);

namespace App\Package\Domain\Repository;

interface UnitOfWork
{
    public function commit(): void;
}
