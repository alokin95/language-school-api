<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exception;

use RuntimeException;

class NotFoundException extends RuntimeException implements DomainExceptionInterface
{
    /** @param array<string, scalar> $parameters */
    public function __construct(
        public readonly string $translationKey,
        public readonly array $parameters = [],
    ) {
        parent::__construct($translationKey);
    }
}
