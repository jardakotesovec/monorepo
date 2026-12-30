<?php

namespace Pkp\Core\Website;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/** The licence of an article. Those of Creative Commons are explained in the language of the reader. */
final readonly class License
{
    /** @var array{string, string}|null e.g. ["by-nc", "4.0"] */
    private ?array $creativeCommons;

    public function __construct(public string $url)
    {
        $this->creativeCommons = preg_match('~^https?://(?:www\.)?creativecommons\.org/(?:licenses|publicdomain)/(by(?:-nc)?(?:-nd|-sa)?|zero)/(\d\.\d)(?:/|$)~i', $url, $parts) === 1
            ? [Str::lower($parts[1]), $parts[2]]
            : null;
    }

    /** E.g. "CC BY-NC 4.0". Null if it is not one of Creative Commons. */
    public function mark(): ?string
    {
        if ($this->creativeCommons === null) {
            return null;
        }

        [$name, $version] = $this->creativeCommons;

        return ($name === 'zero' ? 'CC0' : 'CC '.Str::upper($name))." $version";
    }

    /** The name of its picture, e.g. "by-nc". Null if it is not one of Creative Commons. */
    public function badge(): ?string
    {
        return $this->creativeCommons[0] ?? null;
    }

    /** A sentence with a link, as HTML. Null if there is none for this licence. */
    public function statement(): ?string
    {
        if ($this->creativeCommons === null) {
            return null;
        }

        [$name, $version] = $this->creativeCommons;
        $key = "submission.license.cc.$name{$version[0]}.footer";

        // The messages begin with a picture from another server, which would tell it who reads what.
        return Lang::has($key) ? preg_replace('~^\s*<a\b[^>]*>\s*<img\b[^>]*>\s*</a>(?:\s*<br\s*/?>)?~i', '', __($key)) : null;
    }
}
