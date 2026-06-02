<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Command\Middleware;

use App\Shared\Application\Command\AsyncCommand;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\TransportNamesStamp;

class MessageQueueMiddleware implements MiddlewareInterface
{
    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        if (!$envelope->last(ReceivedStamp::class)) {
            $envelope = $envelope->with(new TransportNamesStamp([$this->resolveTransport($envelope->getMessage())]));
        }

        return $stack->next()->handle($envelope, $stack);
    }

    private function resolveTransport(object $message): string
    {
        $parts = explode('\\', $message::class);
        $context = strtolower($parts[1]);
        $type = $message instanceof AsyncCommand ? 'async' : 'sync';

        return "{$context}_$type";
    }
}
