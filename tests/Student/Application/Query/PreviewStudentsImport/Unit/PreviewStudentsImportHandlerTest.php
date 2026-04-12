<?php

declare(strict_types=1);

namespace App\Tests\Student\Application\Query\PreviewStudentsImport\Unit;

use App\Student\Application\Query\PreviewStudentsImport\FileParser;
use App\Student\Application\Query\PreviewStudentsImport\PreviewStudentsImport;
use App\Student\Application\Query\PreviewStudentsImport\PreviewStudentsImportHandler;
use App\Student\Application\Query\PreviewStudentsImport\StudentDto;
use Generator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PreviewStudentsImportHandlerTest extends TestCase
{
    public function test_it_parses_file_and_yields_students(): void
    {
        /** @var FileParser&MockObject $parser */
        $parser = $this->createMock(FileParser::class);

        $handler = new PreviewStudentsImportHandler($parser);
        $query = new PreviewStudentsImport('students.xlsx');

        $parser->expects(self::once())
            ->method('parse')
            ->with('students.xlsx')
            ->willReturn((function (): Generator {
                yield new StudentDto('Nikola', 'Mitrovic');
                yield new StudentDto('Katarina', 'Tomovic');
            })());

        $generator = $handler->handle($query);
        $students = iterator_to_array($generator);

        self::assertCount(2, $students);
        self::assertSame('Nikola', $students[0]->firstName);
        self::assertSame('Katarina', $students[1]->firstName);
    }
}
