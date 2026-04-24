<?php

declare(strict_types=1);

namespace App\Package\Application\CreatePackage;

use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\Enum\PricingModel;
use App\Shared\Enum\Currency;
use Symfony\Component\Validator\Constraints as Assert;

readonly class CreatePackageCommand
{
    public function __construct(
        #[Assert\NotBlank]
        public string $id,

        #[Assert\NotBlank]
        public string $name,

        #[Assert\Choice(choices: [PricingModel::FlatRate->value, PricingModel::PerLesson->value])]
        public string $pricingModel,

        #[Assert\Positive]
        public int $priceAmount,

        #[Assert\Choice(choices: [Currency::RSD->value, Currency::EUR->value])]
        public string $priceCurrency,

        #[Assert\Range(min: 1, max: 7)]
        public int $weeklyFrequency,

        #[Assert\Positive]
        public ?int $numberOfLessons,

        #[Assert\Positive]
        public ?int $durationInDays,

        #[Assert\Positive]
        public ?int $installmentEveryN,

        #[Assert\Choice(choices: [null, InstallmentUnit::Lessons->value, InstallmentUnit::Days->value])]
        public ?string $installmentUnit,

        #[Assert\Positive]
        public ?int $installmentAmount,

        public ?string $notes,
    ) {
    }
}
