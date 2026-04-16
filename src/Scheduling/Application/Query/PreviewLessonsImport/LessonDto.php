<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Query\PreviewLessonsImport;

use App\Scheduling\Domain\Entity\Enum\PaymentStatus;
use App\Scheduling\Domain\Entity\Enum\Status;

class LessonDto
{
    public function __construct(
        public string $date,
        public string $firstName,
        public string $lastName,
        public Status $status,
        public PaymentStatus $paymentStatus,
        public float $amountPaid,
    ) {
    }
}
