<?php

declare(strict_types=1);

namespace App\Tests\Student\Infrastructure\Projection;

use App\Shared\Domain\Event\DomainEvent;
use App\Student\Domain\Enum\StudentType;
use App\Student\Domain\Event\StudentCreated;
use App\Student\Domain\Event\StudentImported;
use App\Student\Domain\ValueObject\StudentId;
use App\Student\Infrastructure\Projection\StudentProjection;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Ulid;

class StudentProjectionTest extends KernelTestCase
{
    private Connection $connection;
    private StudentProjection $projection;

    protected function setUp(): void
    {
        self::bootKernel();
        DomainEvent::setClock(new FixedClock());

        $this->connection = self::getContainer()->get(Connection::class);
        $this->projection = self::getContainer()->get(StudentProjection::class);

        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();
        self::ensureKernelShutdown();
        parent::tearDown();
    }

    public function testProjectsStudentCreatedEvent(): void
    {
        $id = new Ulid()->toString();

        $this->projection->onStudentCreated(new StudentCreated(
            new StudentId($id),
            'Ana',
            'Marić',
            StudentType::OneOnOne,
            null,
            null,
            null,
        ));

        $row = $this->connection->fetchAssociative(
            'SELECT * FROM student_read_model WHERE id = ?',
            [$id],
        );

        $this->assertNotFalse($row);
        $this->assertSame('Ana', $row['first_name']);
        $this->assertSame('Marić', $row['last_name']);
    }

    public function testProjectsStudentImportedEvent(): void
    {
        $id = new Ulid()->toString();

        $this->projection->onStudentImported(new StudentImported(
            new StudentId($id),
            'Petar',
            'Jović',
        ));

        $row = $this->connection->fetchAssociative(
            'SELECT * FROM student_read_model WHERE id = ?',
            [$id],
        );

        $this->assertNotFalse($row);
        $this->assertSame('Petar', $row['first_name']);
        $this->assertSame('Jović', $row['last_name']);
    }

    public function testProjectsTwoStudentsFromSameImport(): void
    {
        $id1 = new Ulid()->toString();
        $id2 = new Ulid()->toString();

        $this->projection->onStudentImported(new StudentImported(new StudentId($id1), 'Ana', 'Marić'));
        $this->projection->onStudentImported(new StudentImported(new StudentId($id2), 'Petar', 'Jović'));

        $count = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM student_read_model WHERE id IN (?, ?)',
            [$id1, $id2],
        );

        $this->assertSame(2, (int) $count);
    }
}
