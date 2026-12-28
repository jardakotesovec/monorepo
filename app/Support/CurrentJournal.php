<?php

namespace App\Support;

use App\Models\Journal;
use Closure;
use Illuminate\Support\Facades\Context;

/**
 * The journal the running code works for, or none on pages of the site.
 *
 * Set by the route in a request. Queued jobs get the journal that was current
 * when they were dispatched, so plugins and languages work there as well.
 * Console commands that go through several journals use run().
 */
final class CurrentJournal
{
    private const string CONTEXT_KEY = 'journal_id';

    private ?Journal $journal = null;

    public function __construct(private readonly LocalePreference $locales) {}

    public function set(?Journal $journal): void
    {
        $this->journal = $journal;
        $this->locales->useJournalLocale($journal?->primary_locale);

        $journal
            ? Context::add(self::CONTEXT_KEY, $journal->id)
            : Context::forget(self::CONTEXT_KEY);
    }

    public function get(): ?Journal
    {
        if ($this->journal === null && ($id = Context::get(self::CONTEXT_KEY))) {
            $this->set(Journal::find($id));
        }

        return $this->journal;
    }

    public function id(): ?int
    {
        return $this->journal->id ?? Context::get(self::CONTEXT_KEY);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(?Journal $journal, Closure $callback): mixed
    {
        $previous = $this->get();
        $this->set($journal);

        try {
            return $callback();
        } finally {
            $this->set($previous);
        }
    }
}
