<?php

namespace Pkp\Core\Support;

use Closure;
use Illuminate\Support\Facades\Context as LogContext;
use Pkp\Core\Models\Context;

/**
 * The context the running code works for, or none on pages of the site.
 *
 * Set by the route in a request. Queued jobs get the context that was current
 * when they were dispatched, so plugins and languages work there as well.
 * Console commands that go through several contexts use run().
 */
final class CurrentContext
{
    private const string CONTEXT_KEY = 'context_id';

    private ?Context $context = null;

    public function __construct(private readonly LocalePreference $locales) {}

    public function set(?Context $context): void
    {
        $this->context = $context;
        $this->locales->useContextLocale($context?->primary_locale);

        $context
            ? LogContext::add(self::CONTEXT_KEY, $context->id)
            : LogContext::forget(self::CONTEXT_KEY);
    }

    public function get(): ?Context
    {
        if ($this->context === null && ($id = LogContext::get(self::CONTEXT_KEY))) {
            $this->set(Context::find($id));
        }

        return $this->context;
    }

    public function id(): ?int
    {
        return $this->context->id ?? LogContext::get(self::CONTEXT_KEY);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(?Context $context, Closure $callback): mixed
    {
        $previous = $this->get();
        $this->set($context);

        try {
            return $callback();
        } finally {
            $this->set($previous);
        }
    }
}
