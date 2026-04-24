<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Doctrine\Types;

use App\Student\Domain\ValueObject\StudentId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

use function is_string;

class StudentIdType extends Type
{
    public const string NAME = 'student_id';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'VARCHAR(255)';
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?StudentId
    {
        if (!is_string($value)) {
            return null;
        }

        return new StudentId($value);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }

        if ($value instanceof StudentId) {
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
