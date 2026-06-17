<?php

declare(strict_types=1);

namespace App\Shared\Domain\Collection;

use ArrayIterator;
use Countable;
use IteratorAggregate;

use function count;

/** @implements IteratorAggregate<int, string> */
final readonly class StringCollection implements IteratorAggregate, Countable
{
    /** @param string[] $items */
    public function __construct(private array $items = [])
    {
    }

    public static function of(string ...$items): self
    {
        return new self($items);
    }

    /** @param string[] $items */
    public static function fromArray(array $items): self
    {
        return new self($items);
    }

    public function unique(): self
    {
        return new self(array_values(array_unique($this->items)));
    }

    /** @return string[] */
    public function toArray(): array
    {
        return $this->items;
    }

    /** @return ArrayIterator<int, string> */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }
}
