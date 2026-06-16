<?php

declare(strict_types=1);

namespace App\Student\Infrastructure\Query;

use App\Student\Application\Query\PreviewStudentsImport\ExistingStudentSet;
use App\Student\Application\Query\PreviewStudentsImport\ExistingStudentsQuery;
use App\Student\Application\Query\PreviewStudentsImport\StudentCollection;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;

use function count;

readonly class ReadModelExistingStudentsQuery implements ExistingStudentsQuery
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @throws Exception
     */
    public function findExistingIn(StudentCollection $students): ExistingStudentSet
    {
        if (count($students->students) === 0) {
            return new ExistingStudentSet([]);
        }

        $firstNames = [];
        $lastNames = [];

        foreach ($students as $student) {
            $firstNames[] = $student->firstName;
            $lastNames[] = $student->lastName;
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT first_name, last_name FROM student_read_model WHERE first_name IN (?) AND last_name IN (?)',
            [$firstNames, $lastNames],
            [ArrayParameterType::STRING, ArrayParameterType::STRING],
        );

        $lowercaseNames = [];
        foreach ($rows as $row) {
            $key = mb_strtolower($row['first_name'] . '|' . $row['last_name']);
            $lowercaseNames[$key] = true;
        }

        return new ExistingStudentSet($lowercaseNames);
    }
}
