<?php

declare(strict_types=1);

namespace App\Package\Domain\ValueObject;

use App\Package\Domain\Enum\InstallmentUnit;
use App\Shared\Domain\Exception\InvalidArgumentException;
use App\Shared\Domain\ValueObject\Money;

final readonly class InstallmentPlan
{
    public function __construct(
        public int $everyN,
        public InstallmentUnit $unit,
        public Money $money,
    ) {
        if ($everyN < 1) {
            throw new InvalidArgumentException('installment.interval_invalid');
        }
    }

    public function equals(self $other): bool
    {
        return $this->everyN === $other->everyN
            && $this->unit === $other->unit
            && $this->money->equals($other->money);
    }
}
