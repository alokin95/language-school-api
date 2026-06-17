<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

use Throwable;

interface TransactionManager
{
    /**
     * Runs $operation inside a single database transaction.
     * Flushes and commits on success. Rolls back and rethrows on any exception.
     *
     * Use this when multiple commands must succeed or fail together.
     * For a single command, the DoctrineTransactionalMiddleware handles it automatically.
     *
     * @throws Throwable
     */
    public function run(callable $operation): void;
}
