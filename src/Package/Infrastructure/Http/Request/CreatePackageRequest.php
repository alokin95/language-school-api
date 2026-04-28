<?php

declare(strict_types=1);

namespace App\Package\Infrastructure\Http\Request;

use App\Package\Application\Command\CreatePackage\CreatePackage;
use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Shared\Domain\Enum\Currency;

readonly class CreatePackageRequest
{
    public function __construct(
        public string $name,
        public PricingModel $pricingModel,
        public int $priceAmount,
        public Currency $priceCurrency,
        public int $weeklyFrequency,
        public ?int $numberOfLessons,
        public ?int $durationInDays,
        public ?int $installmentEveryN,
        public ?InstallmentUnit $installmentUnit,
        public ?int $installmentAmount,
        public ?string $notes,
    ) {
    }

    public function toCommand(string $id): CreatePackage
    {
        return new CreatePackage(
            id: $id,
            name: $this->name,
            pricingModel: $this->pricingModel->value,
            priceAmount: $this->priceAmount,
            priceCurrency: $this->priceCurrency->value,
            weeklyFrequency: $this->weeklyFrequency,
            numberOfLessons: $this->numberOfLessons,
            durationInDays: $this->durationInDays,
            installmentEveryN: $this->installmentEveryN,
            installmentUnit: $this->installmentUnit?->value,
            installmentAmount: $this->installmentAmount,
            notes: $this->notes,
        );
    }
}
