<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port\PreviewLessonImport;

class ResolvedParticipantCollection
{
    private array $items = [];

    public function add(ResolvedParticipant $resolvedParticipant): void
    {
        $this->items[] = $resolvedParticipant;
    }

    public function all(): array
    {
        return $this->items;
    }
}
