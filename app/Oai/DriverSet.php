<?php

namespace App\Oai;

use App\Enums\IssueAccess;
use App\Enums\PublicationAccess;
use App\Enums\PublishingMode;
use App\Models\Journal;
use App\Models\Publication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Journals;

/**
 * Articles that everybody can read as a whole, across journals and sections.
 * Search engines for open access such as BASE and OpenAIRE ask for this set.
 */
final class DriverSet
{
    public const string SET = 'driver';

    /** As its guidelines call it. */
    public const string NAME = 'Open Access DRIVERset';

    /**
     * @param  Builder<Publication>  $articles  joined with submissions and issues
     * @param  Journals<int, Journal>  $journals
     */
    public static function limit(Builder $articles, Journals $journals): void
    {
        $byMode = $journals
            ->reject(fn (Journal $journal) => $journal->restrict_site_access || $journal->restrict_article_access)
            ->groupBy(fn (Journal $journal) => $journal->publishing_mode->name)
            ->map(fn (Journals $journals) => $journals->modelKeys());

        $articles->whereHas('galleys')->where(fn (Builder $open) => $open
            ->whereIn('submissions.context_id', $byMode[PublishingMode::OpenAccess->name] ?? [])
            ->orWhere(fn (Builder $single) => $single
                ->whereIn('submissions.context_id', $byMode[PublishingMode::Subscription->name] ?? [])
                ->where(fn (Builder $access) => $access
                    ->where('publications.access_status', PublicationAccess::Open)
                    ->orWhere('issues.access_status', IssueAccess::Open)
                    ->orWhere('issues.open_access_date', '<=', now()))));
    }

    /**
     * @param  list<int>  $ids  of publications
     * @param  Journals<int, Journal>  $journals  they are in
     * @return list<int> those that belong to the set
     */
    public static function among(array $ids, Journals $journals): array
    {
        return $ids === [] ? [] : Publication::query()
            ->join('submissions', 'submissions.submission_id', 'publications.submission_id')
            ->leftJoin('issues', 'issues.issue_id', 'publications.issue_id')
            ->whereKey($ids)
            ->tap(fn (Builder $articles) => self::limit($articles, $journals))
            ->pluck('publications.publication_id')->all();
    }
}
