<?php

declare(strict_types=1);

namespace App\Package\Application\CreatePackage;

use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Shared\Enum\Currency;

readonly class CreatePackageCommand
{
    public function __construct(
        public string $name,
        public PricingModel $pricingModel,
        public float $priceAmount,
        public Currency $priceCurrency,
        public ?int $numberOfLessons,
        public ?int $weeklyFrequency,
        public ?int $durationInDays,
        public ?int $installmentEveryN,
        public ?InstallmentUnit $installmentUnit,
        public ?float $installmentAmount,
        public ?string $notes,
    ) {
    }
}
