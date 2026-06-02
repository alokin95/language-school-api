<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Command;

use App\Shared\Application\Command\CommandDispatchException;
use App\Shared\Infrastructure\Command\SymfonyCommandBus;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;

class SymfonyCommandBusTest extends TestCase
{
    public function testDispatchesCommandToMessageBus(): void
    {
        $command = new stdClass();
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects($this->once())
            ->method('dispatch')
            ->with($command)
            ->willReturn(new Envelope($command));

        new SymfonyCommandBus($bus)->dispatch($command);
    }

    public function testWrapsMessengerExceptionInCommandDispatchException(): void
    {
        $messengerException = new class('messenger failure') extends RuntimeException implements ExceptionInterface {};

        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willThrowException($messengerException);

        $this->expectException(CommandDispatchException::class);
        $this->expectExceptionMessage('messenger failure');

        new SymfonyCommandBus($bus)->dispatch(new stdClass());
    }

    public function testOriginalExceptionIsChainedAsPrevious(): void
    {
        $messengerException = new class('original') extends RuntimeException implements ExceptionInterface {};

        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willThrowException($messengerException);

        try {
            new SymfonyCommandBus($bus)->dispatch(new stdClass());
        } catch (CommandDispatchException $e) {
            $this->assertSame($messengerException, $e->getPrevious());
        }
    }
}
