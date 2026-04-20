<?php

declare(strict_types=1);

namespace App\Package\Domain\Entity;

use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\Event\NewPackageAdded;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\Domain\Entity\AggregateRoot;
use App\Shared\ValueObject\Money;
use Doctrine\ORM\Mapping\Table;
use InvalidArgumentException;

#[Table(name: 'packages')]
class Package extends AggregateRoot
{
    public private(set) PackageId $packageId {
        get => $this->packageId;
        set => $this->packageId = $value;
    }

    public private(set) string $name {
        get => $this->name;
        set => $this->name = $value;
    }

    public private(set) ?int $numberOfLessons {
        get => $this->numberOfLessons;
        set => $this->numberOfLessons = $value;
    }

    public private(set) int $weeklyFrequency {
        get => $this->weeklyFrequency;
        set => $this->weeklyFrequency = $value;
    }

    public private(set) ?int $durationInDays {
        get => $this->durationInDays;
        set => $this->durationInDays = $value;
    }

    public private(set) PricingModel $pricingModel {
        get => $this->pricingModel;
        set => $this->pricingModel = $value;
    }

    public private(set) Money $price {
        get => $this->price;
        set => $this->price = $value;
    }

    public private(set) ?string $description {
        get => $this->description;
        set => $this->description = $value;
    }

    public private(set) ?InstallmentPlan $installmentPlan {
        get => $this->installmentPlan;
        set => $this->installmentPlan = $value;
    }

    public function __construct(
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
        if ($weeklyFrequency > 7) {
            throw new InvalidArgumentException('Weekly frequency cannot be greater than 7');
        }

        if ($numberOfLessons && $durationInDays && $numberOfLessons > $durationInDays) {
            throw new InvalidArgumentException('Number of lessons cannot be greater than duration in days');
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
    ): static {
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

        $package->recordEvent(new NewPackageAdded(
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
