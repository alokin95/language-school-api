<?php

declare(strict_types=1);

namespace App\Package\Application\CreatePackage;

use App\Package\Domain\Entity\Package;
use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\Repository\PackageRepository;
use App\Package\Domain\Repository\UnitOfWork;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\Enum\Currency;
use App\Shared\ValueObject\Money;

readonly class CreatePackageCommandHandler
{
    public function __construct(
        private PackageRepository $packageRepository,
        private UnitOfWork $unitOfWork,
    ) {
    }

    public function handle(CreatePackageCommand $command): void
    {
        $id = new PackageId($command->id);
        $price = new Money($command->priceAmount, Currency::from($command->priceCurrency));
        $installment = $this->createInstallment($command);

        $package = Package::create(
            $id,
            $command->name,
            PricingModel::from($command->pricingModel),
            $price,
            $command->weeklyFrequency,
            $command->numberOfLessons,
            $command->durationInDays,
            $command->notes,
            $installment,
        );

        $this->packageRepository->save($package);

        $this->unitOfWork->commit();

        $package->fireEvents();
    }

    private function createInstallment(CreatePackageCommand $command): ?InstallmentPlan
    {
        if (
            $command->installmentEveryN !== null
            && $command->installmentUnit !== null
            && $command->installmentAmount !== null
        ) {
            $installmentAmount = new Money($command->installmentAmount, Currency::from($command->priceCurrency));

            return new InstallmentPlan(
                $command->installmentEveryN,
                InstallmentUnit::from($command->installmentUnit),
                $installmentAmount,
            );
        }

        return null;
    }
}
