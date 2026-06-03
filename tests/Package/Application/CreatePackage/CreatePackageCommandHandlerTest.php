<?php

declare(strict_types=1);

namespace App\Tests\Package\Application\CreatePackage;

use App\Package\Application\Command\CreatePackage\CreatePackage;
use App\Package\Application\Command\CreatePackage\CreatePackageHandler;
use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\Exception\PackageNameAlreadyExistsException;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\Event\DomainEvent;
use App\Tests\Package\Infrastructure\InMemory\InMemoryPackageRepository;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use App\Tests\Shared\Infrastructure\InMemory\InMemoryUnitOfWork;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CreatePackageCommandHandlerTest extends TestCase
{
    private const FIXED_ID = '01JK3S6V5Z8S9P3Q1B4R7T9W2Y';

    private InMemoryPackageRepository $repository;
    private InMemoryUnitOfWork $unitOfWork;
    private CreatePackageHandler $handler;

    protected function setUp(): void
    {
        $this->repository = new InMemoryPackageRepository();
        $this->unitOfWork = new InMemoryUnitOfWork();
        DomainEvent::setClock(new FixedClock());
        $this->handler = new CreatePackageHandler(
            $this->repository,
            $this->unitOfWork,
        );
    }

    public function testCreatesPackageWithFlatRateAndInstallment(): void
    {
        ($this->handler)(new CreatePackage(
            id: self::FIXED_ID,
            name: 'Italian A1',
            pricingModel: PricingModel::FlatRate->value,
            priceAmount: 18000,
            priceCurrency: Currency::RSD->value,
            weeklyFrequency: 2,
            numberOfLessons: 20,
            durationInDays: 90,
            installmentEveryN: 4,
            installmentUnit: InstallmentUnit::Lessons->value,
            installmentAmount: 4500,
            notes: 'For beginners',
        ));

        $package = $this->repository->findById(new PackageId(self::FIXED_ID));

        $this->assertNotNull($package);
        $this->assertSame('Italian A1', $package->name);
        $this->assertSame(PricingModel::FlatRate, $package->pricingModel);
        $this->assertSame(18000, $package->price->amount);
        $this->assertSame(Currency::RSD, $package->price->currency);
        $this->assertSame(2, $package->weeklyFrequency);
        $this->assertSame(20, $package->numberOfLessons);
        $this->assertSame(90, $package->durationInDays);
        $this->assertNotNull($package->installmentPlan);
        $this->assertSame(4, $package->installmentPlan->everyN);
        $this->assertSame(InstallmentUnit::Lessons, $package->installmentPlan->unit);
        $this->assertSame(4500, $package->installmentPlan->money->amount);
    }

    public function testCreatesPackageWithoutInstallmentPlan(): void
    {
        ($this->handler)(new CreatePackage(
            id: self::FIXED_ID,
            name: 'One-shot',
            pricingModel: PricingModel::FlatRate->value,
            priceAmount: 12000,
            priceCurrency: Currency::RSD->value,
            weeklyFrequency: 2,
            numberOfLessons: 10,
            durationInDays: 60,
            installmentEveryN: null,
            installmentUnit: null,
            installmentAmount: null,
            notes: null,
        ));

        $package = $this->repository->findById(new PackageId(self::FIXED_ID));

        $this->assertNotNull($package);
        $this->assertNull($package->installmentPlan);
    }

    public function testCreatesPackageWithPerLessonPricing(): void
    {
        ($this->handler)(new CreatePackage(
            id: self::FIXED_ID,
            name: 'Pay as you go',
            pricingModel: PricingModel::PerLesson->value,
            priceAmount: 1500,
            priceCurrency: Currency::RSD->value,
            weeklyFrequency: 1,
            numberOfLessons: null,
            durationInDays: null,
            installmentEveryN: null,
            installmentUnit: null,
            installmentAmount: null,
            notes: null,
        ));

        $package = $this->repository->findById(new PackageId(self::FIXED_ID));

        $this->assertNotNull($package);
        $this->assertSame(PricingModel::PerLesson, $package->pricingModel);
        $this->assertNull($package->numberOfLessons);
        $this->assertNull($package->durationInDays);
    }

    public function testCreatesOpenEndedPackageWithDaysInstallment(): void
    {
        ($this->handler)(new CreatePackage(
            id: self::FIXED_ID,
            name: 'Monthly subscription',
            pricingModel: PricingModel::FlatRate->value,
            priceAmount: 6000,
            priceCurrency: Currency::EUR->value,
            weeklyFrequency: 3,
            numberOfLessons: null,
            durationInDays: null,
            installmentEveryN: 30,
            installmentUnit: InstallmentUnit::Days->value,
            installmentAmount: 6000,
            notes: null,
        ));

        $package = $this->repository->findById(new PackageId(self::FIXED_ID));

        $this->assertNotNull($package);
        $this->assertSame(InstallmentUnit::Days, $package->installmentPlan->unit);
        $this->assertSame(30, $package->installmentPlan->everyN);
        $this->assertSame(Currency::EUR, $package->installmentPlan->money->currency);
    }

    public function testInstallmentOnlyCreatedWhenBothEveryNAndUnitPresent(): void
    {
        ($this->handler)(new CreatePackage(
            id: self::FIXED_ID,
            name: 'Partial installment config',
            pricingModel: PricingModel::FlatRate->value,
            priceAmount: 12000,
            priceCurrency: Currency::RSD->value,
            weeklyFrequency: 2,
            numberOfLessons: 10,
            durationInDays: 60,
            installmentEveryN: 5,
            installmentUnit: null,
            installmentAmount: null,
            notes: null,
        ));

        $package = $this->repository->findById(new PackageId(self::FIXED_ID));

        $this->assertNull($package->installmentPlan);
    }

    public function testUnitOfWorkIsCommitted(): void
    {
        ($this->handler)($this->minimalCommand());

        $this->assertTrue($this->unitOfWork->isCommitted());
    }

    public function testPackageIsSavedToRepository(): void
    {
        ($this->handler)($this->minimalCommand());

        $this->assertCount(1, $this->repository->all());
    }

    public function testAggregateFiresNewPackageAddedEvent(): void
    {
        ($this->handler)($this->minimalCommand());

        $package = $this->repository->findById(new PackageId(self::FIXED_ID));
        $remainingEvents = $package->fireEvents();

        $this->assertCount(0, $remainingEvents);
    }

    public function testWeeklyFrequencyAbove7Throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('package.weekly_frequency_out_of_range');

        ($this->handler)(new CreatePackage(
            id: self::FIXED_ID,
            name: 'Impossible',
            pricingModel: PricingModel::FlatRate->value,
            priceAmount: 10000,
            priceCurrency: Currency::RSD->value,
            weeklyFrequency: 8,
            numberOfLessons: 10,
            durationInDays: 30,
            installmentEveryN: null,
            installmentUnit: null,
            installmentAmount: null,
            notes: null,
        ));
    }

    public function testLessonsExceedingDurationThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('package.lessons_exceed_duration');

        ($this->handler)(new CreatePackage(
            id: self::FIXED_ID,
            name: 'Too many',
            pricingModel: PricingModel::PerLesson->value,
            priceAmount: 1500,
            priceCurrency: Currency::RSD->value,
            weeklyFrequency: 3,
            numberOfLessons: 15,
            durationInDays: 10,
            installmentEveryN: null,
            installmentUnit: null,
            installmentAmount: null,
            notes: null,
        ));
    }

    public function testFailedCreationDoesNotCommitUnitOfWork(): void
    {
        try {
            ($this->handler)(new CreatePackage(
                id: self::FIXED_ID,
                name: 'Bad frequency',
                pricingModel: PricingModel::FlatRate->value,
                priceAmount: 10000,
                priceCurrency: Currency::RSD->value,
                weeklyFrequency: 9,
                numberOfLessons: null,
                durationInDays: null,
                installmentEveryN: null,
                installmentUnit: null,
                installmentAmount: null,
                notes: null,
            ));
        } catch (InvalidArgumentException) {
        }

        $this->assertFalse($this->unitOfWork->isCommitted());
    }

    public function testDuplicateNameThrows(): void
    {
        ($this->handler)($this->minimalCommand());

        $this->expectException(PackageNameAlreadyExistsException::class);

        ($this->handler)($this->minimalCommand());
    }

    public function testDuplicateNameDoesNotCommitUnitOfWork(): void
    {
        ($this->handler)($this->minimalCommand());
        $this->unitOfWork->reset();

        try {
            ($this->handler)($this->minimalCommand());
        } catch (PackageNameAlreadyExistsException) {
        }

        $this->assertFalse($this->unitOfWork->isCommitted());
    }

    private function minimalCommand(): CreatePackage
    {
        return new CreatePackage(
            id: self::FIXED_ID,
            name: 'Minimal',
            pricingModel: PricingModel::PerLesson->value,
            priceAmount: 1500,
            priceCurrency: Currency::RSD->value,
            weeklyFrequency: 1,
            numberOfLessons: null,
            durationInDays: null,
            installmentEveryN: null,
            installmentUnit: null,
            installmentAmount: null,
            notes: null,
        );
    }
}
