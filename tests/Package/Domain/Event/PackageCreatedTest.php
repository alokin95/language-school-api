<?php

declare(strict_types=1);

namespace App\Tests\Package\Domain\Event;

use App\Package\Domain\Enum\EventType;
use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\Event\PackageCreated;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\Money;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Unit test — tests the domain event as an isolated object with no infrastructure.
 *
 * Unit test: the class is instantiated directly; no DB, no HTTP, no Symfony kernel.
 * All dependencies are either primitives or other domain objects.
 * PackageCreated has no dependencies outside the domain, so no infrastructure is needed.
 */
class PackageCreatedTest extends TestCase
{
    protected function setUp(): void
    {
        DomainEvent::setClock(new FixedClock(new DateTimeImmutable('2025-01-15 10:00:00')));
    }

    public function testEventTypeMatchesEnum(): void
    {
        $event = $this->makeEvent();

        $this->assertSame(EventType::PackageCreated->value, $event->eventType());
        $this->assertSame('package.package-created', $event->eventType());
    }

    public function testPayloadReturnsArray(): void
    {
        $event = $this->makeEvent();

        $this->assertIsArray($event->payload());
    }

    public function testEventExposesPackageData(): void
    {
        $id = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y');
        $price = new Money(18000, Currency::RSD);
        $installment = new InstallmentPlan(4, InstallmentUnit::Lessons, new Money(4500, Currency::RSD));

        $event = new PackageCreated(
            $id,
            'Italian A1',
            20,
            2,
            90,
            PricingModel::FlatRate,
            $price,
            'Beginners',
            $installment,
        );

        $this->assertTrue($event->packageId->equals($id));
        $this->assertSame('Italian A1', $event->name);
        $this->assertSame(20, $event->numberOfLessons);
        $this->assertSame(2, $event->weeklyFrequency);
        $this->assertSame(90, $event->durationInDays);
        $this->assertSame(PricingModel::FlatRate, $event->pricingModel);
        $this->assertTrue($event->price->equals($price));
        $this->assertSame('Beginners', $event->description);
        $this->assertTrue($event->installmentPlan->equals($installment));
    }

    public function testEventWithNullOptionalFields(): void
    {
        $event = new PackageCreated(
            new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y'),
            'Open',
            null,
            1,
            null,
            PricingModel::PerLesson,
            new Money(1500, Currency::EUR),
            null,
            null,
        );

        $this->assertNull($event->numberOfLessons);
        $this->assertNull($event->durationInDays);
        $this->assertNull($event->description);
        $this->assertNull($event->installmentPlan);
    }

    private function makeEvent(): PackageCreated
    {
        return new PackageCreated(
            new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y'),
            'Italian A1',
            20,
            2,
            90,
            PricingModel::FlatRate,
            new Money(18000, Currency::RSD),
            null,
            null,
        );
    }
}
