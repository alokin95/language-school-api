<?php

declare(strict_types=1);

namespace App\Student\Domain\Specification;

use App\Shared\Domain\Specification\Criteria\FieldCriteria;
use App\Shared\Domain\Specification\Enum\ComparisonOperator;

readonly class StudentLastNameEquals extends FieldCriteria
{
    public function __construct(?string $value)
    {
        parent::__construct(ComparisonOperator::Equals, 'lastName', $value);
    }
}
