<?php

namespace Crossref\Xml;

use App\Dois\DoiAddress;
use App\Journal\PublishedJournal;
use App\Models\Doi;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Xml\XmlBuilder;
use Closure;
use DateTimeInterface;

/** What records of articles and of issues have alike. */
final readonly class JournalXml
{
    public function __construct(private Journal $journal, private XmlBuilder $xml) {}

    /** An issue with a DOI of its own. */
    public function issueRecord(Issue $issue): void
    {
        $this->xml->group('journal', [], function () use ($issue) {
            $this->metadata($issue);
            $this->issue($issue);
        });
    }

    public function metadata(Issue|Publication $published): void
    {
        $journal = PublishedJournal::of($published, $this->journal);

        $this->xml->group('journal_metadata', [], fn () => $this->xml
            ->leaf('full_title', $journal->name())
            ->leaf('abbrev_title', $journal->abbreviation)
            ->leaf('issn', $journal->onlineIssn, ['media_type' => 'electronic'])
            ->leaf('issn', $journal->printIssn, ['media_type' => 'print']));
    }

    /** Crossref wants a date, which an issue has once it is published. */
    public function issue(?Issue $issue): void
    {
        if ($issue?->date_published === null) {
            return;
        }

        $this->xml->group('journal_issue', [], function () use ($issue) {
            $this->date('publication_date', $issue->date_published);

            if ($issue->shownVolume()) {
                $this->xml->group('journal_volume', [], fn () => $this->xml->leaf('volume', $issue->shownVolume()));
            }

            $this->xml->leaf('issue', $issue->shownNumber());

            if ($issue->published && $issue->doi !== null) {
                $this->doi($issue->doi, new DoiAddress($this->journal)->ofIssue($issue));
            }
        });
    }

    public function date(string $element, DateTimeInterface $date, ?string $medium = 'online'): void
    {
        $this->xml->group($element, ['media_type' => $medium], fn () => $this->xml
            ->leaf('month', $date->format('m'))
            ->leaf('day', $date->format('d'))
            ->leaf('year', $date->format('Y')));
    }

    /** @param (Closure(): mixed)|null $collections */
    public function doi(Doi $doi, string $address, ?Closure $collections = null): void
    {
        $this->xml->group('doi_data', [], function () use ($doi, $address, $collections) {
            $this->xml->leaf('doi', $doi->doi)->leaf('resource', $address);

            if ($collections !== null) {
                $collections();
            }
        });
    }
}
