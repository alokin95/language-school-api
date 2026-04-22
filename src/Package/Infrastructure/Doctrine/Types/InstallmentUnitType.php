<?php

declare(strict_types=1);

namespace App\Package\Infrastructure\Doctrine\Types;

use App\Package\Domain\Enum\InstallmentUnit;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

use function is_string;

class InstallmentUnitType extends Type
{
    public const string NAME = 'installment_unit';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'VARCHAR(255)';
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?InstallmentUnit
    {
        return is_string($value) ? InstallmentUnit::from($value) : null;
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        return $value instanceof InstallmentUnit ? $value->value : null;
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
