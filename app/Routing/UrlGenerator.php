<?php

namespace App\Routing;

use Closure;
use Illuminate\Routing\UrlGenerator as BaseUrlGenerator;

/**
 * Writes the address of a journal's page the way readers see it. The
 * counterpart of the middleware RewriteUrl.
 *
 *   /journal/about  becomes  /journal/fr_CA/about       in a journal with several languages
 *                   or       https://journal.org/about  in a journal with its own address
 */
final class UrlGenerator extends BaseUrlGenerator
{
    private const array NOT_A_JOURNAL = ['', 'api', 'build', 'public', 'up', 'storage'];

    /** @var Closure(): JournalDirectory that of the present request or job, which this object outlives */
    private Closure $journals;

    /** @var Closure(): string */
    private Closure $locale;

    private bool $forAnyLanguage = false;

    private ?string $language = null;

    /**
     * @param  Closure(): JournalDirectory  $journals
     * @param  Closure(): string  $locale
     */
    public function useJournals(Closure $journals, Closure $locale): self
    {
        $this->journals = $journals;
        $this->locale = $locale;

        return $this;
    }

    /**
     * Addresses without a language, for other systems that hand them on: whoever
     * opens one is sent to a language they read.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function forAnyLanguage(Closure $callback): mixed
    {
        $before = $this->forAnyLanguage;
        $this->forAnyLanguage = true;

        try {
            return $callback();
        } finally {
            $this->forAnyLanguage = $before;
        }
    }

    /**
     * Addresses of pages in another language than the present one.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function inLanguage(string $locale, Closure $callback): mixed
    {
        $before = $this->language;
        $this->language = $locale;

        try {
            return $callback();
        } finally {
            $this->language = $before;
        }
    }

    public function format($root, $path, $route = null)
    {
        [$journal, $page] = [...explode('/', trim($path, '/'), 2), ''];
        $locales = in_array($journal, self::NOT_A_JOURNAL, true) ? null : ($this->journals)()->locales($journal);

        if ($locales === null) {
            return parent::format($root, $path, $route);
        }

        $locale = $this->language ?? ($this->locale)();
        $ownAddress = ($this->journals)()->url($journal);

        return parent::format($ownAddress ?? $root, implode('/', array_filter([
            $ownAddress === null ? $journal : '',
            match (true) {
                $this->forAnyLanguage, count($locales) < 2, in_array(explode('/', $page)[0], $locales, true) => '',
                in_array($locale, $locales, true) => $locale,
                default => $locales[0],
            },
            $page,
        ], fn (string $part) => $part !== '')), $route);
    }
}
