<?php

declare(strict_types=1);

namespace App\Package\Domain\Enum;

enum EventType: string
{
    case NewPackageAdded = 'package.new-package-added';
}
