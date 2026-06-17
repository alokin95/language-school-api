<?php

declare(strict_types=1);

namespace App\Package\Domain\Entity;

use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\Event\PackageCreated;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\Domain\Entity\AggregateRoot;
use App\Shared\Domain\Exception\InvalidArgumentException;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

#[Table(name: 'packages')]
#[Entity]
class Package extends AggregateRoot
{
    #[Id]
    #[Column(type: 'package_id')]
    #[GeneratedValue(strategy: 'NONE')]
    public private(set) PackageId $packageId {
        get => $this->packageId;
        set => $this->packageId = $value;
    }

    #[Column(type: 'string', length: 255, unique: true, nullable: false)]
    public private(set) string $name {
        get => $this->name;
        set => $this->name = $value;
    }

    #[Column(type: 'integer', nullable: true)]
    public private(set) ?int $numberOfLessons {
        get => $this->numberOfLessons;
        set => $this->numberOfLessons = $value;
    }

    #[Column(type: 'integer', nullable: false)]
    public private(set) int $weeklyFrequency {
        get => $this->weeklyFrequency;
        set => $this->weeklyFrequency = $value;
    }

    #[Column(type: 'integer', nullable: true)]
    public private(set) ?int $durationInDays {
        get => $this->durationInDays;
        set => $this->durationInDays = $value;
    }

    #[Column(type: 'pricing_model')]
    public private(set) PricingModel $pricingModel {
        get => $this->pricingModel;
        set => $this->pricingModel = $value;
    }

    #[Column(type: 'money')]
    public private(set) Money $price {
        get => $this->price;
        set => $this->price = $value;
    }

    #[Column(type: 'text', nullable: true)]
    public private(set) ?string $description {
        get => $this->description;
        set => $this->description = $value;
    }

    #[Column(type: 'installment_plan', nullable: true)]
    public private(set) ?InstallmentPlan $installmentPlan {
        get => $this->installmentPlan;
        set => $this->installmentPlan = $value;
    }

    private function __construct(
        PackageId $packageId,
        string $name,
        ?int $numberOfLessons,
        int $weeklyFrequency,
        ?int $durationInDays,
        PricingModel $pricingModel,
        Money $price,
        ?string $description,
        ?InstallmentPlan $installmentPlan,
    ) {
        if (trim($name) === '') {
            throw new InvalidArgumentException('package.name_empty');
        }

        if ($weeklyFrequency < 1 || $weeklyFrequency > 7) {
            throw new InvalidArgumentException('package.weekly_frequency_out_of_range');
        }

        if ($numberOfLessons !== null && $numberOfLessons < 1) {
            throw new InvalidArgumentException('package.number_of_lessons_invalid');
        }

        if ($durationInDays !== null && $durationInDays < 1) {
            throw new InvalidArgumentException('package.duration_in_days_invalid');
        }

        if ($numberOfLessons !== null && $durationInDays !== null && $numberOfLessons > $durationInDays) {
            throw new InvalidArgumentException('package.lessons_exceed_duration');
        }

        $this->packageId = $packageId;
        $this->name = $name;
        $this->price = $price;
        $this->description = $description;
        $this->pricingModel = $pricingModel;
        $this->installmentPlan = $installmentPlan;
        $this->numberOfLessons = $numberOfLessons;
        $this->weeklyFrequency = $weeklyFrequency;
        $this->durationInDays = $durationInDays;
    }

    public static function create(
        PackageId $packageId,
        string $name,
        PricingModel $pricingModel,
        Money $price,
        int $weeklyFrequency,
        ?int $numberOfLessons,
        ?int $durationInDays,
        ?string $description,
        ?InstallmentPlan $installmentPlan,
    ): self {
        $package = new self(
            $packageId,
            $name,
            $numberOfLessons,
            $weeklyFrequency,
            $durationInDays,
            $pricingModel,
            $price,
            $description,
            $installmentPlan,
        );

        $package->recordEvent(new PackageCreated(
            $packageId,
            $name,
            $numberOfLessons,
            $weeklyFrequency,
            $durationInDays,
            $pricingModel,
            $price,
            $description,
            $installmentPlan,
        ));

        return $package;
    }
}
