<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Parser;

use App\Scheduling\Application\Command\ImportLessons\LessonRow;
use App\Scheduling\Application\Port\LessonFileParser;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use DateTime;
use DateTimeImmutable;
use Generator;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Reader\Exception\ReaderNotOpenedException;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Sheet;
use RuntimeException;

use function is_numeric;
use function is_string;
use function sprintf;

final readonly class LessonSheetParser implements LessonFileParser
{
    private const string SHEET_NAME = 'Časovi';

    /**
     * @return Generator<LessonRow>
     *
     * @throws ReaderNotOpenedException
     * @throws IOException
     */
    public function parse(string $filePath): Generator
    {
        $reader = new Reader();
        try {
            $reader->open($filePath);
            $sheet = $this->findSheet($reader);
            yield from $this->iterateRows($sheet);
        } finally {
            $reader->close();
        }
    }

    /**
     * @throws ReaderNotOpenedException
     */
    private function findSheet(Reader $reader): Sheet
    {
        foreach ($reader->getSheetIterator() as $sheet) {
            if ($sheet->getName() === self::SHEET_NAME) {
                return $sheet;
            }
        }

        throw new RuntimeException(sprintf('Sheet "%s" not found in workbook.', self::SHEET_NAME));
    }

    /** @return Generator<LessonRow> */
    private function iterateRows(Sheet $sheet): Generator
    {
        $isFirstRow = true;

        foreach ($sheet->getRowIterator() as $row) {
            $cells = $row->toArray();

            if ($isFirstRow) {
                $isFirstRow = false;
                continue;
            }

            if ($this->isEmpty($cells)) {
                continue;
            }

            $parsed = $this->parseRow($cells);
            if ($parsed !== null) {
                yield $parsed;
            }
        }
    }

    /** @param array<int, mixed> $cells */
    private function parseRow(array $cells): ?LessonRow
    {
        $date = $this->parseDate($cells[0] ?? null);
        if ($date === null) {
            return null;
        }

        $raw = $cells[1] ?? null;
        $participantName = is_string($raw) ? ($this->normalizeName($raw) ?: null) : null;
        if ($participantName === null) {
            return null;
        }

        $status = $this->parseStatus($cells[2] ?? null);
        if ($status === null) {
            return null;
        }

        $paymentStatus = $this->parsePaymentStatus($cells[3] ?? null);
        if ($paymentStatus === null) {
            return null;
        }

        $amountCents = is_numeric($cells[4] ?? null) ? (int) $cells[4] : 0;

        return new LessonRow(
            participantName: $participantName,
            date: $date,
            status: $status,
            paymentStatus: $paymentStatus,
            amountCents: $amountCents,
        );
    }

    private function parseDate(mixed $value): ?DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }

        if ($value instanceof DateTime) {
            return DateTimeImmutable::createFromMutable($value);
        }

        return null;
    }

    private function parseStatus(mixed $value): ?Status
    {
        if (!is_string($value)) {
            return null;
        }

        return match ($value) {
            'Održan' => Status::Completed,
            'Neodržan' => Status::Cancelled,
            default => null,
        };
    }

    private function parsePaymentStatus(mixed $value): ?PaymentStatus
    {
        if (!is_string($value)) {
            return null;
        }

        return match ($value) {
            'Da' => PaymentStatus::Paid,
            'Ne' => PaymentStatus::Unpaid,
            default => null,
        };
    }

    private function normalizeName(string $name): string
    {
        return mb_convert_case(
            preg_replace('/\s+/', ' ', trim($name)) ?? '',
            MB_CASE_TITLE,
            'UTF-8',
        );
    }

    /** @param array<int, mixed> $cells */
    private function isEmpty(array $cells): bool
    {
        return empty(array_filter($cells, static fn ($v) => $v !== null && $v !== ''));
    }
}
