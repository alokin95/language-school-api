<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port\PreviewLessonImport;

readonly class ResolvedParticipant
{
    public function __construct(public string $firstName, public string $lastName, public string $uuid)
    {
    }
}
