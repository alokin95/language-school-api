<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Application\PreviewLessonsImport;

use App\Scheduling\Application\Port\PreviewLessonImport\ParticipantResolver;
use App\Scheduling\Application\Port\PreviewLessonImport\ResolvedParticipant;
use App\Scheduling\Application\Port\PreviewLessonImport\ResolvedParticipantCollection;
use App\Scheduling\Application\Port\PreviewLessonImport\UnresolvedParticipantCollection;
use App\Scheduling\Application\Query\PreviewLessonsImport\LessonParser;
use App\Scheduling\Application\Query\PreviewLessonsImport\ParsedRowDto;
use App\Scheduling\Application\Query\PreviewLessonsImport\PreviewLessonsImport;
use App\Scheduling\Application\Query\PreviewLessonsImport\PreviewLessonsImportHandler;
use App\Scheduling\Application\Query\PreviewLessonsImport\PreviewRowReadModel;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use PHPUnit\Framework\TestCase;

final class PreviewLessonsImportHandlerTest extends TestCase
{
    public function testValidRowWithResolvedParticipantYieldsReadModelWithParticipantId(): void
    {
        $handler = new PreviewLessonsImportHandler(
            $this->parserYielding($this->validRow('Ana', 'Markovic')),
            $this->resolverReturning(new ResolvedParticipant('Ana', 'Markovic', 'uuid-123')),
        );

        $results = iterator_to_array($handler(new PreviewLessonsImport('/file.xlsx')), false);

        $this->assertCount(1, $results);
        $this->assertInstanceOf(PreviewRowReadModel::class, $results[0]);
        $this->assertTrue($results[0]->isValid);
        $this->assertSame('uuid-123', $results[0]->participantId);
    }

    public function testMixedBatchResolvesCorrectParticipantsPerRow(): void
    {
        $handler = new PreviewLessonsImportHandler(
            $this->parserYielding(
                $this->validRow('Ana', 'Markovic'),
                $this->invalidRow('Bad date'),
                $this->validRow('Petar', 'Petrovic'),
                $this->validRow('Marko', 'Marković'),
            ),
            $this->resolverReturning(
                new ResolvedParticipant('Ana', 'Markovic', 'uuid-ana'),
                // Petar not in system
                new ResolvedParticipant('Marko', 'Marković', 'uuid-marko'),
            ),
        );

        $results = iterator_to_array($handler(new PreviewLessonsImport('/file.xlsx')), false);

        $this->assertCount(4, $results);

        // invalid row is yielded immediately — appears before buffered valid rows
        $this->assertFalse($results[0]->isValid);
        $this->assertNull($results[0]->participantId);

        // buffered valid rows are yielded together after resolution
        $this->assertSame('uuid-ana', $results[1]->participantId);
        $this->assertNull($results[2]->participantId);   // Petar not in system
        $this->assertSame('uuid-marko', $results[3]->participantId);
    }

    public function testReadModelExposesStatusAndPaymentStatusAsStrings(): void
    {
        $handler = new PreviewLessonsImportHandler(
            $this->parserYielding($this->validRow('Ana', 'Markovic')),
            $this->resolverReturning(),
        );

        $results = iterator_to_array($handler(new PreviewLessonsImport('/file.xlsx')), false);

        $this->assertIsString($results[0]->status);
        $this->assertIsString($results[0]->paymentStatus);
        $this->assertSame('completed', $results[0]->status);
        $this->assertSame('paid', $results[0]->paymentStatus);
    }

    public function testInvalidRowPassesThroughWithErrorMessageAndNoResolution(): void
    {
        $resolver = $this->createMock(ParticipantResolver::class);
        $resolver->expects($this->never())->method('bulkResolveByName');

        $handler = new PreviewLessonsImportHandler(
            $this->parserYielding($this->invalidRow('Missing date')),
            $resolver,
        );

        $results = iterator_to_array($handler(new PreviewLessonsImport('/file.xlsx')), false);

        $this->assertCount(1, $results);
        $this->assertInstanceOf(PreviewRowReadModel::class, $results[0]);
        $this->assertFalse($results[0]->isValid);
        $this->assertSame('Missing date', $results[0]->errorCode);
        $this->assertNull($results[0]->participantId);
    }

    public function testValidRowWithNoMatchYieldsNullParticipantId(): void
    {
        $handler = new PreviewLessonsImportHandler(
            $this->parserYielding($this->validRow('Ana', 'Markovic')),
            $this->resolverReturning(),
        );

        $results = iterator_to_array($handler(new PreviewLessonsImport('/file.xlsx')), false);

        $this->assertCount(1, $results);
        $this->assertTrue($results[0]->isValid);
        $this->assertNull($results[0]->participantId);
    }

    // ─── helpers ─────────────────────────────────────────────────────────────

    private function invalidRow(string $errorCode): ParsedRowDto
    {
        return new ParsedRowDto(
            isValid: false,
            rawRow: ['bad', 'data'],
            errorCode: $errorCode,
        );
    }

    private function validRow(string $firstName, string $lastName): ParsedRowDto
    {
        return new ParsedRowDto(
            isValid: true,
            rawRow: ['01-01-2025', "$firstName $lastName", 'Održan', 'Da', 1500],
            date: '01-01-2025',
            firstName: $firstName,
            lastName: $lastName,
            status: Status::Completed,
            paymentStatus: PaymentStatus::Paid,
            amountPaid: 1500.0,
        );
    }

    private function parserYielding(ParsedRowDto ...$rows): LessonParser
    {
        $stub = $this->createStub(LessonParser::class);
        $stub->method('parse')->willReturnCallback(static function () use ($rows) {
            yield from $rows;
        });

        return $stub;
    }

    private function resolverReturning(ResolvedParticipant ...$resolved): ParticipantResolver
    {
        $collection = new ResolvedParticipantCollection();
        foreach ($resolved as $participant) {
            $collection->add($participant);
        }

        $stub = $this->createStub(ParticipantResolver::class);
        $stub->method('bulkResolveByName')->willReturn($collection);

        return $stub;
    }
}
