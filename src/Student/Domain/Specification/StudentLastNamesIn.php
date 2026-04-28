<?php

declare(strict_types=1);

namespace App\Student\Domain\Specification;

use App\Shared\Domain\Specification\Criteria\FieldCriteria;
use App\Shared\Domain\Specification\Enum\ComparisonOperator;

readonly class StudentLastNamesIn extends FieldCriteria
{
    /** @param string[] $values */
    public function __construct(array $values)
    {
        parent::__construct(ComparisonOperator::In, 'lastName', $values);
    }
}
