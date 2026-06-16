<?php

declare(strict_types=1);

namespace App\Scheduling\Application\Port;

use App\Shared\Domain\Collection\StringCollection;

interface ParticipantImportResolver
{
    public function resolveAll(StringCollection $names): ParticipantIdMap;
}
