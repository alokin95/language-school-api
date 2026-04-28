<?php

declare(strict_types=1);

namespace App\Shared\Domain\Specification\Criteria;

use App\Shared\Domain\Specification\Enum\ComparisonOperator;

readonly class FieldCriteria extends Criteria
{
    public function __construct(
        public ComparisonOperator $operator,
        public string $field,
        public mixed $value,
    ) {
    }
}
