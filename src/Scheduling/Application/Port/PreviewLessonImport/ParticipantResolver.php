<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port\PreviewLessonImport;

interface ParticipantResolver
{
    public function bulkResolveByName(
        UnresolvedParticipantCollection $unresolvedParticipantCollection,
    ): ResolvedParticipantCollection;

    public function bulkCheckIds(array $ids): bool;
}
