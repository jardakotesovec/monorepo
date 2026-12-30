<?php

namespace Pkp\Core\Support;

use Illuminate\Support\Arr;

/** A field of a form in a page, by its name in HTML, e.g. "institution[name]". */
final readonly class FormField
{
    /** As validation names it: "institution.name". */
    public string $key;

    /** For the attribute, which labels and errors refer to: "institution-name". */
    public string $id;

    public function __construct(string $name)
    {
        $this->key = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
        $this->id = str_replace('.', '-', $this->key);
    }

    /** What was entered before an error, else the value. Several lines may have been split already. */
    public function entered(mixed $value): string
    {
        $entered = old($this->key, $value);

        return is_array($entered)
            ? implode("\n", array_filter(Arr::flatten($entered), is_scalar(...)))
            : (string) $entered;
    }
}
