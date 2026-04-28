<?php

declare(strict_types=1);

namespace App\Tests\Student\Infrastructure\Parser;

use App\Student\Application\Query\PreviewStudentsImport\NameCellParser;
use App\Student\Application\Query\PreviewStudentsImport\StudentDto;
use App\Student\Infrastructure\Parser\XlsStudentParser;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Reader\Exception\ReaderNotOpenedException;
use PHPUnit\Framework\TestCase;

class XlsFileParserTest extends TestCase
{
    private XlsStudentParser $parser;

    protected function setUp(): void
    {
        $this->parser = new XlsStudentParser(new NameCellParser());
    }

    /**
     * @throws IOException
     * @throws ReaderNotOpenedException
     */
    public function testItParsesXlsxFileAndSkipsEmptyRows(): void
    {
        $filePath = __DIR__ . '/Fixtures/test_students.xlsx';

        $generator = $this->parser->parse($filePath);

        $rows = iterator_to_array($generator);

        $this->assertCount(77, $rows);

        $this->assertInstanceOf(StudentDto::class, $rows[0]);
        $this->assertEquals('Pavle', $rows[0]->firstName);
        $this->assertEquals('Terzic', $rows[0]->lastName);

        $this->assertEquals('Barbara', $rows[1]->firstName);
        $this->assertEquals('Vesnic', $rows[1]->lastName);
    }

    public function testItSupportsXlsxExtension(): void
    {
        $this->assertTrue($this->parser->supports('xlsx'));
        $this->assertTrue($this->parser->supports('XLSX'));

        $this->assertTrue($this->parser->supports('xls'));
        $this->assertFalse($this->parser->supports('csv'));
    }
}
