<?php

declare(strict_types=1);

namespace App\Student\Domain\Specification;

use App\Shared\Specification\Criteria\FieldCriteria;
use App\Shared\Specification\Enum\ComparisonOperator;

readonly class StudentFirstNameEquals extends FieldCriteria
{
    public function __construct(string $value)
    {
        parent::__construct(ComparisonOperator::Equals, 'firstName', $value);
    }
}
