<?php

declare(strict_types=1);

namespace App\Package\Domain\Event;

use App\Package\Domain\Enum\EventType;
use App\Package\Domain\Enum\PricingModel;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Package\Domain\ValueObject\PackageId;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\Money;

class PackageCreated extends DomainEvent
{
    public function __construct(
        public PackageId $packageId,
        public string $name,
        public ?int $numberOfLessons,
        public int $weeklyFrequency,
        public ?int $durationInDays,
        public PricingModel $pricingModel,
        public Money $price,
        public ?string $description,
        public ?InstallmentPlan $installmentPlan,
    ) {
        parent::__construct();
    }

    public function eventType(): string
    {
        return EventType::PackageCreated->value;
    }

    public function payload(): array
    {
        return [];
    }
}
