<?php

namespace App\Website;

use App\Models\Issue;
use App\Queries\Articles;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Website\Head;
use Pkp\Core\Website\WorkHead;

/** What the page of an article tells search engines: beside WorkHead, the journal, the issue and the galleys. */
final readonly class ArticleHead
{
    public function __construct(private WorkHead $head) {}

    public function of(WorkPage $article): Head
    {
        $head = $this->head->of($article)->type('article');

        if (! WorkHead::hasMetadata($article)) {
            return $head;
        }

        $publication = $article->publication;
        $metadata = new WorkMetadata($publication);
        $issue = Articles::issueOf($publication);
        [$first, $last] = $publication->pageRange() ?? [$publication->article_number, null];

        $head->meta('citation_journal_title', $metadata->contextName())
            ->meta('citation_journal_abbrev', $metadata->contextAbbreviation())
            ->meta('citation_date', $this->date($publication, $issue))
            ->meta('citation_volume', $issue?->shownVolume())
            ->meta('citation_issue', $issue?->shownNumber())
            ->meta('citation_firstpage', $first)
            ->meta('citation_lastpage', $last)
            ->meta('DC.Date.issued', $issue?->date_published?->toDateString())
            ->meta('DC.Identifier.articleNumber', $publication->article_number)
            ->meta('DC.Source.Issue', $issue?->shownNumber())
            ->meta('DC.Source.Volume', $issue?->shownVolume())
            ->meta('DC.Type', 'Text.Serial.Journal')
            ->meta('DC.Type.articleType', $publication->section?->title->best($article->submission->context->primary_locale));

        foreach (Articles::textsOf($publication) as $galley) {
            match ($galley->mimetype()) {
                'application/pdf' => $head->meta('citation_pdf_url', url()->forAnyLanguage(fn () => $galley->downloadUrl())),
                'text/html' => $head->meta('citation_fulltext_html_url', url()->forAnyLanguage(fn () => $galley->url())),
                default => null,
            };
        }

        return $head;
    }

    /** The day only if it is of the same year as the issue, which is what others cite. */
    private function date(Publication $publication, ?Issue $issue): ?string
    {
        $published = $publication->date_published;

        return match (true) {
            $published !== null && (blank($issue?->year) || (int) $issue->year === $published->year) => $published->format('Y/m/d'),
            filled($issue?->year) => (string) $issue->year,
            default => $issue?->date_published?->format('Y/m/d'),
        };
    }
}
