<?php

declare(strict_types=1);

namespace App\Package\Application\Command\CreatePackage;

readonly class CreatePackage
{
    public function __construct(
        public string $id,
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
}
