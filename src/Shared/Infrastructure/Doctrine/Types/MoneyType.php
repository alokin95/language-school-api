<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine\Types;

use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function json_encode;

class MoneyType extends Type
{
    public const string NAME = 'money';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'JSON';
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?Money
    {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            return null;
        }

        $data = json_decode($value, true);
        if (!is_array($data)) {
            return null;
        }

        $amount = $data['amount'] ?? null;
        $currency = $data['currency'] ?? null;

        if (!is_int($amount) && !is_string($amount)) {
            return null;
        }

        if (!is_string($currency) && !is_int($currency)) {
            return null;
        }

        return new Money(
            (int) $amount,
            Currency::from((string) $currency),
        );
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if (!$value instanceof Money) {
            return null;
        }

        $moneyString = json_encode([
            'amount' => $value->amount,
            'currency' => $value->currency->value,
        ]);

        if ($moneyString) {
            return $moneyString;
        }

        return null;
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
