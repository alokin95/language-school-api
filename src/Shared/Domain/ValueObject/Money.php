<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\Exception\InvalidArgumentException;

readonly class Money
{
    public function __construct(public int $amount, public Currency $currency)
    {
        if ($this->amount < 0) {
            throw new InvalidArgumentException('money.amount_negative');
        }
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    public static function from(self $money): self
    {
        return new self($money->amount, $money->currency);
    }
}
