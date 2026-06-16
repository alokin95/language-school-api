<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Infrastructure\Parser;

use App\Scheduling\Infrastructure\Parser\XlsFileParser;
use App\Shared\Infrastructure\SystemClock;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use PHPUnit\Framework\TestCase;

class XlsFileParserValidationTest extends TestCase
{
    private XlsFileParser $parser;
    private string $tmpFile;

    protected function setUp(): void
    {
        $this->parser = new XlsFileParser(new SystemClock());
        $this->tmpFile = tempnam(sys_get_temp_dir(), 'parser_test_') . '.xlsx';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tmpFile)) {
            unlink($this->tmpFile);
        }
    }

    /**
     * @param array<int, mixed> $dataRow
     */
    private function writeXlsx(array $dataRow): void
    {
        $writer = new Writer();
        $writer->openToFile($this->tmpFile);
        // header row
        $writer->addRow(Row::fromValues(['Data', 'Student', 'Status', 'Paid', 'Amount']));
        $writer->addRow(Row::fromValues($dataRow));
        $writer->close();
    }

    private function parseFirstRow(): \App\Scheduling\Application\Query\PreviewLessonsImport\ParsedRowDto
    {
        $rows = iterator_to_array($this->parser->parse($this->tmpFile), false);

        return $rows[0];
    }

    public function testCommaInNameIsInvalid(): void
    {
        $this->writeXlsx(['2024-01-15', 'Ivan, Jelena Matic', 'Održan', 'Da', 3000]);
        $row = $this->parseFirstRow();

        self::assertFalse($row->isValid);
        self::assertSame('parseErrorMultipleStudentsInCell', $row->errorCode);
    }

    public function testSemicolonInNameIsInvalid(): void
    {
        $this->writeXlsx(['2024-01-15', 'Ivan; Jelena', 'Održan', 'Da', 3000]);
        $row = $this->parseFirstRow();

        self::assertFalse($row->isValid);
        self::assertSame('parseErrorMultipleStudentsInCell', $row->errorCode);
    }

    public function testAndWordBetweenNamesIsInvalid(): void
    {
        $this->writeXlsx(['2024-01-15', 'Aleksa i Jelena', 'Održan', 'Da', 3000]);
        $row = $this->parseFirstRow();

        self::assertFalse($row->isValid);
        self::assertSame('parseErrorMultipleStudentsInCell', $row->errorCode);
    }

    public function testNameWithIInsideWordIsValid(): void
    {
        $this->writeXlsx(['2024-01-15', 'Ivanovic Miriam', 'Održan', 'Da', 3000]);
        $row = $this->parseFirstRow();

        self::assertTrue($row->isValid);
        self::assertSame('Ivanovic', $row->firstName);
        self::assertSame('Miriam', $row->lastName);
    }

    public function testEmptyNameIsInvalid(): void
    {
        $this->writeXlsx(['2024-01-15', '', 'Održan', 'Da', 3000]);
        $row = $this->parseFirstRow();

        self::assertFalse($row->isValid);
        self::assertSame('parseErrorStudentNameRequired', $row->errorCode);
    }

    public function testSingleWordNameWithNoLastNameIsInvalid(): void
    {
        $this->writeXlsx(['2024-01-15', 'Nikola', 'Održan', 'Da', 3000]);
        $row = $this->parseFirstRow();

        self::assertFalse($row->isValid);
        self::assertSame('parseErrorLastNameRequired', $row->errorCode);
    }

    public function testMissingLessonStatusIsInvalid(): void
    {
        $this->writeXlsx(['2024-01-15', 'Ana Petrovic', '', 'Da', 3000]);
        $row = $this->parseFirstRow();

        self::assertFalse($row->isValid);
        self::assertSame('parseErrorLessonStatusMissing', $row->errorCode);
    }

    public function testMissingPaymentStatusIsInvalid(): void
    {
        $this->writeXlsx(['2024-01-15', 'Ana Petrovic', 'Održan', '', 3000]);
        $row = $this->parseFirstRow();

        self::assertFalse($row->isValid);
        self::assertSame('parseErrorPaymentStatusMissing', $row->errorCode);
    }

    public function testUnknownLessonStatusIsInvalid(): void
    {
        $this->writeXlsx(['2024-01-15', 'Ana Petrovic', 'Ostalo', 'Da', 3000]);
        $row = $this->parseFirstRow();

        self::assertFalse($row->isValid);
        self::assertSame('parseErrorUnknownLessonStatus', $row->errorCode);
    }

    public function testUnknownPaymentStatusIsInvalid(): void
    {
        $this->writeXlsx(['2024-01-15', 'Ana Petrovic', 'Održan', 'Mozda', 3000]);
        $row = $this->parseFirstRow();

        self::assertFalse($row->isValid);
        self::assertSame('parseErrorUnknownPaymentStatus', $row->errorCode);
    }

    public function testNonNumericAmountIsInvalid(): void
    {
        $this->writeXlsx(['2024-01-15', 'Ana Petrovic', 'Održan', 'Da', 'abc']);
        $row = $this->parseFirstRow();

        self::assertFalse($row->isValid);
        self::assertSame('parseErrorAmountNotNumeric', $row->errorCode);
    }
}
