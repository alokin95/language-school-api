<?php

declare(strict_types=1);

namespace App\Shared\ValueObject;

use App\Shared\Enum\Currency;
use InvalidArgumentException;

readonly class Money
{
    public function __construct(private float $amount, private Currency $currency)
    {
        if ($this->amount < 0) {
            throw new InvalidArgumentException('Amount cannot be negative');
        }
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    public function from(self $money): Money
    {
        return new Money($money->amount, $money->currency);
    }
}
