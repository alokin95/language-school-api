<?php

declare(strict_types=1);

namespace App\Package\Application\Command\CreatePackage;

use App\Package\Domain\Entity\Package;
use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\Exception\PackageNameAlreadyExistsException;
use App\Package\Domain\Repository\PackageRepository;
use App\Package\Domain\Repository\UnitOfWork;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\ValueObject\Money;

readonly class CreatePackageHandler implements CommandHandlerInterface
{
    public function __construct(
        private PackageRepository $packageRepository,
        private UnitOfWork $unitOfWork,
    ) {
    }

    public function __invoke(CreatePackage $command): void
    {
        if ($this->packageRepository->existsByName($command->name)) {
            throw new PackageNameAlreadyExistsException($command->name);
        }

        $package = Package::create(
            new PackageId($command->id),
            $command->name,
            PricingModel::from($command->pricingModel),
            new Money($command->priceAmount, Currency::from($command->priceCurrency)),
            $command->weeklyFrequency,
            $command->numberOfLessons,
            $command->durationInDays,
            $command->notes,
            $this->buildInstallment($command),
        );

        $this->packageRepository->save($package);

        $this->unitOfWork->commit();

        $package->fireEvents();
    }

    private function buildInstallment(CreatePackage $command): ?InstallmentPlan
    {
        if ($command->installmentEveryN === null
            || $command->installmentUnit === null
            || $command->installmentAmount === null
        ) {
            return null;
        }

        return new InstallmentPlan(
            $command->installmentEveryN,
            InstallmentUnit::from($command->installmentUnit),
            new Money($command->installmentAmount, Currency::from($command->priceCurrency)),
        );
    }
}
