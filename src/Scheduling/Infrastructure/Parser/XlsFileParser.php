<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Parser;

use App\Scheduling\Application\Query\PreviewLessonsImport\LessonDto;
use App\Scheduling\Application\Query\PreviewLessonsImport\LessonParser;
use App\Scheduling\Application\Query\PreviewLessonsImport\ParsedRowDto;
use App\Scheduling\Domain\Entity\Enum\PaymentStatus;
use App\Scheduling\Domain\Entity\Enum\Status;
use App\Shared\Infrastructure\SystemClock;
use DateTimeImmutable;
use Exception;
use Generator;
use InvalidArgumentException;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Reader\Exception\ReaderNotOpenedException;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Sheet;

use function count;
use function is_string;

readonly class XlsFileParser implements LessonParser
{
    public function __construct(private SystemClock $clock)
    {
    }

    /**
     * @throws IOException
     * @throws ReaderNotOpenedException
     * @throws Exception
     */
    public function parse(string $file): Generator
    {
        $reader = null;
        try {
            $reader = new Reader();

            $reader->open($file);

            $sheet = $this->getFirstSheet($reader);

            yield from $this->iterateLessons($sheet);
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

    /**
     * @return Generator<ParsedRowDto>
     *
     * @throws Exception
     */
    private function iterateLessons(Sheet $sheet): Generator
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

            yield from $this->parseRow($data);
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

    /**
     * @param array<int, mixed> $data
     *
     * @return Generator<ParsedRowDto>
     */
    private function parseRow(array $data): Generator
    {
        $raw = $data;

        try {
            $date = $this->createDate($data[0]);
            $raw[0] = $date->format('d-m-Y');

            $fullName = $data[1] ?? '';
            if ('' === $fullName || !is_string($fullName)) {
                throw new InvalidArgumentException('Student name is required and cannot be blank.');
            }

            $nameParts = explode(' ', $fullName);
            if (count($nameParts) > 2) {
                throw new InvalidArgumentException('Student name is invalid.');
            }

            if (!isset($data[2]) || !is_string($data[2]) || '' === $data[2]) {
                throw new InvalidArgumentException('Lesson status is missing.');
            }

            if (!isset($data[3]) || !is_string($data[3]) || '' === $data[3]) {
                throw new InvalidArgumentException('Payment status is missing.');
            }

            $status = $this->mapStatus($data[2]);
            $paymentStatus = $this->mapPaymentStatus($data[3]);

            $amount = $data[4] ?? 0;
            if (!is_numeric($amount)) {
                throw new InvalidArgumentException('Amount paid must be numeric.');
            }

            $lesson = new LessonDto(
                date: $date->format('d-m-Y'),
                firstName: $nameParts[0],
                lastName: $nameParts[1] ?? '',
                status: $status,
                paymentStatus: $paymentStatus,
                amountPaid: (float) $amount,
            );

            yield new ParsedRowDto(
                isValid: true,
                rawRow: $raw,
                lesson: $lesson,
            );
        } catch (Exception $e) {
            yield new ParsedRowDto(
                isValid: false,
                rawRow: $raw,
                errorMessage: $e->getMessage(),
            );
        }
    }

    private function mapStatus(string $param): Status
    {
        return match ($param) {
            'Održan' => Status::Completed,
            'Neodržan' => Status::Cancelled,
            default => throw new InvalidArgumentException("Unknown status: $param"),
        };
    }

    private function mapPaymentStatus(string $param): PaymentStatus
    {
        return match ($param) {
            'Da' => PaymentStatus::Paid,
            'Ne' => PaymentStatus::Unpaid,
            default => throw new InvalidArgumentException("Unknown status: $param"),
        };
    }

    private function createDate(mixed $date): DateTimeImmutable
    {
        if ($date instanceof DateTimeImmutable) {
            return $date;
        }

        if (is_string($date)) {
            return $this->clock->create($date);
        }

        throw new InvalidArgumentException('Missing or invalid date/time in column 1.');
    }
}
