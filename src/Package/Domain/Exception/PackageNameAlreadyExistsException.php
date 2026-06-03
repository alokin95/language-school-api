<?php

declare(strict_types=1);

namespace App\Package\Domain\Exception;

use App\Shared\Domain\Exception\DomainException;

final class PackageNameAlreadyExistsException extends DomainException
{
    public function __construct(string $name)
    {
        parent::__construct('package.name_already_exists', ['name' => $name]);
    }
}
