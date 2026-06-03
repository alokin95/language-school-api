<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Infrastructure\Parser;

use App\Scheduling\Application\Query\PreviewLessonsImport\ParsedRowDto;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use App\Scheduling\Infrastructure\Parser\XlsFileParser;
use App\Shared\Infrastructure\SystemClock;
use PHPUnit\Framework\TestCase;

class XlsFileParserTest extends TestCase
{
    private XlsFileParser $parser;

    protected function setUp(): void
    {
        $this->parser = new XlsFileParser(new SystemClock());
    }

    public function testItParsesLessonsAndIsolatesInvalidRows(): void
    {
        $filePath = __DIR__ . '/Fixtures/test_lessons.xlsx';
        $generator = $this->parser->parse($filePath);

        /** @var ParsedRowDto[] $rows */
        $rows = iterator_to_array($generator);

        self::assertCount(563, $rows);

        self::assertTrue($rows[0]->isValid);
        self::assertSame('Nikolina', $rows[0]->lesson->firstName);
        self::assertSame('Gagovic', $rows[0]->lesson->lastName);
        self::assertSame(Status::Completed, $rows[0]->lesson->status);
        self::assertSame(PaymentStatus::Paid, $rows[0]->lesson->paymentStatus);

        self::assertTrue($rows[2]->isValid);
        self::assertSame('Mihailo', $rows[2]->lesson->firstName);
        self::assertSame('Zunic', $rows[2]->lesson->lastName);
        self::assertSame(strtolower(Status::Completed->value), strtolower($rows[2]->lesson->status->value));
        self::assertSame(PaymentStatus::Paid, $rows[2]->lesson->paymentStatus);
    }

    public function testItSupportsXlsxExtension(): void
    {
        $this->assertTrue($this->parser->supports('xlsx'));
        $this->assertTrue($this->parser->supports('XLSX'));

        $this->assertTrue($this->parser->supports('xls'));
        $this->assertFalse($this->parser->supports('csv'));
    }
}
