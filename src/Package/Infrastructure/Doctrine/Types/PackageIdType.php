<?php

declare(strict_types=1);

namespace App\Package\Infrastructure\Doctrine\Types;

use App\Package\Domain\ValueObject\PackageId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

use function is_string;

class PackageIdType extends Type
{
    public const string NAME = 'package_id';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'VARCHAR(255)';
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?PackageId
    {
        if (!is_string($value)) {
            return null;
        }

        return new PackageId($value);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }

        if ($value instanceof PackageId) {
            return (string) $value;
        }

        return is_string($value) ? $value : null;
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
