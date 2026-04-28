<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObject;

use App\Shared\Domain\Enum\Currency;
use InvalidArgumentException;

use function in_array;
use function sprintf;

readonly class Money
{
    public function __construct(public int $amount, public Currency $currency)
    {
        if ($this->amount < 0) {
            throw new InvalidArgumentException('Amount cannot be negative');
        }

        if (!in_array($this->currency, Currency::cases(), true)) {
            throw new InvalidArgumentException(sprintf('Currency "%s" is not supported', $this->currency->value));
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
