<?php

namespace Pkp\Core\ImportExport\Xml;

/** An element of an XML file with all that is in it. Names are without their prefixes. */
final class Element
{
    /** @var list<Element> */
    public array $children = [];

    /** All text directly in it. */
    public string $text = '';

    /** Path of the decoded contents, for an element with large contents. Null for others, and if they cannot be decoded. */
    public ?string $file = null;

    /** @var array<string, string> what XmlBuilder::instruction() wrote directly in it, by name */
    public array $notes = [];

    /** @param array<string, string> $attributes */
    public function __construct(
        public readonly string $name,
        public readonly array $attributes,
        public readonly int $line,
    ) {}

    /** The attribute without spaces around it, null if there is none or it is empty. */
    public function attribute(string $name): ?string
    {
        $value = trim($this->attributes[$name] ?? '');

        return $value === '' ? null : $value;
    }

    public function child(string $name): ?self
    {
        return array_find($this->children, fn (self $child) => $child->name === $name);
    }

    /** @return list<self> */
    public function all(string $name): array
    {
        return array_values(array_filter($this->children, fn (self $child) => $child->name === $name));
    }

    /**
     * Those within an element that only holds them together, e.g. allIn('authors', 'author').
     *
     * @return list<self>
     */
    public function allIn(string $list, string $name): array
    {
        return array_merge(...array_map(fn (self $child) => $child->all($name), $this->all($list)));
    }

    /** Its text without spaces around it, null if there is none. */
    public function value(): ?string
    {
        $value = trim($this->text);

        return $value === '' ? null : $value;
    }

    /** The text of a child. */
    public function text(string $name): ?string
    {
        return $this->child($name)?->value();
    }

    /**
     * The texts of all children with this name.
     *
     * @param  string  $default  the language of those that name none
     * @return array<string, string> by language
     */
    public function localized(string $name, string $default): array
    {
        $texts = [];

        foreach ($this->all($name) as $child) {
            if (($value = $child->value()) !== null) {
                $texts[$child->attribute('locale') ?? $default] ??= $value;
            }
        }

        return $texts;
    }

    /** Delete the files of what was read. */
    public function discard(): void
    {
        if ($this->file !== null && is_file($this->file)) {
            unlink($this->file);
        }

        foreach ($this->children as $child) {
            $child->discard();
        }
    }
}
