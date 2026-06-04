<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonsImport;

use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;

final readonly class ParsedRowDto
{
    /** @param array<int, mixed> $rawRow */
    public function __construct(
        public bool $isValid,
        public array $rawRow,
        public ?string $errorCode = null,
        public ?string $date = null,
        public ?string $firstName = null,
        public ?string $lastName = null,
        public ?Status $status = null,
        public ?PaymentStatus $paymentStatus = null,
        public ?float $amountPaid = null,
    ) {
    }
}
