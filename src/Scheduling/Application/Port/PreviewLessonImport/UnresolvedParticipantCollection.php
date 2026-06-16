<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port\PreviewLessonImport;

readonly class UnresolvedParticipantCollection
{
    /** @param UnresolvedParticipant[] $items */
    public function __construct(private array $items = [])
    {
    }

    public static function create(): self
    {
        return new self();
    }

    public function add(UnresolvedParticipant $item): self
    {
        return new self([...$this->items, $item]);
    }

    /** @return UnresolvedParticipant[] */
    public function all(): array
    {
        return $this->items;
    }
}
