<?php

declare(strict_types=1);

namespace App\Tests\Package\Domain\ValueObject;

use App\Package\Domain\ValueObject\PackageId;
use PHPUnit\Framework\TestCase;

/**
 * Unit test — tests the PackageId value object in isolation.
 *
 * Unit test: value objects have no dependencies — instantiated directly with primitives.
 * No DB, no kernel. Only identity and string representation are exercised.
 */
class PackageIdTest extends TestCase
{
    public function testEqualsSameValue(): void
    {
        $a = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y');
        $b = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y');

        $this->assertTrue($a->equals($b));
    }

    public function testEqualsDifferentValue(): void
    {
        $a = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y');
        $b = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Z');

        $this->assertFalse($a->equals($b));
    }

    public function testToString(): void
    {
        $id = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y');

        $this->assertSame('01JK3S6V5Z8S9P3Q1B4R7T9W2Y', (string) $id);
    }

    public function testValuePropertyAccessible(): void
    {
        $id = new PackageId('01JK3S6V5Z8S9P3Q1B4R7T9W2Y');

        $this->assertSame('01JK3S6V5Z8S9P3Q1B4R7T9W2Y', $id->value);
    }
}
