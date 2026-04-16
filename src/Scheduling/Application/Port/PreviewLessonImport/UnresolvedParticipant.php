<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port\PreviewLessonImport;

readonly class UnresolvedParticipant
{
    public function __construct(public string $firstName, public string $lastName)
    {
    }

    public function equals(UnresolvedParticipant $other): bool
    {
        return $this->firstName === $other->firstName && $this->lastName === $other->lastName;
    }
}
