<?php

declare(strict_types=1);

namespace App\Tests\Package\Domain\ValueObject;

use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\ValueObject\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Unit test — tests the InstallmentPlan value object in isolation.
 *
 * Unit test: value objects have no dependencies — instantiated directly with primitives.
 * No DB, no kernel. Only the object's own logic is exercised: validation,
 * equality, and field storage.
 */
class InstallmentPlanTest extends TestCase
{
    private Money $money;

    protected function setUp(): void
    {
        $this->money = new Money(6000, Currency::RSD);
    }

    public function testEqualsIdenticalPlans(): void
    {
        $a = new InstallmentPlan(4, InstallmentUnit::Lessons, $this->money);
        $b = new InstallmentPlan(4, InstallmentUnit::Lessons, $this->money);

        $this->assertTrue($a->equals($b));
    }

    public function testEqualsFalseWhenEveryNDiffers(): void
    {
        $a = new InstallmentPlan(4, InstallmentUnit::Lessons, $this->money);
        $b = new InstallmentPlan(5, InstallmentUnit::Lessons, $this->money);

        $this->assertFalse($a->equals($b));
    }

    public function testEqualsFalseWhenUnitDiffers(): void
    {
        $a = new InstallmentPlan(4, InstallmentUnit::Lessons, $this->money);
        $b = new InstallmentPlan(4, InstallmentUnit::Days, $this->money);

        $this->assertFalse($a->equals($b));
    }

    public function testEqualsFalseWhenAmountDiffers(): void
    {
        $a = new InstallmentPlan(4, InstallmentUnit::Lessons, new Money(6000, Currency::RSD));
        $b = new InstallmentPlan(4, InstallmentUnit::Lessons, new Money(7000, Currency::RSD));

        $this->assertFalse($a->equals($b));
    }

    public function testEqualsFalseWhenCurrencyDiffers(): void
    {
        $a = new InstallmentPlan(4, InstallmentUnit::Days, new Money(6000, Currency::RSD));
        $b = new InstallmentPlan(4, InstallmentUnit::Days, new Money(6000, Currency::EUR));

        $this->assertFalse($a->equals($b));
    }

    public function testEveryNOf1IsMinimumValid(): void
    {
        $plan = new InstallmentPlan(1, InstallmentUnit::Days, $this->money);

        $this->assertSame(1, $plan->everyN);
    }

    public function testEveryNZeroThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('installment.interval_invalid');

        new InstallmentPlan(0, InstallmentUnit::Days, $this->money);
    }

    public function testEveryNNegativeThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new InstallmentPlan(-5, InstallmentUnit::Lessons, $this->money);
    }

    public function testStoresAllFields(): void
    {
        $money = new Money(3000, Currency::EUR);
        $plan = new InstallmentPlan(30, InstallmentUnit::Days, $money);

        $this->assertSame(30, $plan->everyN);
        $this->assertSame(InstallmentUnit::Days, $plan->unit);
        $this->assertTrue($plan->money->equals($money));
    }
}
