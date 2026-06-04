<?php

declare(strict_types=1);

namespace App\Scheduling\Infrastructure\Parser;

use App\Scheduling\Application\Query\PreviewLessonsImport\LessonParser;
use App\Scheduling\Application\Query\PreviewLessonsImport\ParsedRowDto;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Shared\Infrastructure\SystemClock;
use DateTimeImmutable;
use Exception;
use Generator;
use InvalidArgumentException;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Reader\Exception\ReaderNotOpenedException;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Sheet;
use Throwable;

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

    /** @return Generator<ParsedRowDto> */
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
                continue;
            }

            yield $this->parseRow($data);
        }
    }

    /**
     * @param array<int, mixed> $data
     */
    private function isEmptyRow(array $data): bool
    {
        return empty(array_filter($data, fn ($value) => $value !== null && $value !== ''));
    }

    public function supports(string $fileExtension): bool
    {
        return strtolower($fileExtension) === 'xlsx' || strtolower($fileExtension) === 'xls';
    }

    /** @param array<int, mixed> $data */
    private function parseRow(array $data): ParsedRowDto
    {
        $raw = $data;

        try {
            $parsedDate = $this->createDate($data[0]);
            $raw[0] = $parsedDate->format('d-m-Y');
        } catch (InvalidArgumentException) {
            return new ParsedRowDto(isValid: false, rawRow: $raw, errorCode: 'parseErrorInvalidDate');
        }

        $date = $raw[0];

        $fullName = $data[1] ?? '';
        if ($fullName === '' || !is_string($fullName)) {
            return new ParsedRowDto(isValid: false, rawRow: $raw, errorCode: 'parseErrorStudentNameRequired', date: $date);
        }
        if (str_contains($fullName, ',') || str_contains($fullName, ';') || preg_match('/\bi\b/u', $fullName)) {
            return new ParsedRowDto(isValid: false, rawRow: $raw, errorCode: 'parseErrorMultipleStudentsInCell', date: $date);
        }

        $nameParts = explode(' ', trim($fullName), 2);
        $firstName = $nameParts[0];
        $lastName = $nameParts[1] ?? '';

        if (!isset($data[2]) || !is_string($data[2]) || $data[2] === '') {
            return new ParsedRowDto(isValid: false, rawRow: $raw, errorCode: 'parseErrorLessonStatusMissing', date: $date, firstName: $firstName, lastName: $lastName);
        }

        try {
            $status = $this->mapStatus($data[2]);
        } catch (InvalidArgumentException) {
            return new ParsedRowDto(isValid: false, rawRow: $raw, errorCode: 'parseErrorUnknownLessonStatus', date: $date, firstName: $firstName, lastName: $lastName);
        }

        if (!isset($data[3]) || !is_string($data[3]) || $data[3] === '') {
            return new ParsedRowDto(isValid: false, rawRow: $raw, errorCode: 'parseErrorPaymentStatusMissing', date: $date, firstName: $firstName, lastName: $lastName, status: $status);
        }

        try {
            $paymentStatus = $this->mapPaymentStatus($data[3]);
        } catch (InvalidArgumentException) {
            return new ParsedRowDto(isValid: false, rawRow: $raw, errorCode: 'parseErrorUnknownPaymentStatus', date: $date, firstName: $firstName, lastName: $lastName, status: $status);
        }

        $amount = $data[4] ?? 0;
        if (!is_numeric($amount)) {
            return new ParsedRowDto(isValid: false, rawRow: $raw, errorCode: 'parseErrorAmountNotNumeric', date: $date, firstName: $firstName, lastName: $lastName, status: $status, paymentStatus: $paymentStatus);
        }

        return new ParsedRowDto(
            isValid: true,
            rawRow: $raw,
            date: $date,
            firstName: $firstName,
            lastName: $lastName,
            status: $status,
            paymentStatus: $paymentStatus,
            amountPaid: (float) $amount,
        );
    }

    private function mapStatus(string $param): Status
    {
        return match ($param) {
            'Održan' => Status::Completed,
            'Neodržan' => Status::Cancelled,
            default => throw new InvalidArgumentException('parseErrorUnknownLessonStatus'),
        };
    }

    private function mapPaymentStatus(string $param): PaymentStatus
    {
        return match ($param) {
            'Da' => PaymentStatus::Paid,
            'Ne' => PaymentStatus::Unpaid,
            default => throw new InvalidArgumentException('parseErrorUnknownPaymentStatus'),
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

        throw new InvalidArgumentException('parseErrorInvalidDate');
    }
}
