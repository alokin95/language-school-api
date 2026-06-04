<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Command\Middleware;

use App\Shared\Infrastructure\Command\Middleware\DoctrineTransactionalMiddleware;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Middleware\StackMiddleware;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;

class DoctrineTransactionalMiddlewareTest extends TestCase
{
    private EntityManagerInterface $em;
    private DoctrineTransactionalMiddleware $middleware;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->middleware = new DoctrineTransactionalMiddleware($this->em);
    }

    public function testBeginsFlushesAndCommitsOnSuccess(): void
    {
        $this->em->expects($this->once())->method('beginTransaction');
        $this->em->expects($this->once())->method('flush');
        $this->em->expects($this->once())->method('commit');
        $this->em->expects($this->never())->method('rollback');

        $envelope = $this->envelopeWithReceivedStamp();

        $this->middleware->handle($envelope, $this->passThroughStack($envelope));
    }

    public function testRollsBackAndRethrowsOnException(): void
    {
        $this->em->expects($this->once())->method('beginTransaction');
        $this->em->expects($this->never())->method('flush');
        $this->em->expects($this->never())->method('commit');
        $this->em->expects($this->once())->method('rollback');

        $envelope = $this->envelopeWithReceivedStamp();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('handler failed');

        $this->middleware->handle($envelope, $this->throwingStack($envelope, new RuntimeException('handler failed')));
    }

    public function testSkipsTransactionWhenNoReceivedStamp(): void
    {
        $this->em->expects($this->never())->method('beginTransaction');
        $this->em->expects($this->never())->method('flush');
        $this->em->expects($this->never())->method('commit');

        $envelope = new Envelope(new stdClass());

        $this->middleware->handle($envelope, $this->passThroughStack($envelope));
    }

    private function envelopeWithReceivedStamp(): Envelope
    {
        return (new Envelope(new stdClass()))->with(new ReceivedStamp('test_transport'));
    }

    private function passThroughStack(Envelope $envelope): StackInterface
    {
        $next = $this->createStub(\Symfony\Component\Messenger\Middleware\MiddlewareInterface::class);
        $next->method('handle')->willReturn($envelope);

        $stack = $this->createStub(StackInterface::class);
        $stack->method('next')->willReturn($next);

        return $stack;
    }

    private function throwingStack(Envelope $envelope, \Throwable $exception): StackInterface
    {
        $next = $this->createStub(\Symfony\Component\Messenger\Middleware\MiddlewareInterface::class);
        $next->method('handle')->willThrowException($exception);

        $stack = $this->createStub(StackInterface::class);
        $stack->method('next')->willReturn($next);

        return $stack;
    }
}
