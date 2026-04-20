<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port\PreviewLessonImport;

interface ParticipantResolver
{
    public function bulkResolveByName(
        UnresolvedParticipantCollection $unresolvedParticipantCollection,
    ): ResolvedParticipantCollection;

    /** @param array $ids<int, int> */
    public function bulkCheckIds(array $ids): bool;
}
