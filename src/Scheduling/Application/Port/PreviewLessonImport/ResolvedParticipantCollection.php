<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port\PreviewLessonImport;

readonly class ResolvedParticipantCollection
{
    /** @param ResolvedParticipant[] $items */
    public function __construct(private array $items = [])
    {
    }

    public static function create(): self
    {
        return new self();
    }

    public function add(ResolvedParticipant $item): self
    {
        return new self([...$this->items, $item]);
    }

    /** @return ResolvedParticipant[] */
    public function all(): array
    {
        return $this->items;
    }
}
