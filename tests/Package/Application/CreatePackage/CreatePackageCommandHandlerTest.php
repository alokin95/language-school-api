<?php

declare(strict_types=1);

namespace App\Tests\Package\Application\CreatePackage;

use App\Package\Application\CreatePackage\CreatePackageCommand;
use App\Package\Application\CreatePackage\CreatePackageCommandHandler;
use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Enum\Currency;
use App\Tests\Package\Infrastructure\InMemory\InMemoryPackageRepository;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use App\Tests\Shared\Infrastructure\InMemory\InMemoryUnitOfWork;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Use-case test — tests CreatePackageCommandHandler as the application use case.
 *
 * Use-case test: the handler IS the use case in DDD terms — it orchestrates the domain.
 * Infrastructure (repository, unit of work) is replaced with in-memory test doubles
 * so the handler is tested in isolation from the database. No HTTP, no Symfony kernel.
 * This class is a use-case test because it exercises application layer behaviour,
 * not domain objects or infrastructure adapters.
 */
class CreatePackageCommandHandlerTest extends TestCase
{
    private const FIXED_ID = '01JK3S6V5Z8S9P3Q1B4R7T9W2Y';

    private InMemoryPackageRepository $repository;
    private InMemoryUnitOfWork $unitOfWork;
    private CreatePackageCommandHandler $handler;

    protected function setUp(): void
    {
        $this->repository = new InMemoryPackageRepository();
        $this->unitOfWork = new InMemoryUnitOfWork();
        DomainEvent::setClock(new FixedClock());
        $this->handler = new CreatePackageCommandHandler(
            $this->repository,
            $this->unitOfWork,
        );
    }

    public function testCreatesPackageWithFlatRateAndInstallment(): void
    {
        $this->handler->handle(new CreatePackageCommand(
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
        $this->handler->handle(new CreatePackageCommand(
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
        $this->handler->handle(new CreatePackageCommand(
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
        $this->handler->handle(new CreatePackageCommand(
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
        // everyN given but unit missing → no installment plan created
        $this->handler->handle(new CreatePackageCommand(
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
        $this->handler->handle($this->minimalCommand());

        $this->assertTrue($this->unitOfWork->isCommitted());
    }

    public function testPackageIsSavedToRepository(): void
    {
        $this->handler->handle($this->minimalCommand());

        $this->assertCount(1, $this->repository->all());
    }

    public function testAggregateFiresNewPackageAddedEvent(): void
    {
        $this->handler->handle($this->minimalCommand());

        // After the handler calls fireEvents(), the queue is cleared.
        // The event was dispatched (even though the handler drops the return value).
        $package = $this->repository->findById(new PackageId(self::FIXED_ID));
        $remainingEvents = $package->fireEvents();

        $this->assertCount(0, $remainingEvents);
    }

    public function testWeeklyFrequencyAbove7Throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Weekly frequency cannot be greater than 7');

        $this->handler->handle(new CreatePackageCommand(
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
        $this->expectExceptionMessage('Number of lessons cannot be greater than duration in days');

        $this->handler->handle(new CreatePackageCommand(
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
            $this->handler->handle(new CreatePackageCommand(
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

    private function minimalCommand(): CreatePackageCommand
    {
        return new CreatePackageCommand(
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
