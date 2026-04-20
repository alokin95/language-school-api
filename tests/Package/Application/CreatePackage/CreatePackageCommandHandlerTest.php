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
use PHPUnit\Framework\TestCase;

class CreatePackageCommandHandlerTest extends TestCase
{
    private InMemoryPackageRepository $repository;
    private InMemoryUnitOfWork $unitOfWork;
    private CreatePackageCommandHandler $handler;

    protected function setUp(): void
    {
        $this->repository = new InMemoryPackageRepository();
        $this->unitOfWork = new InMemoryUnitOfWork();
        
        DomainEvent::setClock(new FixedClock());

        $this->handler = new CreatePackageCommandHandler($this->repository, $this->unitOfWork);
    }

    public function test_it_successfully_creates_a_package(): void
    {
        // Arrange
        $packageId = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y');
        $command = new CreatePackageCommand(
            name: 'Standard English Course',
            pricingModel: PricingModel::FlatRate,
            priceAmount: 150.00,
            priceCurrency: Currency::EUR,
            numberOfLessons: 20,
            weeklyFrequency: 2,
            durationInDays: 90,
            installmentEveryN: 1,
            installmentUnit: InstallmentUnit::Days,
            installmentAmount: 150.00,
            notes: 'Basic course for beginners'
        );

        // Act
        $this->handler->handle($packageId, $command);

        // Assert
        $savedPackage = $this->repository->findById($packageId);
        
        $this->assertNotNull($savedPackage);
        $this->assertEquals($packageId, $savedPackage->packageId);
        $this->assertEquals('Standard English Course', $savedPackage->name);
        $this->assertEquals(150.0, $savedPackage->price->amount);
        $this->assertTrue($this->unitOfWork->isCommitted());
    }

    public function test_it_throws_exception_for_invalid_weekly_frequency(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Weekly frequency cannot be greater than 7');

        $packageId = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y');
        $command = new CreatePackageCommand(
            name: 'Intensive Course',
            pricingModel: PricingModel::FlatRate,
            priceAmount: 100.00,
            priceCurrency: Currency::EUR,
            numberOfLessons: 10,
            weeklyFrequency: 8,
            durationInDays: 30,
            installmentEveryN: null,
            installmentUnit: null,
            installmentAmount: null,
            notes: null
        );

        $this->handler->handle($packageId, $command);
    }

    public function test_it_throws_exception_when_lessons_exceed_duration(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Number of lessons cannot be greater than duration in days');

        $packageId = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y');
        $command = new CreatePackageCommand(
            name: 'Too Many Lessons',
            pricingModel: PricingModel::PerLesson,
            priceAmount: 20.00,
            priceCurrency: Currency::EUR,
            numberOfLessons: 15,
            weeklyFrequency: 3,
            durationInDays: 10,
            installmentEveryN: null,
            installmentUnit: null,
            installmentAmount: null,
            notes: null
        );

        $this->handler->handle($packageId, $command);
    }
}
