<?php

declare(strict_types=1);

namespace App\Shared\Domain\Specification\Criteria;

readonly class NegationCriteria extends Criteria
{
    public function __construct(
        public Criteria $inner,
    ) {
    }
}
