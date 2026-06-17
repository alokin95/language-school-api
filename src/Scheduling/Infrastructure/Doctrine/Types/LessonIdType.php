<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Doctrine\Types;

use App\Scheduling\Domain\ValueObject\LessonId;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

use function is_string;

class LessonIdType extends Type
{
    public const string NAME = 'lesson_id';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'VARCHAR(255)';
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?LessonId
    {
        if (!is_string($value)) {
            return null;
        }

        return new LessonId($value);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof LessonId) {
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
