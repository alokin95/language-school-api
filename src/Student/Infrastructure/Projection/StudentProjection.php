<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Projection;

use App\Student\Domain\Event\StudentCreated;
use App\Student\Domain\Event\StudentImported;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

readonly class StudentProjection implements EventSubscriberInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            StudentCreated::class => 'onStudentCreated',
            StudentImported::class => 'onStudentImported',
        ];
    }

    /**
     * @throws Exception
     */
    public function onStudentCreated(StudentCreated $event): void
    {
        $this->writeReadModel($event->id->value, $event->firstName, $event->lastName);
    }

    /**
     * @throws Exception
     */
    public function onStudentImported(StudentImported $event): void
    {
        $this->writeReadModel($event->id->value, $event->firstName, $event->lastName);
    }

    /**
     * @throws Exception
     */
    private function writeReadModel(string $id, string $firstName, ?string $lastName): void
    {
        $this->connection->insert('student_read_model', [
            'id' => $id,
            'first_name' => $firstName,
            'last_name' => $lastName,
        ]);
    }
}
