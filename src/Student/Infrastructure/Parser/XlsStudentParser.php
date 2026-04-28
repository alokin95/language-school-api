<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Parser;

use App\Student\Application\Query\PreviewStudentsImport\NameCellParser;
use App\Student\Application\Query\PreviewStudentsImport\StudentDto;
use App\Student\Application\Query\PreviewStudentsImport\StudentParser;
use Generator;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Reader\Exception\ReaderNotOpenedException;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Sheet;

use function is_string;

readonly class XlsStudentParser implements StudentParser
{
    public function __construct(private NameCellParser $nameCellParser)
    {
    }

    /**
     * @return Generator<StudentDto>
     *
     * @throws ReaderNotOpenedException|IOException
     */
    public function parse(string $file): Generator
    {
        $reader = null;
        try {
            $reader = new Reader();
            $reader->open($file);

            yield from $this->iterateRows($this->getFirstSheet($reader));
        } finally {
            $reader?->close();
        }
    }

    public function supports(string $fileExtension): bool
    {
        return strtolower($fileExtension) === 'xlsx' || strtolower($fileExtension) === 'xls';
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

    /** @return Generator<StudentDto> */
    private function iterateRows(Sheet $sheet): Generator
    {
        $isFirstRow = true;
        $seen = [];

        foreach ($sheet->getRowIterator() as $row) {
            $data = $row->toArray();

            if ($this->isEmptyRow($data)) {
                continue;
            }

            if ($isFirstRow) {
                $isFirstRow = false;
                continue;
            }

            if (!is_string($data[0]) || trim($data[0]) === '') {
                continue;
            }

            foreach ($this->nameCellParser->parse($data[0]) as $student) {
                if ($this->alreadySeen($seen, $student)) {
                    continue;
                }

                $seen[$this->dedupKey($student)] = true;

                yield $student;
            }
        }
    }

    /**
     * @param array<string, bool> $seen
     */
    private function alreadySeen(array $seen, StudentDto $student): bool
    {
        return isset($seen[$this->dedupKey($student)]);
    }

    private function dedupKey(StudentDto $student): string
    {
        return mb_strtolower($student->firstName . '|' . $student->lastName);
    }

    /**
     * @param array<int, mixed> $data
     */
    private function isEmptyRow(array $data): bool
    {
        return empty(array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }
}
