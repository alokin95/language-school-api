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
        if (!$data || !is_array($data)) {
            return null;
        }

        return new InstallmentPlan(
            (int) $data['everyN'],
            InstallmentUnit::from($data['unit']),
            new Money(
                (int) $data['money']['amount'],
                Currency::from($data['money']['currency']),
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
        ]);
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
