<?php

namespace Pkp\Core\Support;

use ArrayAccess;
use ArrayIterator;
use Countable;
use IteratorAggregate;
use JsonSerializable;
use LogicException;
use Stringable;
use Traversable;

/**
 * A value in several languages, e.g. the title of a publication.
 *
 * In a string context it gives the best value for the current reader, so
 * `{{ $publication->title }}` works in a template. Immutable.
 *
 * @implements ArrayAccess<string, mixed>
 * @implements IteratorAggregate<string, mixed>
 */
final readonly class Localized implements ArrayAccess, Countable, IteratorAggregate, JsonSerializable, Stringable
{
    /** @param array<string, mixed> $values keyed by locale */
    public function __construct(private array $values = []) {}

    /** The value in exactly this locale. */
    public function in(string $locale): mixed
    {
        return $this->values[$locale] ?? null;
    }

    /** The first filled value: the given locale, the fallback locales, then any. */
    public function best(?string $locale = null): mixed
    {
        $locale = $this->bestLocale($locale);

        return $locale === null ? null : $this->values[$locale];
    }

    /** The locale that best() takes its value from, e.g. for a lang attribute. */
    public function bestLocale(?string $locale = null): ?string
    {
        $filled = array_keys(array_filter($this->values, filled(...)));

        if (count($filled) > 1) {
            foreach (app(LocalePreference::class)->order($locale) as $candidate) {
                if (in_array($candidate, $filled, true)) {
                    return $candidate;
                }
            }
        }

        return $filled[0] ?? null;
    }

    /** A copy with these locales replaced. A null value removes the locale. */
    public function with(array $values): self
    {
        return new self(array_filter([...$this->values, ...$values], fn ($value) => $value !== null));
    }

    public function map(callable $callback): self
    {
        return new self(array_map($callback, $this->values));
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->values;
    }

    public function isEmpty(): bool
    {
        return $this->bestLocale() === null;
    }

    public function __toString(): string
    {
        $value = $this->best();

        return is_array($value) ? implode(', ', $value) : (string) $value;
    }

    /** An empty map must stay an object in JSON. */
    public function jsonSerialize(): object
    {
        return (object) $this->values;
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->values);
    }

    public function count(): int
    {
        return count($this->values);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->values[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->in($offset);
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException('Localized values are immutable. Use with() and assign the result.');
    }

    public function offsetUnset(mixed $offset): void
    {
        $this->offsetSet($offset, null);
    }
}
