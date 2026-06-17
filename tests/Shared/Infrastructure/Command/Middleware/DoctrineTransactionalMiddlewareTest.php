<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Command\Middleware;

use App\Shared\Infrastructure\Command\Middleware\DoctrineTransactionalMiddleware;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Throwable;

class DoctrineTransactionalMiddlewareTest extends TestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
    }

    private function buildMiddleware(bool $transactionActive): DoctrineTransactionalMiddleware
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('isTransactionActive')->willReturn($transactionActive);

        return new DoctrineTransactionalMiddleware($this->em, $connection);
    }

    public function testBeginsFlushesAndCommitsOnSuccess(): void
    {
        $this->em->expects($this->once())->method('beginTransaction');
        $this->em->expects($this->once())->method('flush');
        $this->em->expects($this->once())->method('commit');
        $this->em->expects($this->never())->method('rollback');

        $envelope = new Envelope(new stdClass());
        $this->buildMiddleware(false)->handle($envelope, $this->passThroughStack($envelope));
    }

    public function testRollsBackAndRethrowsOnException(): void
    {
        $this->em->expects($this->once())->method('beginTransaction');
        $this->em->expects($this->never())->method('flush');
        $this->em->expects($this->never())->method('commit');
        $this->em->expects($this->once())->method('rollback');

        $envelope = new Envelope(new stdClass());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('handler failed');

        $this->buildMiddleware(false)->handle($envelope, $this->throwingStack($envelope, new RuntimeException('handler failed')));
    }

    public function testSkipsTransactionWhenAlreadyActive(): void
    {
        $this->em->expects($this->never())->method('beginTransaction');
        $this->em->expects($this->never())->method('flush');
        $this->em->expects($this->never())->method('commit');

        $envelope = new Envelope(new stdClass());
        $this->buildMiddleware(true)->handle($envelope, $this->passThroughStack($envelope));
    }

    private function passThroughStack(Envelope $envelope): StackInterface
    {
        $next = $this->createStub(MiddlewareInterface::class);
        $next->method('handle')->willReturn($envelope);

        $stack = $this->createStub(StackInterface::class);
        $stack->method('next')->willReturn($next);

        return $stack;
    }

    private function throwingStack(Envelope $envelope, Throwable $exception): StackInterface
    {
        $next = $this->createStub(MiddlewareInterface::class);
        $next->method('handle')->willThrowException($exception);

        $stack = $this->createStub(StackInterface::class);
        $stack->method('next')->willReturn($next);

        return $stack;
    }
}
