<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain\Specification;

use App\Shared\Domain\Specification\Criteria\CompositeCriteria;
use App\Shared\Domain\Specification\Criteria\FieldCriteria;
use App\Shared\Domain\Specification\Criteria\NegationCriteria;
use App\Shared\Domain\Specification\Enum\ComparisonOperator;
use App\Shared\Domain\Specification\Enum\LogicalOperator;
use PHPUnit\Framework\TestCase;

/**
 * Unit test — tests the Criteria composition API in isolation.
 *
 * Unit test: pure value objects with no dependencies. Verifies that and(), or(), and
 * not() produce the correct composite structure — the shape that adapters (DBAL, ORM)
 * will later translate into SQL.
 */
class CriteriaCompositionTest extends TestCase
{
    private FieldCriteria $firstName;
    private FieldCriteria $lastName;

    protected function setUp(): void
    {
        $this->firstName = new FieldCriteria(ComparisonOperator::Equals, 'firstName', 'Ana');
        $this->lastName = new FieldCriteria(ComparisonOperator::Equals, 'lastName', 'Marić');
    }

    public function testAndProducesCompositeCriteriaWithAndOperator(): void
    {
        $composite = $this->firstName->and($this->lastName);

        $this->assertInstanceOf(CompositeCriteria::class, $composite);
        $this->assertSame(LogicalOperator::And, $composite->operator);
        $this->assertSame($this->firstName, $composite->left);
        $this->assertSame($this->lastName, $composite->right);
    }

    public function testOrProducesCompositeCriteriaWithOrOperator(): void
    {
        $composite = $this->firstName->or($this->lastName);

        $this->assertInstanceOf(CompositeCriteria::class, $composite);
        $this->assertSame(LogicalOperator::Or, $composite->operator);
        $this->assertSame($this->firstName, $composite->left);
        $this->assertSame($this->lastName, $composite->right);
    }

    public function testNotProducesNegationCriteria(): void
    {
        $negation = $this->firstName->not();

        $this->assertInstanceOf(NegationCriteria::class, $negation);
        $this->assertSame($this->firstName, $negation->inner);
    }

    public function testChainedAndBuildsLeftAssociativeTree(): void
    {
        $third = new FieldCriteria(ComparisonOperator::Equals, 'type', 'one-on-one');

        // (firstName AND lastName) AND type
        $composite = $this->firstName->and($this->lastName)->and($third);

        $this->assertInstanceOf(CompositeCriteria::class, $composite);
        $this->assertSame(LogicalOperator::And, $composite->operator);
        $this->assertSame($third, $composite->right);

        $left = $composite->left;
        $this->assertInstanceOf(CompositeCriteria::class, $left);
        $this->assertSame($this->firstName, $left->left);
        $this->assertSame($this->lastName, $left->right);
    }

    public function testAndAndOrCanBeMixed(): void
    {
        $typeSpec = new FieldCriteria(ComparisonOperator::Equals, 'type', 'group');

        // (firstName AND lastName) OR type
        $composite = $this->firstName->and($this->lastName)->or($typeSpec);

        $this->assertInstanceOf(CompositeCriteria::class, $composite);
        $this->assertSame(LogicalOperator::Or, $composite->operator);
        $this->assertInstanceOf(CompositeCriteria::class, $composite->left);
        $this->assertSame(LogicalOperator::And, $composite->left->operator);
    }

    public function testNotOfCompositeWrapsTheWholeExpression(): void
    {
        $composite = $this->firstName->and($this->lastName);
        $negation = $composite->not();

        $this->assertInstanceOf(NegationCriteria::class, $negation);
        $this->assertSame($composite, $negation->inner);
    }

    public function testFieldCriteriaStoresOperatorFieldAndValue(): void
    {
        $criteria = new FieldCriteria(ComparisonOperator::Like, 'email', '%@gmail.com');

        $this->assertSame(ComparisonOperator::Like, $criteria->operator);
        $this->assertSame('email', $criteria->field);
        $this->assertSame('%@gmail.com', $criteria->value);
    }

    public function testFieldCriteriaWithInOperatorAcceptsArray(): void
    {
        $criteria = new FieldCriteria(ComparisonOperator::In, 'type', ['one-on-one', 'group']);

        $this->assertSame(ComparisonOperator::In, $criteria->operator);
        $this->assertSame(['one-on-one', 'group'], $criteria->value);
    }

    public function testCompositeCriteriaCanBeNested(): void
    {
        $a = new FieldCriteria(ComparisonOperator::Equals, 'a', 1);
        $b = new FieldCriteria(ComparisonOperator::Equals, 'b', 2);
        $c = new FieldCriteria(ComparisonOperator::Equals, 'c', 3);
        $d = new FieldCriteria(ComparisonOperator::Equals, 'd', 4);

        // (a AND b) OR (c AND d)
        $composite = $a->and($b)->or($c->and($d));

        $this->assertSame(LogicalOperator::Or, $composite->operator);
        $this->assertSame(LogicalOperator::And, $composite->left->operator);
        $this->assertSame(LogicalOperator::And, $composite->right->operator);
    }
}
