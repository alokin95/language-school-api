<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

/**
 * Parses a raw name cell from the import spreadsheet into a StudentCollection.
 *
 * This class encapsulates the naming conventions specific to the legacy XLS import format.
 * It belongs to the Application layer: the rules are business-driven (specific to this
 * import use-case), not file-format-driven (Infrastructure) and not domain invariants (Domain).
 *
 * Supported formats:
 *
 *  "Nikola Jovic"             → [Nikola Jovic]
 *  "Ana,Marta Jovic"          → [Ana Jovic, Marta Jovic]         (comma = shared last name)
 *  "Petra i Maja"             → [Petra '', Maja '']               (and = two first names, no last name)
 *  "Jasmina i Boško Šarović"  → [Jasmina Šarović, Boško Šarović] (and = shared last name)
 */
readonly class NameCellParser
{
    public function parse(string $cell): StudentCollection
    {
        $parts = explode(' ', trim($cell));

        return match (true) {
            $this->isAndPattern($parts) => $this->parseAndPattern($parts),
            $this->isCommaPattern($parts) => $this->parseCommaPattern($parts),
            default => $this->parseSingleName($parts),
        };
    }

    /**
     * "X i Y" or "X i Y LastName" - the word "i" (Serbian: "and") at position 1.
     *
     * @param string[] $parts
     */
    private function isAndPattern(array $parts): bool
    {
        return isset($parts[1]) && mb_strtolower($parts[1]) === 'i';
    }

    /**
     * "Ana,Marta Jovic" - first segment contains a comma.
     *
     * @param string[] $parts
     */
    private function isCommaPattern(array $parts): bool
    {
        return str_contains($parts[0], ',');
    }

    /**
     * "Petra i Maja"             → Petra '', Maja ''
     * "Jasmina i Boško Šarović"  → Jasmina Šarović, Boško Šarović
     *
     * @param string[] $parts
     */
    private function parseAndPattern(array $parts): StudentCollection
    {
        $lastName = trim($parts[3] ?? '');

        return StudentCollection::create()
            ->add(new StudentDto(firstName: trim($parts[0]), lastName: $lastName))
            ->add(new StudentDto(firstName: trim($parts[2]), lastName: $lastName));
    }

    /**
     * "Ana,Marta Jovic" → Ana Jovic, Marta Jovic
     *
     * @param string[] $parts
     */
    private function parseCommaPattern(array $parts): StudentCollection
    {
        $lastName = trim($parts[1] ?? '');
        $firstNames = array_values(array_filter(array_map('trim', explode(',', $parts[0]))));

        $collection = StudentCollection::create();
        foreach ($firstNames as $firstName) {
            $collection = $collection->add(new StudentDto(firstName: $firstName, lastName: $lastName));
        }

        return $collection;
    }

    /**
     * "Nikola Jovic" or "Nikola" → one student.
     *
     * @param string[] $parts
     */
    private function parseSingleName(array $parts): StudentCollection
    {
        return StudentCollection::create()
            ->add(new StudentDto(
                firstName: trim($parts[0]),
                lastName: trim($parts[1] ?? ''),
            ));
    }
}
