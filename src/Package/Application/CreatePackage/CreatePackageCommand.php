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
}
