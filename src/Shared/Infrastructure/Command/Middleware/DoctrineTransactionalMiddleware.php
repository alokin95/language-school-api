<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Command\Middleware;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Throwable;

readonly class DoctrineTransactionalMiddleware implements MiddlewareInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Connection $connection,
    ) {
    }

    /**
     * @throws Throwable
     * @throws ExceptionInterface
     */
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        if ($this->connection->isTransactionActive()) {
            return $stack->next()->handle($envelope, $stack);
        }

        $this->entityManager->beginTransaction();

        try {
            $result = $stack->next()->handle($envelope, $stack);
            $this->entityManager->flush();
            $this->entityManager->commit();

            return $result;
        } catch (Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }
}
