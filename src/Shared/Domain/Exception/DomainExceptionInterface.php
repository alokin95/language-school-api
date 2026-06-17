<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

interface DomainExceptionInterface
{
    public string $translationKey { get; }

    /** @var array<string, scalar> */
    public array $parameters { get; }
}
