<?php

declare(strict_types=1);

namespace App\Package\Infrastructure\Http\Request;

use App\Package\Application\CreatePackage\CreatePackageCommand;

readonly class CreatePackageRequest
{
    public function __construct(
        public string $name,
        public string $pricingModel,
        public int $priceAmount,
        public string $priceCurrency,
        public int $weeklyFrequency,
        public ?int $numberOfLessons,
        public ?int $durationInDays,
        public ?int $installmentEveryN,
        public ?string $installmentUnit,
        public ?int $installmentAmount,
        public ?string $notes,
    ) {
    }

    public function toCommand(string $id): CreatePackageCommand
    {
        return new CreatePackageCommand(
            id: $id,
            name: $this->name,
            pricingModel: $this->pricingModel,
            priceAmount: $this->priceAmount,
            priceCurrency: $this->priceCurrency,
            weeklyFrequency: $this->weeklyFrequency,
            numberOfLessons: $this->numberOfLessons,
            durationInDays: $this->durationInDays,
            installmentEveryN: $this->installmentEveryN,
            installmentUnit: $this->installmentUnit,
            installmentAmount: $this->installmentAmount,
            notes: $this->notes,
        );
    }
}
