<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use App\Shared\Domain\Specification\Criteria\CompositeCriteria;
use App\Shared\Domain\Specification\Criteria\Criteria;
use App\Shared\Domain\Specification\Criteria\FieldCriteria;
use App\Shared\Domain\Specification\Criteria\NegationCriteria;
use App\Shared\Domain\Specification\Enum\ComparisonOperator;
use App\Shared\Domain\Specification\Enum\LogicalOperator;
use Doctrine\ORM\Query\Expr\Andx;
use Doctrine\ORM\Query\Expr\Comparison;
use Doctrine\ORM\Query\Expr\Func;
use Doctrine\ORM\Query\Expr\Orx;
use Doctrine\ORM\QueryBuilder;
use InvalidArgumentException;

final readonly class DoctrineSpecificationResolver implements SpecificationResolver
{
    public function apply(QueryBuilder $qb, Criteria $criteria, string $alias): void
    {
        $qb->andWhere($this->buildExpression($qb, $criteria, $alias));
    }

    private function buildExpression(QueryBuilder $qb, Criteria $criteria, string $alias): Andx|Orx|Func|Comparison|string
    {
        return match (true) {
            $criteria instanceof FieldCriteria => $this->buildField($qb, $criteria, $alias),
            $criteria instanceof CompositeCriteria => $this->buildComposite($qb, $criteria, $alias),
            $criteria instanceof NegationCriteria => $this->buildNegation($qb, $criteria, $alias),
            default => throw new InvalidArgumentException('Unknown criteria type'),
        };
    }

    private function buildField(QueryBuilder $qb, FieldCriteria $criteria, string $alias): Comparison|Func|string
    {
        $column = "$alias.$criteria->field";

        if ($criteria->value === null) {
            return match ($criteria->operator) {
                ComparisonOperator::Equals => $qb->expr()->isNull($column),
                ComparisonOperator::NotEquals => $qb->expr()->isNotNull($column),
                default => throw new InvalidArgumentException('Null value only supports Equals/NotEquals'),
            };
        }

        $param = uniqid($criteria->field);

        $condition = match ($criteria->operator) {
            ComparisonOperator::Equals => $qb->expr()->eq($column, ":$param"),
            ComparisonOperator::NotEquals => $qb->expr()->neq($column, ":$param"),
            ComparisonOperator::GreaterThan => $qb->expr()->gt($column, ":$param"),
            ComparisonOperator::GreaterThanOrEquals => $qb->expr()->gte($column, ":$param"),
            ComparisonOperator::LessThan => $qb->expr()->lt($column, ":$param"),
            ComparisonOperator::LessThanOrEquals => $qb->expr()->lte($column, ":$param"),
            ComparisonOperator::Like => $qb->expr()->like($column, ":$param"),
            ComparisonOperator::In => $qb->expr()->in($column, ":$param"),
        };

        $qb->setParameter($param, $criteria->value);

        return $condition;
    }

    private function buildComposite(QueryBuilder $qb, CompositeCriteria $criteria, string $alias): Andx|Orx
    {
        $left = $this->buildExpression($qb, $criteria->left, $alias);
        $right = $this->buildExpression($qb, $criteria->right, $alias);

        return match ($criteria->operator) {
            LogicalOperator::And => $qb->expr()->andX($left, $right),
            LogicalOperator::Or => $qb->expr()->orX($left, $right),
        };
    }

    private function buildNegation(QueryBuilder $qb, NegationCriteria $criteria, string $alias): Func
    {
        return $qb->expr()->not($this->buildExpression($qb, $criteria->inner, $alias));
    }
}
