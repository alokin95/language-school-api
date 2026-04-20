<?php

declare(strict_types=1);

namespace App\Package\Domain\Repository;

use App\Package\Domain\ValueObject\PackageId;

interface PackageIdGenerator
{
    public function generateId(): PackageId;
}
