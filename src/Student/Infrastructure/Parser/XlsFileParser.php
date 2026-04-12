<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Parser;

use App\Student\Application\Query\PreviewStudentsImport\FileParser;
use App\Student\Application\Query\PreviewStudentsImport\StudentDto;
use Generator;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Reader\Exception\ReaderNotOpenedException;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Sheet;

use function is_string;

readonly class XlsFileParser implements FileParser
{
    /**
     * @throws ReaderNotOpenedException|IOException
     */
    public function parse(string $file): Generator
    {
        $reader = null;
        try {
            $reader = new Reader();
            $reader->open($file);

            $sheet = $this->getFirstSheet($reader);

            yield from $this->iterateStudents($sheet);
        } finally {
            $reader?->close();
        }
    }

    /**
     * @throws ReaderNotOpenedException
     */
    private function getFirstSheet(Reader $reader): Sheet
    {
        $sheetIterator = $reader->getSheetIterator();
        $sheetIterator->rewind();

        return $sheetIterator->current();
    }

    private function iterateStudents(Sheet $sheet): Generator
    {
        $isFirstRow = true;
        foreach ($sheet->getRowIterator() as $row) {
            $data = $row->toArray();

            if ($this->isEmptyRow($data)) {
                continue;
            }

            if ($isFirstRow) {
                $isFirstRow = false;
                continue; // Skip header row
            }

            if (!is_string($data[0])) {
                continue;
            }

            $fullName = explode(' ', $data[0]);

            yield new StudentDto(
                firstName: $fullName[0],
                lastName: $fullName[1] ?? '',
            );
        }
    }

    /**
     * @param array<int, mixed> $data
     */
    private function isEmptyRow(array $data): bool
    {
        return empty(array_filter($data, fn ($value) => null !== $value && '' !== $value));
    }

    public function supports(string $fileExtension): bool
    {
        return 'xlsx' === strtolower($fileExtension) || 'xls' === strtolower($fileExtension);
    }
}
