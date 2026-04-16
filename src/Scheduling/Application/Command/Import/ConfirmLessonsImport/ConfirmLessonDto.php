<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Command\Import\ConfirmLessonsImport;

use App\Scheduling\Domain\Entity\Enum\PaymentStatus;
use App\Scheduling\Domain\Entity\Enum\Status;
use DateTimeImmutable;

readonly class ConfirmLessonDto
{
    public function __construct(
        public DateTimeImmutable $date,
        public string $firstName,
        public string $lastname,
        public float $amount,
        public PaymentStatus $paymentStatus,
        public Status $status,
    ) {
    }
}
