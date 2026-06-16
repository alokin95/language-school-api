<?php

declare(strict_types=1);

namespace App\Package\Application\Command\CreatePackage;

use App\Package\Domain\Entity\Package;
use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\Exception\PackageNameAlreadyExistsException;
use App\Package\Domain\Repository\PackageRepository;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Application\Event\EventDispatcher;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\Exception\InvalidArgumentException;
use App\Shared\Domain\ValueObject\Money;

readonly class CreatePackageHandler implements CommandHandlerInterface
{
    public function __construct(
        private PackageRepository $packageRepository,
        private EventDispatcher $eventDispatcher,
    ) {
    }

    public function __invoke(CreatePackage $command): void
    {
        if ($this->packageRepository->existsByName($command->name)) {
            throw new PackageNameAlreadyExistsException($command->name);
        }

        $pricingModel = PricingModel::tryFrom($command->pricingModel)
            ?? throw new InvalidArgumentException('package.pricing_model_unknown', ['value' => $command->pricingModel]);

        $currency = Currency::tryFrom($command->priceCurrency)
            ?? throw new InvalidArgumentException('money.currency_unknown', ['value' => $command->priceCurrency]);

        $package = Package::create(
            new PackageId($command->id),
            $command->name,
            $pricingModel,
            new Money($command->priceAmount, $currency),
            $command->weeklyFrequency,
            $command->numberOfLessons,
            $command->durationInDays,
            $command->notes,
            $this->buildInstallment($command, $currency),
        );

        $this->packageRepository->save($package);

        foreach ($package->fireEvents() as $event) {
            $this->eventDispatcher->dispatch($event);
        }
    }

    private function buildInstallment(CreatePackage $command, Currency $currency): ?InstallmentPlan
    {
        if ($command->installmentEveryN === null
            || $command->installmentUnit === null
            || $command->installmentAmount === null
        ) {
            return null;
        }

        $unit = InstallmentUnit::tryFrom($command->installmentUnit)
            ?? throw new InvalidArgumentException('package.installment_unit_unknown', ['value' => $command->installmentUnit]);

        return new InstallmentPlan(
            $command->installmentEveryN,
            $unit,
            new Money($command->installmentAmount, $currency),
        );
    }
}
