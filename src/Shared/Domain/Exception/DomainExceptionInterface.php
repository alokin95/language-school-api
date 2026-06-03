<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

interface DomainExceptionInterface
{
    public string $translationKey { get; }

    /** @return array<string, scalar> */
    public array $parameters { get; }
}
