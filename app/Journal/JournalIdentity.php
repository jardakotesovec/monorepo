<?php

namespace App\Journal;

use App\Events\NotingJournalIdentity;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;

/**
 * How a journal is called when something is published in it. What is published
 * keeps it, so that it is cited in the same way after the journal is renamed.
 */
final class JournalIdentity
{
    /** Set the attributes, without saving. What has an identity from an earlier time keeps it. */
    public function giveTo(Issue|Publication $published, Journal $journal): void
    {
        if (filled($published->journal_primary_locale)) {
            return;
        }

        $published->fill([
            'journal_name' => $journal->name->all(),
            'journal_abbreviation' => $journal->acronym->with($journal->abbreviation->all())->all(),
            'journal_primary_locale' => $journal->primary_locale,
            'publisher' => $journal->publisher_institution,
            'online_issn' => $journal->online_issn,
            'print_issn' => $journal->print_issn,
        ]);
        NotingJournalIdentity::dispatch($published, $journal);
    }
}
