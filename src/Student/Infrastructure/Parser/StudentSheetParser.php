<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Parser;

use App\Student\Application\Port\StudentFileParser;
use Generator;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Reader\Exception\ReaderNotOpenedException;
use OpenSpout\Reader\XLSX\Reader;

final readonly class StudentSheetParser implements StudentFileParser
{
    private const string SHEET_NAME = 'Učenici';

    /**
     * @throws IOException
     * @throws ReaderNotOpenedException
     */
    public function parse(string $filePath): Generator
    {
        $reader = new Reader();
        try {
            $reader->open($filePath);
            foreach ($reader->getSheetIterator() as $sheet) {
                if ($sheet->getName() !== self::SHEET_NAME) {
                    continue;
                }
                $isFirst = true;
                foreach ($sheet->getRowIterator() as $row) {
                    if ($isFirst) {
                        $isFirst = false;
                        continue;
                    }
                    $cells = $row->toArray();
                    $raw = $cells[0] ?? null;
                    if (!is_string($raw) || trim($raw) === '') {
                        continue;
                    }
                    $normalized = $this->normalizeName($raw);
                    if ($normalized !== '') {
                        yield $normalized;
                    }
                }
            }
        } finally {
            $reader->close();
        }
    }

    private function normalizeName(string $name): string
    {
        return mb_convert_case(
            preg_replace('/\s+/', ' ', trim($name)) ?? '',
            MB_CASE_TITLE,
            'UTF-8',
        );
    }
}
