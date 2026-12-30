<?php

namespace App\Oai;

use App\Enums\IssueAccess;
use App\Enums\PublicationAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Journals;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;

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
     * The same rule as in has(), for a query.
     *
     * @param  Builder<Publication>  $articles  joined with submissions and issues
     * @param  Journals<int, Journal>  $journals
     */
    public static function limit(Builder $articles, Journals $journals): void
    {
        $byMode = $journals
            ->filter(self::isOpen(...))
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

    /** Whether it is in the set, as long as it is online. */
    public static function has(Publication $article): bool
    {
        $article->loadMissing(['submission.context', 'galleys', 'issue']);
        $journal = $article->submission->context;

        return self::isOpen($journal) && $article->galleys->isNotEmpty() && match ($journal->publishing_mode) {
            PublishingMode::OpenAccess => true,
            PublishingMode::Subscription => PublicationAccess::of($article) === PublicationAccess::Open || ($article->issue?->isOpenAccess() ?? false),
            PublishingMode::None => false,
        };
    }

    private static function isOpen(Journal $journal): bool
    {
        return ! $journal->restrict_site_access && ! $journal->restrict_work_access;
    }
}
