<?php

declare(strict_types=1);

namespace App\Tests\Package\Domain\Entity;

use App\Package\Domain\Entity\Package;
use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\Event\PackageCreated;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\Money;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Unit test — tests the Package aggregate as an isolated domain object.
 *
 * Unit test: no DB, no Symfony kernel, no HTTP.
 * All dependencies are domain value objects instantiated directly.
 * All aggregate logic (invariants, event recording) lives in the pure domain,
 * so no infrastructure is required.
 */
class PackageTest extends TestCase
{
    private PackageId $id;
    private Money $price;

    protected function setUp(): void
    {
        DomainEvent::setClock(new FixedClock());
        $this->id = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y');
        $this->price = new Money(18000, Currency::RSD);
    }

    public function testCreateRecordsNewPackageAddedEvent(): void
    {
        $package = $this->makePackage();

        $events = $package->fireEvents();

        $this->assertCount(1, $events);
        $this->assertInstanceOf(PackageCreated::class, $events[0]);
    }

    public function testEventCarriesCorrectData(): void
    {
        $installment = new InstallmentPlan(4, InstallmentUnit::Lessons, new Money(4500, Currency::RSD));

        $package = Package::create(
            $this->id,
            'Italian A1',
            PricingModel::FlatRate,
            $this->price,
            2,
            20,
            90,
            'For beginners',
            $installment,
        );

        /** @var PackageCreated $event */
        $event = $package->fireEvents()[0];

        $this->assertTrue($event->packageId->equals($this->id));
        $this->assertSame('Italian A1', $event->name);
        $this->assertSame(PricingModel::FlatRate, $event->pricingModel);
        $this->assertTrue($event->price->equals($this->price));
        $this->assertSame(2, $event->weeklyFrequency);
        $this->assertSame(20, $event->numberOfLessons);
        $this->assertSame(90, $event->durationInDays);
        $this->assertSame('For beginners', $event->description);
        $this->assertTrue($event->installmentPlan->equals($installment));
    }

    public function testFireEventsClearsTheQueue(): void
    {
        $package = $this->makePackage();

        $package->fireEvents();

        $this->assertCount(0, $package->fireEvents());
    }

    public function testCreateWithBothLimitsNullIsValid(): void
    {
        $package = Package::create(
            $this->id,
            'Open-ended',
            PricingModel::PerLesson,
            $this->price,
            1,
            null,
            null,
            null,
            null,
        );

        $this->assertNull($package->numberOfLessons);
        $this->assertNull($package->durationInDays);
    }

    public function testCreateWithLessonLimitOnlyIsValid(): void
    {
        $package = Package::create(
            $this->id,
            'Fixed lessons',
            PricingModel::PerLesson,
            $this->price,
            2,
            10,
            null,
            null,
            null,
        );

        $this->assertSame(10, $package->numberOfLessons);
        $this->assertNull($package->durationInDays);
    }

    public function testCreateWithTimeLimitOnlyIsValid(): void
    {
        $package = Package::create(
            $this->id,
            'Monthly',
            PricingModel::PerLesson,
            $this->price,
            2,
            null,
            30,
            null,
            null,
        );

        $this->assertNull($package->numberOfLessons);
        $this->assertSame(30, $package->durationInDays);
    }

    public function testLessonsEqualToDurationIsValid(): void
    {
        // Condition is > not >=, so equal values are allowed.
        $package = Package::create(
            $this->id,
            'Edge case',
            PricingModel::FlatRate,
            $this->price,
            7,
            10,
            10,
            null,
            null,
        );

        $this->assertSame(10, $package->numberOfLessons);
        $this->assertSame(10, $package->durationInDays);
    }

    public function testWeeklyFrequencyOf7IsValid(): void
    {
        $package = Package::create(
            $this->id,
            'Daily',
            PricingModel::FlatRate,
            $this->price,
            7,
            null,
            null,
            null,
            null,
        );

        $this->assertSame(7, $package->weeklyFrequency);
    }

    public function testWeeklyFrequencyAbove7Throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Weekly frequency cannot be greater than 7');

        Package::create(
            $this->id,
            'Impossible',
            PricingModel::FlatRate,
            $this->price,
            8,
            null,
            null,
            null,
            null,
        );
    }

    public function testLessonsExceedingDurationThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Number of lessons cannot be greater than duration in days');

        Package::create(
            $this->id,
            'Too many',
            PricingModel::FlatRate,
            $this->price,
            2,
            15,
            10,
            null,
            null,
        );
    }

    public function testCreateWithoutInstallmentPlan(): void
    {
        $package = Package::create(
            $this->id,
            'Upfront',
            PricingModel::FlatRate,
            $this->price,
            2,
            20,
            90,
            null,
            null,
        );

        $this->assertNull($package->installmentPlan);
    }

    public function testCreateStoresAllFieldsCorrectly(): void
    {
        $installment = new InstallmentPlan(30, InstallmentUnit::Days, new Money(6000, Currency::RSD));

        $package = Package::create(
            $this->id,
            'Full package',
            PricingModel::FlatRate,
            $this->price,
            3,
            24,
            90,
            'Three months, three times a week',
            $installment,
        );

        $this->assertTrue($package->packageId->equals($this->id));
        $this->assertSame('Full package', $package->name);
        $this->assertSame(PricingModel::FlatRate, $package->pricingModel);
        $this->assertTrue($package->price->equals($this->price));
        $this->assertSame(3, $package->weeklyFrequency);
        $this->assertSame(24, $package->numberOfLessons);
        $this->assertSame(90, $package->durationInDays);
        $this->assertSame('Three months, three times a week', $package->description);
        $this->assertTrue($package->installmentPlan->equals($installment));
    }

    private function makePackage(): Package
    {
        return Package::create(
            $this->id,
            'Italian A1',
            PricingModel::FlatRate,
            $this->price,
            2,
            20,
            90,
            null,
            null,
        );
    }
}
