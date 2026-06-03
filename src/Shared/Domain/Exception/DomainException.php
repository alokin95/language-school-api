<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

class DomainException extends \DomainException implements DomainExceptionInterface
{
    /** @param array<string, scalar> $parameters */
    public function __construct(
        public readonly string $translationKey,
        public readonly array $parameters = [],
    ) {
        parent::__construct($translationKey);
    }
}
