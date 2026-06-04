<?php

declare(strict_types=1);

namespace App\Student\Application\Query\PreviewStudentsImport;

use App\Shared\Application\Query\QueryHandlerInterface;
use Generator;

use function count;

readonly class PreviewStudentsImportHandler implements QueryHandlerInterface
{
    public function __construct(
        private StudentParser $studentParser,
        private ExistingStudentsQuery $existingStudentsQuery,
    ) {
    }

    /**
     * @return Generator<EnrichedStudentPreviewDto>
     */
    public function __invoke(PreviewStudentsImport $command): Generator
    {
        $chunkSize = 200;
        $buffer = StudentCollection::create();

        foreach ($this->studentParser->parse($command->file) as $student) {
            $buffer = $buffer->add($student);

            if (count($buffer->students) >= $chunkSize) {
                yield from $this->flushBuffer($buffer);
                $buffer = StudentCollection::create();
            }
        }

        if (count($buffer->students) > 0) {
            yield from $this->flushBuffer($buffer);
        }
    }

    /**
     * @return Generator<EnrichedStudentPreviewDto>
     */
    private function flushBuffer(StudentCollection $buffer): Generator
    {
        $existingSet = $this->existingStudentsQuery->findExistingIn($buffer);

        foreach ($buffer as $student) {
            yield new EnrichedStudentPreviewDto(
                firstName: $student->firstName,
                lastName: $student->lastName,
                alreadyExists: $existingSet->contains($student),
            );
        }
    }
}
