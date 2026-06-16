<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port;

final class ParticipantIdMap
{
    private array $map = [];

    public function set(string $name, string $id): void
    {
        $this->map[$name] = $id;
    }

    public function resolveId(string $name): ?string
    {
        return $this->map[$name] ?? null;
    }
}
