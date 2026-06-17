<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Command;

use App\Shared\Application\Command\CommandBus;
use App\Shared\Application\Command\CommandDispatchException;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class SymfonyCommandBus implements CommandBus
{
    public function __construct(private MessageBusInterface $messageBus)
    {
    }

    /**
     * @throws CommandDispatchException
     */
    public function dispatch(object $command): void
    {
        try {
            $this->messageBus->dispatch($command);
        } catch (ExceptionInterface $e) {
            throw new CommandDispatchException($e->getMessage(), previous: $e);
        }
    }
}
