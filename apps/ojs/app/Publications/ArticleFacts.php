<?php

namespace App\Publications;

use App\Queries\Articles;
use Pkp\Core\Context\PublishedContext;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkDescription;
use Pkp\Core\Publications\WorkFacts;
use Pkp\Core\Publications\WorkMetadata;

/** An article appears in a journal, mostly in an issue. */
final class ArticleFacts implements WorkFacts
{
    public function of(Publication $article): WorkDescription
    {
        $journal = PublishedContext::of($article, $article->submission->context);
        $issue = Articles::issueOf($article);
        $volume = $issue?->shownVolume();

        return new WorkDescription(
            container: $journal->name(),
            volume: $volume === null ? null : (string) $volume,
            number: $issue?->shownNumber(),
            pages: $article->pages ?: null,
            issns: $journal->issns(),
            part: $article->issue,
        );
    }

    /** @return array<string, string> what its section calls its articles, by language, or else that others have reviewed it. Load `section` before */
    public static function types(WorkMetadata $article): array
    {
        $section = $article->work->section;

        return match (true) {
            $section === null => [],
            ! $section->identify_type->isEmpty() => $article->texts($section->identify_type),
            $section->meta_reviewed => [$article->locale => __('metadata.pkp.peerReviewed', locale: $article->locale)],
            default => [],
        };
    }

    public function orcidType(): string
    {
        return 'journal-article';
    }

    public function relations(): array
    {
        return ['submission.context', 'issue.doi'];
    }
}
