<?php

declare(strict_types=1);

namespace App\Shared\Domain\Specification\Criteria;

use App\Shared\Domain\Specification\Enum\LogicalOperator;

readonly class CompositeCriteria extends Criteria
{
    public function __construct(
        public LogicalOperator $operator,
        public Criteria $left,
        public Criteria $right,
    ) {
    }
}
