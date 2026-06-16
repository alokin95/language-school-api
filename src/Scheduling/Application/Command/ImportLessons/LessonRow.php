<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Command\ImportLessons;

use App\Scheduling\Domain\Enum\PaymentStatus;
use App\Scheduling\Domain\Enum\Status;
use DateTimeImmutable;

final readonly class LessonRow
{
    public function __construct(
        public string $participantName,
        public DateTimeImmutable $date,
        public Status $status,
        public PaymentStatus $paymentStatus,
        public int $amountCents,
    ) {
    }
}
