<?php

namespace Pkp\Core\Mail;

use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Fills {$name} in the text of an email. A placeholder without a value stays
 * visible, and what a value contains is not filled again.
 */
final class Placeholders
{
    /** @var array<string, string|null> */
    private array $html = [];

    /** @param array<string, mixed> $values by name; a closure is called when it is needed */
    public function __construct(private array $values) {}

    /** @param array<string, string> $html what TemplateMail::preview() gives */
    public static function ofHtml(array $html): self
    {
        return new self(array_map(fn (string $value) => new HtmlString($value), $html));
    }

    public function set(string $name, mixed $value): void
    {
        $this->values[$name] = $value;
        unset($this->html[$name]);
    }

    /** @param list<string> $names */
    public function without(array $names): self
    {
        $copy = new self(array_diff_key($this->values, array_flip($names)));
        $copy->html = array_diff_key($this->html, array_flip($names));

        return $copy;
    }

    /** @param string $html a template */
    public function fill(string $html): string
    {
        return preg_replace_callback('/\{\$(\w+)\}/', fn (array $match) => $this->html($match[1]) ?? $match[0], $html);
    }

    /** @return array<string, string> all values as HTML */
    public function all(): array
    {
        $names = array_keys($this->values);

        return array_filter(array_combine($names, array_map($this->html(...), $names)), fn (?string $html) => $html !== null);
    }

    private function html(string $name): ?string
    {
        if (! array_key_exists($name, $this->html)) {
            $value = $this->values[$name] ?? null;
            $value = $value instanceof Closure ? $value() : $value;

            $this->html[$name] = match (true) {
                $value === null => null,
                $value instanceof Htmlable => $value->toHtml(),
                default => e((string) $value),
            };
        }

        return $this->html[$name];
    }
}
