<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonsImport;

use App\Scheduling\Application\Port\PreviewLessonImport\ResolvedParticipant;

final readonly class PreviewRowReadModel
{
    /** @param array<int, mixed> $rawRow */
    public function __construct(
        public bool $isValid,
        public array $rawRow,
        public ?string $date,
        public ?string $firstName,
        public ?string $lastName,
        public ?string $status,
        public ?string $paymentStatus,
        public ?float $amountPaid,
        public ?string $participantId,
        public ?string $errorCode,
    ) {
    }

    public static function fromParsedRow(ParsedRowDto $row, ?ResolvedParticipant $resolved): self
    {
        return new self(
            isValid: $row->isValid,
            rawRow: $row->rawRow,
            date: $row->date,
            firstName: $row->firstName,
            lastName: $row->lastName,
            status: $row->status?->value,
            paymentStatus: $row->paymentStatus?->value,
            amountPaid: $row->amountPaid,
            participantId: $row->isValid ? $resolved?->uuid : null,
            errorCode: $row->errorCode,
        );
    }
}
