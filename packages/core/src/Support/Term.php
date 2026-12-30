<?php

namespace Pkp\Core\Support;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/** A keyword, subject, discipline or agency, possibly taken from a published vocabulary. */
final readonly class Term implements JsonSerializable, Stringable
{
    public ?string $source;

    /** Of the term in its source. Means nothing without the source. */
    public ?string $identifier;

    /** @param string|null $source the vocabulary the term is from */
    public function __construct(public string $name, ?string $source = null, ?string $identifier = null)
    {
        $this->source = $source === '' ? null : $source;
        $this->identifier = $this->source === null || $identifier === '' ? null : $identifier;
    }

    /** @param self|string|array{name?: string, source?: string|null, identifier?: string|null} $term */
    public static function from(self|string|array $term): self
    {
        return match (true) {
            $term instanceof self => $term,
            is_string($term) => new self(trim($term)),
            isset($term['name']) => new self(trim($term['name']), $term['source'] ?? null, $term['identifier'] ?? null),
            default => throw new InvalidArgumentException('A term needs a name.'),
        };
    }

    /** @return array{name?: string, source: string|null, identifier: string|null} */
    public function jsonSerialize(): array
    {
        return ['name' => $this->name, 'source' => $this->source, 'identifier' => $this->identifier];
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
