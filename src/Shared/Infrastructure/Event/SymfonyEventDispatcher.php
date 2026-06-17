<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Event;

use App\Shared\Application\Event\EventDispatcher;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final readonly class SymfonyEventDispatcher implements EventDispatcher
{
    public function __construct(private EventDispatcherInterface $inner)
    {
    }

    public function dispatch(object $event): void
    {
        $this->inner->dispatch($event);
    }
}
