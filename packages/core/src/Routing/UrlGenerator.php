<?php

namespace Pkp\Core\Routing;

use Closure;
use Illuminate\Routing\UrlGenerator as BaseUrlGenerator;

/**
 * Writes the address of a context's page the way readers see it. The
 * counterpart of the middleware RewriteUrl.
 *
 *   /context/about  becomes  /context/fr_CA/about       in a context with several languages
 *                   or       https://context.org/about  in a context with its own address
 */
final class UrlGenerator extends BaseUrlGenerator
{
    private const array NOT_A_JOURNAL = ['', 'api', 'build', 'index', 'public', 'up', 'storage'];

    /** @var Closure(): ContextDirectory that of the present request or job, which this object outlives */
    private Closure $contexts;

    /** @var Closure(): string */
    private Closure $locale;

    private bool $forAnyLanguage = false;

    private ?string $language = null;

    /**
     * @param  Closure(): ContextDirectory  $contexts
     * @param  Closure(): string  $locale
     */
    public function useContexts(Closure $contexts, Closure $locale): self
    {
        $this->contexts = $contexts;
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
        [$context, $page] = [...explode('/', trim($path, '/'), 2), ''];
        $locales = in_array($context, self::NOT_A_JOURNAL, true) ? null : ($this->contexts)()->locales($context);

        if ($locales === null) {
            return parent::format($root, $path, $route);
        }

        $locale = $this->language ?? ($this->locale)();
        $ownAddress = ($this->contexts)()->url($context);

        return parent::format($ownAddress ?? $root, implode('/', array_filter([
            $ownAddress === null ? $context : '',
            match (true) {
                $this->forAnyLanguage, count($locales) < 2, in_array(explode('/', $page)[0], $locales, true) => '',
                in_array($locale, $locales, true) => $locale,
                default => $locales[0],
            },
            $page,
        ], fn (string $part) => $part !== '')), $route);
    }
}
