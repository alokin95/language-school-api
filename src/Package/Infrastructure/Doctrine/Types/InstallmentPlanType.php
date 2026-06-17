<?php

declare(strict_types=1);

namespace App\Package\Infrastructure\Doctrine\Types;

use App\Package\Domain\Enum\InstallmentUnit;
use App\Package\Domain\ValueObject\InstallmentPlan;
use App\Shared\Domain\Enum\Currency;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function json_encode;

class InstallmentPlanType extends Type
{
    public const string NAME = 'installment_plan';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'JSON';
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?InstallmentPlan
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

        $everyN = $data['everyN'] ?? null;
        $unit = $data['unit'] ?? null;
        $money = $data['money'] ?? null;

        if ((!is_int($everyN) && !is_string($everyN))
            || (!is_int($unit) && !is_string($unit))
            || !is_array($money)
        ) {
            return null;
        }

        $amount = $money['amount'] ?? null;
        $currency = $money['currency'] ?? null;

        if ((!is_int($amount) && !is_string($amount))
            || (!is_int($currency) && !is_string($currency))
        ) {
            return null;
        }

        return new InstallmentPlan(
            (int) $everyN,
            InstallmentUnit::from($unit),
            new Money(
                (int) $amount,
                Currency::from((string) $currency),
            ),
        );
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if (!$value instanceof InstallmentPlan) {
            return null;
        }

        return json_encode([
            'everyN' => $value->everyN,
            'unit' => $value->unit->value,
            'money' => [
                'amount' => $value->money->amount,
                'currency' => $value->money->currency->value,
            ],
        ]) ?: null;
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
