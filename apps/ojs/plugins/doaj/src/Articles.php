<?php

namespace Doaj;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\Concerns\QueriesFields;

/** Versions of record of a journal that are online and have a record at DOAJ or can get one. */
final class Articles
{
    use QueriesFields;

    /** What a record tells about an article. */
    public const array RECORD = ['submission.context', 'issue', 'doi', 'termRows', 'contributors.affiliations'];

    public function __construct(private readonly Journal $journal) {}

    /** @return Builder<Publication> */
    public function all(): Builder
    {
        return $this->journal->doi_versioning ? $this->versions() : $this->current();
    }

    /**
     * @param  list<int>  $issueIds  in any if empty
     * @return Builder<Publication> the newest first
     */
    public function matching(?string $search, ?Status $status, array $issueIds): Builder
    {
        $query = $this->all()
            ->when($issueIds, fn (Builder $query) => $query->whereIn('issue_id', $issueIds))
            ->when($status, fn (Builder $query) => $this->withStatus($query, [$status]));

        $this->searchFields($query, ['prefix', 'title', 'subtitle'], $search, fn (Builder $query, string $pattern) => $query
            ->orWhereHas('contributors.settingRows', fn (Builder $rows) => $rows
                ->whereIn('setting_name', ['givenName', 'familyName', 'preferredPublicName', 'organizationName'])
                ->whereLike('setting_value', $pattern)));

        return $query->orderByDesc('publications.date_published')->orderByDesc('publications.publication_id');
    }

    /**
     * @param  Builder<Publication>  $query
     * @param  list<Status>  $statuses
     * @return Builder<Publication>
     */
    public function withStatus(Builder $query, array $statuses): Builder
    {
        $have = fn (Builder $holders) => $holders->where(fn (Builder $holders) => $holders
            ->whereField('doaj_status', $statuses)
            ->when(in_array(Status::NotDeposited, $statuses, true), fn (Builder $holders) => $holders->orWhereDoesntHave('settingRows', fn (Builder $rows) => $rows
                ->where('setting_name', 'doaj::status')->where('setting_value', '!=', ''))));

        return $this->journal->doi_versioning ? $have($query) : $query->whereHas('submission', $have);
    }

    /** The version that DOAJ is told about if this one was changed. Null if none is online. */
    public function standingFor(Publication $version): ?Publication
    {
        return $this->all()
            ->where('publications.submission_id', $version->submission_id)
            ->when($this->journal->doi_versioning, fn (Builder $query) => $query
                ->where('version_stage', $version->version_stage)->where('version_major', $version->version_major))
            ->with('submission')
            ->first();
    }

    /**
     * What has a record at DOAJ and may not be online any more.
     *
     * @return Builder<Publication> of an article the current version
     */
    public function recorded(): Builder
    {
        $hasRecord = fn (Builder $holders) => $holders->whereHas('settingRows', fn (Builder $rows) => $rows->where('setting_name', 'doaj::id')->where('setting_value', '!=', ''));
        $ofJournal = fn (Builder $submissions) => $submissions->where('context_id', $this->journal->id);

        return $this->journal->doi_versioning
            ? $hasRecord(Publication::query()->whereHas('submission', $ofJournal))
            : Publication::query()->whereHas('submission', fn (Builder $submissions) => $hasRecord($ofJournal($submissions))
                ->whereColumn('submissions.current_publication_id', 'publications.publication_id'));
    }

    /** @return Builder<Publication> */
    private function current(): Builder
    {
        return $this->online(fn (Builder $submission) => $submission->whereColumn('submissions.current_publication_id', 'publications.publication_id'));
    }

    /** @return Builder<Publication> the last correction of each major version */
    private function versions(): Builder
    {
        return $this->online()->whereNotExists(Publication::query()->toBase()
            ->from('publications', 'later')
            ->whereColumn('later.submission_id', 'publications.submission_id')
            ->whereColumn('later.version_stage', 'publications.version_stage')
            ->whereColumn('later.version_major', 'publications.version_major')
            ->whereColumn('later.version_minor', '>', 'publications.version_minor')
            ->whereColumn('later.status', 'publications.status'));
    }

    /**
     * @param  (Closure(Builder<Submission>): mixed)|null  $condition
     * @return Builder<Publication>
     */
    private function online(?Closure $condition = null): Builder
    {
        return Publication::query()
            ->where('publications.status', PublicationStatus::Published)
            ->where('publications.version_stage', VersionStage::VersionOfRecord)
            ->whereHas('submission', fn (Builder $submission) => $submission->where('context_id', $this->journal->id)->when($condition, $condition));
    }
}
