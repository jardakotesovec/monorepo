<?php

namespace Pkp\Core\Support;

use Closure;
use Illuminate\Contracts\Foundation\Application;

/**
 * The order in which languages are tried when a text is not available in the
 * language that was asked for. The context and the site add their primary
 * locale when they are resolved for a request or a job.
 */
final class LocalePreference
{
    private ?string $contextLocale = null;

    /** @var (Closure(): ?string)|null */
    private ?Closure $siteLocale = null;

    public function __construct(private readonly Application $app) {}

    public function useContextLocale(?string $locale): void
    {
        $this->contextLocale = $locale;
    }

    /** @param Closure(): ?string $locale asked only when no other language helps */
    public function useSiteLocale(Closure $locale): void
    {
        $this->siteLocale = $locale;
    }

    /** @return iterable<string|null> */
    public function order(?string $preferred = null): iterable
    {
        yield $preferred ?? $this->app->getLocale();
        yield $this->contextLocale;
        yield $this->siteLocale ? ($this->siteLocale)() : null;
    }
}
