<?php

namespace App\Journal;

use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Support\Localized;

/** The journal as it was called when something was published in it, or as it is now for what has no such identity. */
final readonly class PublishedJournal
{
    private function __construct(
        public Localized $names,
        public ?string $abbreviation,
        public ?string $publisher,
        public ?string $onlineIssn,
        public ?string $printIssn,
        public string $locale,
    ) {}

    public static function of(Issue|Publication $published, Journal $journal): self
    {
        $isStamped = filled($published->journal_primary_locale);
        $locale = $isStamped ? $published->journal_primary_locale : $journal->primary_locale;

        return new self(
            names: $published->journal_name->isEmpty() ? $journal->name : $published->journal_name,
            abbreviation: $published->journal_abbreviation->best($locale) ?? $journal->abbreviation->best($locale) ?? $journal->acronym->best($locale),
            publisher: ($isStamped ? $published->publisher : $journal->publisher_institution) ?: null,
            onlineIssn: ($isStamped ? $published->online_issn : $journal->online_issn) ?: null,
            printIssn: ($isStamped ? $published->print_issn : $journal->print_issn) ?: null,
            locale: $locale,
        );
    }

    public function name(): string
    {
        return (string) $this->names->best($this->locale);
    }

    /** The online one if there are both. */
    public function issn(): ?string
    {
        return $this->onlineIssn ?? $this->printIssn;
    }
}
