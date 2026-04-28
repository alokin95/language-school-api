<?php

declare(strict_types=1);

namespace App\Shared\Domain\Specification\Criteria;

use App\Shared\Domain\Specification\Enum\LogicalOperator;

abstract readonly class Criteria
{
    public function and(self $other): CompositeCriteria
    {
        return new CompositeCriteria(LogicalOperator::And, $this, $other);
    }

    public function or(self $other): CompositeCriteria
    {
        return new CompositeCriteria(LogicalOperator::Or, $this, $other);
    }

    public function not(): NegationCriteria
    {
        return new NegationCriteria($this);
    }
}
