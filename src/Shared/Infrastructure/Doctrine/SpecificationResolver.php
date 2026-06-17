<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use App\Shared\Domain\Specification\Criteria\Criteria;
use Doctrine\ORM\QueryBuilder;

interface SpecificationResolver
{
    public function apply(QueryBuilder $qb, Criteria $criteria, string $alias): void;
}
