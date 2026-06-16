<?php

declare(strict_types=1);

namespace App\Tests\Student\Infrastructure\Query;

use App\Shared\Domain\Event\DomainEvent;
use App\Student\Application\Query\PreviewStudentsImport\StudentCollection;
use App\Student\Application\Query\PreviewStudentsImport\StudentDto;
use App\Student\Infrastructure\Query\ReadModelExistingStudentsQuery;
use App\Tests\Shared\Infrastructure\Clock\FixedClock;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Ulid;

class ReadModelExistingStudentsQueryTest extends KernelTestCase
{
    private Connection $connection;
    private ReadModelExistingStudentsQuery $query;

    protected function setUp(): void
    {
        self::bootKernel();
        DomainEvent::setClock(new FixedClock());

        $this->connection = self::getContainer()->get(Connection::class);
        $this->query = self::getContainer()->get(ReadModelExistingStudentsQuery::class);

        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();
        self::ensureKernelShutdown();
        parent::tearDown();
    }

    public function testFindsExistingStudentByName(): void
    {
        $this->seedStudent('Ana', 'Marić');

        $collection = StudentCollection::create()->add(new StudentDto('Ana', 'Marić'));
        $result = $this->query->findExistingIn($collection);

        $this->assertTrue($result->contains(new StudentDto('Ana', 'Marić')));
    }

    public function testDoesNotFindNonExistentStudent(): void
    {
        $collection = StudentCollection::create()->add(new StudentDto('Petar', 'Jović'));
        $result = $this->query->findExistingIn($collection);

        $this->assertFalse($result->contains(new StudentDto('Petar', 'Jović')));
    }

    public function testEmptyCollectionReturnsEmptySet(): void
    {
        $result = $this->query->findExistingIn(StudentCollection::create());

        $this->assertFalse($result->contains(new StudentDto('Ana', 'Marić')));
    }

    public function testMatchIsNameCaseInsensitive(): void
    {
        $this->seedStudent('Ana', 'Marić');

        $collection = StudentCollection::create()->add(new StudentDto('ana', 'marić'));
        $result = $this->query->findExistingIn($collection);

        $this->assertTrue($result->contains(new StudentDto('ana', 'marić')));
    }

    public function testOnlyMatchesExactFirstAndLastNameCombination(): void
    {
        $this->seedStudent('Ana', 'Marić');

        $collection = StudentCollection::create()
            ->add(new StudentDto('Ana', 'Jović'))
            ->add(new StudentDto('Petar', 'Marić'));

        $result = $this->query->findExistingIn($collection);

        $this->assertFalse($result->contains(new StudentDto('Ana', 'Jović')));
        $this->assertFalse($result->contains(new StudentDto('Petar', 'Marić')));
    }

    private function seedStudent(string $firstName, string $lastName): void
    {
        $this->connection->insert('student_read_model', [
            'id' => new Ulid()->toString(),
            'first_name' => $firstName,
            'last_name' => $lastName,
        ]);
    }
}
