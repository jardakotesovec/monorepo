<?php

namespace Crossref\Ojs\Xml;

use App\Identifiers\KindsOfJournals;
use App\Models\Issue;
use Crossref\Xml\Elements;
use Pkp\Core\Context\PublishedContext;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Xml\XmlBuilder;

/** What records of articles and of issues have alike. */
final readonly class JournalXml
{
    private Elements $elements;

    public function __construct(private Journal $journal, private XmlBuilder $xml)
    {
        $this->elements = new Elements($xml);
    }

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
        $journal = PublishedContext::of($published, $this->journal);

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
            $this->elements->date('publication_date', $issue->date_published, 'online');

            if ($issue->shownVolume()) {
                $this->xml->group('journal_volume', [], fn () => $this->xml->leaf('volume', $issue->shownVolume()));
            }

            $this->xml->leaf('issue', $issue->shownNumber());

            if ($issue->published && $issue->doi !== null) {
                $this->elements->doi($issue->doi, KindsOfJournals::address($issue, $this->journal));
            }
        });
    }
}
