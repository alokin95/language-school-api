<?php

declare(strict_types=1);

namespace App;

use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Infrastructure\SystemClock;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function boot(): void
    {
        parent::boot();
        DomainEvent::setClock(new SystemClock());
    }
}
