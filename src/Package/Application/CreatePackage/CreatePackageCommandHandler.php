<?php

declare(strict_types=1);

namespace App\Package\Application\CreatePackage;

use App\Package\Domain\Entity\Package;
use App\Package\Domain\Repository\PackageRepository;
use App\Package\Domain\Repository\UnitOfWork;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\ValueObject\Money;

readonly class CreatePackageCommandHandler
{
    public function __construct(
        private PackageRepository $packageRepository,
        private UnitOfWork $unitOfWork,
    ) {
    }

    public function handle(PackageId $packageId, CreatePackageCommand $createPackageCommand): void
    {
        $price = new Money($createPackageCommand->priceAmount, $createPackageCommand->priceCurrency);
        $installment = $this->createInstallment($createPackageCommand);

        $package = Package::create(
            $packageId,
            $createPackageCommand->name,
            $createPackageCommand->pricingModel,
            $price,
            $createPackageCommand->weeklyFrequency,
            $createPackageCommand->numberOfLessons,
            $createPackageCommand->durationInDays,
            $createPackageCommand->notes,
            $installment,
        );

        $this->packageRepository->save($package);

        $this->unitOfWork->commit();

        $package->fireEvents();
    }

    private function createInstallment(CreatePackageCommand $createPackageCommand): ?InstallmentPlan
    {
        if (null !== $createPackageCommand->installmentEveryN && null !== $createPackageCommand->installmentUnit) {
            $installmentAmount = new Money($createPackageCommand->installmentAmount, $createPackageCommand->priceCurrency);

            return new InstallmentPlan(
                $createPackageCommand->installmentEveryN,
                $createPackageCommand->installmentUnit,
                $installmentAmount,
            );
        }

        return null;
    }
}
