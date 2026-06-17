<?php

declare(strict_types=1);

namespace App\Tests\Scheduling\Application\ImportLessons;

use App\Scheduling\Application\Command\ImportLessons\LessonRow;
use App\Scheduling\Application\Command\ImportLessons\LessonRowCollection;
use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

use function count;

final class LessonRowCollectionTest extends TestCase
{
    private function makeRow(string $name = 'Ana Marić', string $date = '2025-01-15'): LessonRow
    {
        return new LessonRow(
            participantName: $name,
            date: new DateTimeImmutable($date),
            status: Status::Held,
            paymentStatus: PaymentStatus::Paid,
            amountCents: 2000,
        );
    }

    public function testEmptyCollectionCountsZero(): void
    {
        $col = LessonRowCollection::fromArray([]);
        self::assertSame(0, count($col));
    }

    public function testCountMatchesItemCount(): void
    {
        $col = LessonRowCollection::fromArray([$this->makeRow(), $this->makeRow(), $this->makeRow()]);
        self::assertSame(3, count($col));
    }

    public function testFromArrayPreservesOrder(): void
    {
        $a = $this->makeRow('Ana', '2025-01-01');
        $b = $this->makeRow('Petar', '2025-02-01');
        $col = LessonRowCollection::fromArray([$a, $b]);

        $items = iterator_to_array($col);
        self::assertSame('Ana', $items[0]->participantName);
        self::assertSame('Petar', $items[1]->participantName);
    }

    public function testIteratorReturnsAllRows(): void
    {
        $rows = [$this->makeRow('A'), $this->makeRow('B'), $this->makeRow('C')];
        $col = LessonRowCollection::fromArray($rows);

        $seen = [];
        foreach ($col as $row) {
            $seen[] = $row->participantName;
        }

        self::assertSame(['A', 'B', 'C'], $seen);
    }

    public function testCollectionIsReusable(): void
    {
        $col = LessonRowCollection::fromArray([$this->makeRow()]);

        $first = iterator_to_array($col);
        $second = iterator_to_array($col);

        self::assertCount(1, $first);
        self::assertCount(1, $second);
    }
}
