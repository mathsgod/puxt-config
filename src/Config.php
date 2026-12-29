<?php

declare(strict_types=1);

namespace PUXT;

use ArrayAccess;
use Countable;
use IteratorAggregate;
use RuntimeException;
use Traversable;

/**
 * @implements ArrayAccess<int|string, mixed>
 * @implements IteratorAggregate<int|string, mixed>
 */
class Config implements ArrayAccess, Countable, IteratorAggregate
{
    private array $items = [];

    public function __construct(array $array = [], private bool $allowModifications = false)
    {
        foreach ($array as $key => $value) {
            $this->items[$key] = $this->wrap($value);
        }
    }

    private function wrap(mixed $value): mixed
    {
        if ($value instanceof self) {
            $value = $value->toArray();
        }

        return is_array($value) ? new static($value, $this->allowModifications) : $value;
    }

    public function get(string|int $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->items) ? $this->items[$name] : $default;
    }

    public function __get(string $name): mixed
    {
        return $this->get($name);
    }

    public function __isset(string $name): bool
    {
        return isset($this->items[$name]);
    }

    public function __set(string $name, mixed $value): void
    {
        $this->offsetSet($name, $value);
    }

    public function __unset(string $name): void
    {
        $this->offsetUnset($name);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->items[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->get($offset);
    }

    private function requireWritable(): void
    {
        if ($this->isReadOnly()) {
            throw new RuntimeException('Config is read only');
        }
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->requireWritable();
        if ($offset === null) {
            $this->items[] = $this->wrap($value);
        } else {
            $this->items[$offset] = $this->wrap($value);
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        $this->requireWritable();
        unset($this->items[$offset]);
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function getIterator(): Traversable
    {
        yield from $this->items;
    }

    public function toArray(): array
    {
        return array_map(
            static fn (mixed $value) => $value instanceof self ? $value->toArray() : $value,
            $this->items
        );
    }

    /** Explicit merges are allowed during bootstrap even when direct writes are disabled. */
    public function merge(self|array $merge): static
    {
        foreach ($merge as $key => $value) {
            if (is_int($key) && array_key_exists($key, $this->items)) {
                $this->items[] = $this->wrap($value);
            } elseif (($this->items[$key] ?? null) instanceof self && ($value instanceof self || is_array($value))) {
                $this->items[$key]->merge($value);
            } else {
                $this->items[$key] = $this->wrap($value);
            }
        }

        return $this;
    }

    public function isReadOnly(): bool
    {
        return !$this->allowModifications;
    }

    public function setReadOnly(): void
    {
        $this->allowModifications = false;
        foreach ($this->items as $item) {
            if ($item instanceof self) {
                $item->setReadOnly();
            }
        }
    }

    public function __clone(): void
    {
        foreach ($this->items as $key => $value) {
            if ($value instanceof self) {
                $this->items[$key] = clone $value;
            }
        }
    }
}
