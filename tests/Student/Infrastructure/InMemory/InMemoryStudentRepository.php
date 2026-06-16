<?php

declare(strict_types=1);

namespace App\Tests\Student\Infrastructure\InMemory;

use App\Shared\Domain\Specification\Criteria\CompositeCriteria;
use App\Shared\Domain\Specification\Criteria\Criteria;
use App\Shared\Domain\Specification\Criteria\FieldCriteria;
use App\Shared\Domain\Specification\Criteria\NegationCriteria;
use App\Shared\Domain\Specification\Enum\ComparisonOperator;
use App\Shared\Domain\Specification\Enum\LogicalOperator;
use App\Student\Domain\Entity\Student;
use App\Student\Domain\Repository\StudentIdGenerator;
use App\Student\Domain\Repository\StudentRepository;
use App\Student\Domain\Repository\Students;
use App\Student\Domain\ValueObject\StudentId;
use InvalidArgumentException;
use Symfony\Component\Uid\Ulid;

use function count;
use function in_array;

class InMemoryStudentRepository implements StudentRepository, StudentIdGenerator
{
    /** @var array<string, Student> */
    private array $students = [];

    public function save(Student $student): void
    {
        $this->students[$student->id->value] = $student;
    }

    public function searchBy(?Criteria $criteria = null): Students
    {
        if ($criteria === null) {
            return new Students(array_values($this->students));
        }

        return new Students(array_values(array_filter(
            $this->students,
            fn (Student $student) => $this->evaluate($criteria, $student),
        )));
    }

    public function getNextId(): StudentId
    {
        return new StudentId(new Ulid()->toString());
    }

    public function all(): array
    {
        return array_values($this->students);
    }

    public function countAll(): int
    {
        return count($this->students);
    }

    private function evaluate(Criteria $criteria, Student $student): bool
    {
        return match (true) {
            $criteria instanceof FieldCriteria => $this->evaluateField($criteria, $student),
            $criteria instanceof CompositeCriteria => $this->evaluateComposite($criteria, $student),
            $criteria instanceof NegationCriteria => !$this->evaluate($criteria->inner, $student),
            default => throw new InvalidArgumentException('Unsupported criteria type: ' . $criteria::class),
        };
    }

    private function evaluateField(FieldCriteria $criteria, Student $student): bool
    {
        $actual = match ($criteria->field) {
            'firstName' => $student->firstName,
            'lastName' => $student->lastName,
            default => throw new InvalidArgumentException("Unknown Student field: {$criteria->field}"),
        };

        return match ($criteria->operator) {
            ComparisonOperator::Equals => $actual === $criteria->value,
            ComparisonOperator::NotEquals => $actual !== $criteria->value,
            ComparisonOperator::Like => str_contains($actual, str_replace('%', '', $criteria->value)),
            ComparisonOperator::In => in_array($actual, $criteria->value, strict: true),
            default => throw new InvalidArgumentException('Unsupported operator: ' . $criteria->operator->name),
        };
    }

    private function evaluateComposite(CompositeCriteria $criteria, Student $student): bool
    {
        return match ($criteria->operator) {
            LogicalOperator::And => $this->evaluate($criteria->left, $student) && $this->evaluate($criteria->right, $student),
            LogicalOperator::Or => $this->evaluate($criteria->left, $student) || $this->evaluate($criteria->right, $student),
        };
    }
}
