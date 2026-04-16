<?php

declare(strict_types=1);

namespace App\Shared\Specification\Criteria;

use App\Shared\Specification\Enum\ComparisonOperator;

readonly class FieldCriteria extends Criteria
{
    public function __construct(
        public ComparisonOperator $operator,
        public string $field,
        public mixed $value,
    ) {
    }
}
