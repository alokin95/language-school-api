<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Serializer;

use App\Student\Application\Command\ConfirmStudentsImport\ConfirmStudentImportDto;
use App\Student\Application\Command\ConfirmStudentsImport\ConfirmStudentsImportCollection;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

use function is_array;

readonly class ConfirmStudentsImportCollectionDenormalizer implements DenormalizerInterface
{
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): ConfirmStudentsImportCollection
    {
        if (!is_array($data)) {
            return new ConfirmStudentsImportCollection([]);
        }

        $dtos = array_map(
            fn (array $item) => new ConfirmStudentImportDto($item['firstName'], $item['lastName']),
            $data,
        );

        return new ConfirmStudentsImportCollection($dtos);
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return ConfirmStudentsImportCollection::class === $type && is_array($data);
    }

    public function getSupportedTypes(?string $format): array
    {
        return [ConfirmStudentsImportCollection::class => true];
    }
}
