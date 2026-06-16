<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Adapter;

use App\Scheduling\Application\Port\ParticipantIdMap;
use App\Scheduling\Application\Port\ParticipantImportResolver;
use App\Shared\Domain\Collection\StringCollection;
use App\Student\Domain\Repository\StudentRepository;
use App\Student\Domain\Specification\StudentFirstNameEquals;
use App\Student\Domain\Specification\StudentLastNameEquals;

use function count;
use function explode;
use function mb_strlen;

readonly class DoctrineParticipantImportResolver implements ParticipantImportResolver
{
    public function __construct(
        private StudentRepository $studentRepository,
    ) {
    }

    public function resolveAll(StringCollection $names): ParticipantIdMap
    {
        $idMap = new ParticipantIdMap();

        foreach ($names as $name) {
            [$firstName, $lastName] = $this->splitName($name);

            $criteria = new StudentFirstNameEquals($firstName)
                ->and(new StudentLastNameEquals($lastName));

            $existing = $this->studentRepository->searchBy($criteria);

            foreach ($existing as $student) {
                $idMap->set($name, $student->id->value);
                break;
            }
        }

        return $idMap;
    }

    /** @return array{string, ?string} [firstName, lastName] */
    private function splitName(string $name): array
    {
        $parts = explode(' ', $name, 2);

        if (count($parts) === 2 && $this->looksLikeLastName($parts[1])) {
            return [$parts[0], $parts[1]];
        }

        return [$name, null];
    }

    private function looksLikeLastName(string $part): bool
    {
        return !str_contains($part, ' ')
            && !preg_match('/\bi\b/ui', $part)
            && mb_strlen($part) > 1;
    }
}
