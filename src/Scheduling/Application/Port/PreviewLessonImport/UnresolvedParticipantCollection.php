<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port\PreviewLessonImport;

class UnresolvedParticipantCollection
{
    /** @var UnresolvedParticipant[] */
    private array $items = [];

    public function add(UnresolvedParticipant $unresolvedParticipant): void
    {
        $this->items[] = $unresolvedParticipant;
    }

    /**
     * @return UnresolvedParticipant[]
     */
    public function all(): array
    {
        return $this->items;
    }
}
