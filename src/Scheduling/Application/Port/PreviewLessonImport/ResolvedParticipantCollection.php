<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port\PreviewLessonImport;

class ResolvedParticipantCollection
{
    /** @var ResolvedParticipant[] */
    private array $items = [];

    public function add(ResolvedParticipant $resolvedParticipant): void
    {
        $this->items[] = $resolvedParticipant;
    }

    /**
     * @return ResolvedParticipant[]
     */
    public function all(): array
    {
        return $this->items;
    }
}
