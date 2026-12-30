<?php

namespace App\Identifiers;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Identifiers\IdentifiedKinds;
use Pkp\Core\Identifiers\MissingPart;
use Pkp\Core\Identifiers\Pattern;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Galley;

/** Articles, their galleys, files and public reviews, and issues. */
final class KindsOfJournals implements DoiItems, IdentifiedKinds
{
    public const string ISSUE = 'issue';

    public function types(): array
    {
        return [
            IdentifiedKind::WORK => 'publications',
            IdentifiedKind::REPRESENTATION => 'publications.galleys',
            self::ISSUE => null,
            IdentifiedKind::REVIEW => 'citableReviews',
        ];
    }

    public function of(Model $subject): array
    {
        if ($subject instanceof Issue) {
            return [new DoiEntry(self::ISSUE, $subject, __('issue.issue'), null, (bool) $subject->getAttribute('published'))];
        }

        /** @var Publication $article */
        $article = $subject;
        $submission = $article->loadMissing('galleys', 'submission.citableReviews', 'submission.publications')->submission;
        $entries = [new DoiEntry(IdentifiedKind::WORK, $article, __('common.publication'), $article, $article->isPublished(), sameAs: '')];

        foreach ($article->galleys as $galley) {
            $entries[] = new DoiEntry(IdentifiedKind::REPRESENTATION, $galley, (string) $galley->label, $article, $article->isPublished(), sameAs: "$galley->locale $galley->label");
        }

        foreach ($submission->citableReviews as $review) {
            $version = $submission->publications->find($review->reviewRound?->publication_id);

            // Reviews of a version that is not in the list any more belong to the current one.
            if ($version === null ? $article->id === $submission->current_publication_id : $version->is($article)) {
                $entries[] = self::ofReview($review, $version);
            }
        }

        return $entries;
    }

    /** A review is public once the version it is about is. */
    public static function ofReview(ReviewAssignment $review, ?Publication $version): DoiEntry
    {
        return new DoiEntry(IdentifiedKind::REVIEW, $review, __('submission.peerReview.identified', ['identifier' => $review->id]), $version, $version?->isPublished() ?? false);
    }

    public function in(Journal $journal): array
    {
        $articles = $journal->submissions()->getQuery()->select('submissions.submission_id');

        return [
            new IdentifiedKind(IdentifiedKind::WORK, Publication::query()->whereIn('publications.submission_id', $articles), 'publication'),
            new IdentifiedKind(IdentifiedKind::REPRESENTATION, Galley::query()->whereHas('publication', fn (Builder $versions) => $versions->whereIn('publications.submission_id', $articles)), 'galley'),
            new IdentifiedKind(IdentifiedKind::FILE, SubmissionFile::query()->whereIn('submission_files.submission_id', $articles), 'file'),
            new IdentifiedKind(self::ISSUE, $journal->issues()->getQuery(), 'issue'),
            new IdentifiedKind(IdentifiedKind::REVIEW, ReviewAssignment::query()->whereIn('review_assignments.submission_id', $articles), null),
        ];
    }

    /**
     * %j initials of the journal, %v volume, %i number and %Y year of the issue, %a number of the submission, %g of the
     * galley, %f of the file, %p pages, and %x the publisher id.
     */
    public function symbols(Model $item, Journal $journal): array
    {
        $publication = self::versionOf($item)?->loadMissing('issue');
        $issue = $item instanceof Issue ? $item : $publication?->issue;
        // It will be there as soon as the article is in an issue.
        $ofIssue = fn (string $symbol, string $attribute) => $issue === null && $publication !== null
            ? new MissingPart($symbol, 'issue_missing', __('doi.editor.missingIssue'))
            : $issue?->getAttribute($attribute);

        return [
            '%j' => Pattern::initials($journal),
            '%x' => $item instanceof ReviewAssignment ? null : $item->getAttribute('publisher_id'),
            '%v' => $ofIssue('%v', 'volume'),
            '%i' => $ofIssue('%i', 'number'),
            '%Y' => $ofIssue('%Y', 'year'),
            '%a' => $publication?->submission_id,
            '%p' => $publication?->pages,
            '%g' => $item instanceof Galley ? $item->id : null,
            '%f' => $item instanceof SubmissionFile ? $item->id : null,
        ];
    }

    /** Where a DOI of the item leads to, for plugins that register it. */
    public static function address(Model $item, Journal $journal): string
    {
        if ($item instanceof Issue) {
            return url()->forAnyLanguage(fn () => url("$journal->path/issue/view/{$item->urlId()}"));
        }

        /** @var Publication $article */
        $article = self::versionOf($item);

        return match (true) {
            $item instanceof Galley => "{$article->addressForDoi()}/{$item->urlId()}",
            $item instanceof ReviewAssignment => self::addressOfReviews($article, $item),
            default => $article->addressForDoi(),
        };
    }

    /** All public reviews of an article are on one page, which can start with one of them. */
    public static function addressOfReviews(Publication $article, ?ReviewAssignment $review = null): string
    {
        return $article->addressForDoi().'?tab=peer-review-record'.($review === null ? '' : "&reviewId=$review->id");
    }

    private static function versionOf(Model $item): ?Publication
    {
        return $item instanceof ReviewAssignment ? $item->reviewRound?->publication : IdentifiedKind::versionOf($item);
    }
}
