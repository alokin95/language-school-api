<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\DI;

use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Infrastructure\SystemClock;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ClockCompilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        DomainEvent::setClock(new SystemClock());
    }
}
