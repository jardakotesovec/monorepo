<?php

namespace App\Oai;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Oai\OaiFilter;
use Pkp\Core\Oai\OaiIdentifier;
use Pkp\Core\Oai\OaiNames;
use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Oai\OaiSource;

/**
 * The current version of every article, and where versions have DOIs of their
 * own, also the last one of every earlier major version.
 */
final class ArticlesForHarvesters implements OaiSource
{
    /** Before the number of the submission in an identifier. */
    private const string NAME = 'article';

    /** The last change of anything that is in the record. */
    private const string CHANGED = 'greatest(coalesce(publications.last_modified, submissions.last_modified), coalesce(submissions.last_modified, publications.last_modified), coalesce(issues.last_modified, submissions.last_modified, publications.last_modified))';

    public function names(): OaiNames
    {
        return new OaiNames(self::NAME, [DriverSet::SET => DriverSet::NAME]);
    }

    public function live(Collection $journals, OaiFilter $filter): Builder
    {
        return Publication::query()
            ->select('publications.*')->selectRaw(self::CHANGED.' as changed')
            ->with(['submission.context', 'section', 'issue', 'galleys'])
            ->join('submissions', 'submissions.submission_id', 'publications.submission_id')
            ->join('sections', 'sections.section_id', 'publications.section_id')
            ->leftJoin('issues', 'issues.issue_id', 'publications.issue_id')
            ->where('publications.status', PublicationStatus::Published)
            ->where(fn (Builder $versions) => $versions
                ->whereColumn('publications.publication_id', 'submissions.current_publication_id')
                ->orWhere(fn (Builder $earlier) => $this->lastOfMajor($earlier, $journals)))
            ->when($filter->set === DriverSet::SET, fn (Builder $articles) => DriverSet::limit($articles, $journals))
            ->when($filter->identifier, fn (Builder $articles, OaiIdentifier $wanted) => $articles
                ->where('publications.submission_id', $wanted->id)
                ->when(
                    $wanted->stage,
                    fn (Builder $version) => $version
                        ->whereColumn('publications.publication_id', '!=', 'submissions.current_publication_id')
                        ->where('publications.version_stage', $wanted->stage)
                        ->where('publications.version_major', $wanted->major),
                    fn (Builder $current) => $current->whereColumn('publications.publication_id', 'submissions.current_publication_id'),
                ));
    }

    /** @param Publication $article */
    public function record(Model $article): OaiRecord
    {
        return OaiRecord::live(
            $article->submission->current_publication_id === $article->id ? self::current($article->submission_id) : self::version($article),
            $article,
            $article,
            DriverSet::has($article) ? [DriverSet::SET] : [],
        );
    }

    public static function current(int $submissionId): OaiIdentifier
    {
        return new OaiIdentifier(self::NAME, $submissionId);
    }

    /** Of a version that is not the current one. */
    public static function version(Publication $article): OaiIdentifier
    {
        return new OaiIdentifier(self::NAME, $article->submission_id, $article->version_stage, $article->version_major);
    }

    /**
     * @param  Builder<Publication>  $versions
     * @param  Collection<int, Journal>  $journals
     */
    private function lastOfMajor(Builder $versions, Collection $journals): void
    {
        $versions
            ->whereIn('submissions.context_id', $journals->filter(fn (Journal $journal) => $journal->enable_dois && $journal->doi_versioning)->modelKeys())
            ->whereNotNull('publications.version_stage')
            ->whereNotNull('publications.version_major')
            // Neither a later minor version, nor the major version that is the current one.
            ->whereNotExists(fn (QueryBuilder $later) => $later->from('publications as later')
                ->whereColumn('later.submission_id', 'publications.submission_id')
                ->whereColumn('later.version_stage', 'publications.version_stage')
                ->whereColumn('later.version_major', 'publications.version_major')
                ->where('later.status', PublicationStatus::Published)
                ->where(fn (QueryBuilder $same) => $same
                    ->whereColumn('later.version_minor', '>', 'publications.version_minor')
                    ->orWhereColumn('later.publication_id', 'submissions.current_publication_id')));
    }
}
