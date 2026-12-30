<?php

namespace Pkp\Core\References;

use Illuminate\Support\Str;
use Pkp\Core\Support\Html;

/** Finds the DOI of a reference by its text. See https://www.crossref.org/documentation/retrieve-metadata/rest-api. */
final readonly class Crossref
{
    /** Below this the first answer is hardly ever the right one. */
    private const int MIN_SCORE = 100;

    /** @param string|null $email of the context. Whoever says who asks is served better */
    public function doiOf(string $reference, ?string $email): ?string
    {
        $text = Str::squish(Html::text($reference));

        if ($text === '') {
            return null;
        }

        $answer = Service::get('crossref', filled($email) ? 3 : 1, 'https://api.crossref.org/works', array_filter([
            'query.bibliographic' => mb_substr($text, 0, 2000), 'rows' => '1', 'mailto' => $email,
        ]));
        $work = $answer['message']['items'][0] ?? null;

        return is_array($work) && is_string($work['DOI'] ?? null) && $this->isIn($text, $work) ? $work['DOI'] : null;
    }

    /**
     * Better none than a wrong one: the title and all authors have to be in the reference.
     *
     * @param  array<string, mixed>  $work
     */
    private function isIn(string $text, array $work): bool
    {
        $title = $work['title'][0] ?? null;

        if (($work['score'] ?? 0) < self::MIN_SCORE || ! is_string($title) || trim($title) === '') {
            return false;
        }

        $has = fn (mixed $part) => is_string($part) && $part !== '' && Str::contains($text, Str::squish(Html::text($part)), ignoreCase: true);

        return $has($title) && array_all($work['author'] ?? [], fn (array $author) => $has($author['family'] ?? null));
    }
}
