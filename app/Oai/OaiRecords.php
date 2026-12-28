<?php

namespace App\Oai;

use App\Enums\PublicationStatus;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Section;
use App\Models\Tombstone;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Journals;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

/**
 * The articles as records for harvesters: the current version of each, and
 * where versions have DOIs of their own, also the last one of every earlier
 * major version. After them come those that are not online any more.
 *
 * They are listed in the order of their ids. So a page never misses a record
 * because another one was published or changed in the meantime.
 */
final class OaiRecords
{
    /** The last change of anything that is in the record. */
    private const string CHANGED = 'greatest(coalesce(publications.last_modified, submissions.last_modified), coalesce(submissions.last_modified, publications.last_modified), coalesce(issues.last_modified, submissions.last_modified, publications.last_modified))';

    /** @var Journals<int, Journal>|null */
    private ?Journals $journals = null;

    /** @param Journal|null $only the address asked is the one of this journal */
    public function __construct(private readonly ?Journal $only = null) {}

    /** @return Journals<int, Journal> those that let others harvest their articles, by id */
    public function journals(): Journals
    {
        return $this->journals ??= ($this->only ? new Journals([$this->only]) : Journal::query()->where('enabled', 1)->orderBy('seq')->orderBy('journal_id')->get())
            ->filter(fn (Journal $journal) => $journal->enabled && $journal->enable_oai)
            ->keyBy('journal_id');
    }

    /**
     * @param  array{0: 'live'|'deleted', 1: int}|null  $after  kind and key of the last record of the page before
     * @param  list<string>  $relations
     * @return Collection<int, OaiRecord>
     */
    public function page(OaiFilter $filter, ?array $after, int $size, array $relations = []): Collection
    {
        [$kind, $key] = $after ?? ['live', 0];
        $live = $kind === 'live'
            ? $this->read($this->live($filter)->where('publications.publication_id', '>', $key)->orderBy('publications.publication_id')->limit($size), $relations)
            : collect();

        if ($live->count() === $size) {
            return $live;
        }

        return $live->concat($this->deleted($filter)
            ->where('tombstone_id', '>', $kind === 'deleted' ? $key : 0)
            ->orderBy('tombstone_id')->limit($size - $live->count())->with('settingRows')->get()
            ->map(OaiRecord::deleted(...)));
    }

    public function count(OaiFilter $filter): int
    {
        return $this->live($filter)->count() + $this->deleted($filter)->count();
    }

    /** @param list<string> $relations */
    public function find(string $identifier, array $relations = []): ?OaiRecord
    {
        $wanted = OaiIdentifier::parse($identifier);

        if ($wanted === null) {
            return null;
        }

        $live = $this->live(new OaiFilter)
            ->where('publications.submission_id', $wanted->submissionId)
            ->when(
                $wanted->stage,
                fn (Builder $articles) => $articles
                    ->whereColumn('publications.publication_id', '!=', 'submissions.current_publication_id')
                    ->where('publications.version_stage', $wanted->stage)
                    ->where('publications.version_major', $wanted->major),
                fn (Builder $articles) => $articles->whereColumn('publications.publication_id', 'submissions.current_publication_id'),
            );

        if ($record = $this->read($live, $relations)->first()) {
            return $record;
        }

        $tombstone = $this->deleted(new OaiFilter)
            ->where('data_object_id', $wanted->submissionId)
            ->where('oai_identifier', $identifier)
            ->first();

        return $tombstone ? OaiRecord::deleted($tombstone) : null;
    }

    /** Nothing has changed before. */
    public function earliest(): CarbonImmutable
    {
        $times = array_filter([
            $this->live(new OaiFilter)->toBase()->selectRaw('min('.self::CHANGED.') as changed')->value('changed'),
            $this->deleted(new OaiFilter)->toBase()->min('date_deleted'),
        ]);

        return $times === [] ? CarbonImmutable::now() : CarbonImmutable::parse(min($times));
    }

    /** @return Builder<Publication> */
    private function live(OaiFilter $filter): Builder
    {
        $journals = $this->journals();

        return Publication::query()
            ->join('submissions', 'submissions.submission_id', 'publications.submission_id')
            ->join('sections', 'sections.section_id', 'publications.section_id')
            ->leftJoin('issues', 'issues.issue_id', 'publications.issue_id')
            ->where('publications.status', PublicationStatus::Published)
            ->whereIn('submissions.context_id', $journals->modelKeys())
            ->where(fn (Builder $versions) => $versions
                ->whereColumn('publications.publication_id', 'submissions.current_publication_id')
                ->orWhere(fn (Builder $earlier) => $earlier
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
                            ->orWhereColumn('later.publication_id', 'submissions.current_publication_id')))))
            ->when($filter->from, fn (Builder $articles) => $articles->whereRaw(self::CHANGED.' >= ?', [$this->toDatabase($filter->from)]))
            ->when($filter->before, fn (Builder $articles) => $articles->whereRaw(self::CHANGED.' < ?', [$this->toDatabase($filter->before)]))
            ->when($filter->set, fn (Builder $articles) => $this->inSet($articles, $filter->set));
    }

    /** @return Builder<Tombstone> */
    private function deleted(OaiFilter $filter): Builder
    {
        return Tombstone::query()
            ->when($this->only, fn (Builder $tombstones) => $tombstones->inSet($this->only))
            ->when($filter->from, fn (Builder $tombstones) => $tombstones->where('date_deleted', '>=', $this->toDatabase($filter->from)))
            ->when($filter->before, fn (Builder $tombstones) => $tombstones->where('date_deleted', '<', $this->toDatabase($filter->before)))
            // As it was called then.
            ->when($filter->set, fn (Builder $tombstones) => $tombstones->where(fn (Builder $set) => $set
                ->where('set_spec', $filter->set)
                ->orWhereRaw("set_spec like ? escape '!'", [str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filter->set).':%'])
                ->when($filter->set === DriverSet::SET, fn (Builder $set) => $set
                    ->orWhereHas('settingRows', fn (Builder $rows) => $rows->where('setting_name', 'driver')->where('setting_value', '1')))));
    }

    /** @param Builder<Publication> $articles */
    private function inSet(Builder $articles, string $set): void
    {
        if ($set === DriverSet::SET) {
            DriverSet::limit($articles, $this->journals());

            return;
        }

        $path = explode(':', $set)[0];
        $journal = $this->journals()->first(fn (Journal $journal) => $journal->path === $path);

        if ($journal === null) {
            $articles->whereRaw('1 = 0');
        } elseif ($set === $path) {
            $articles->where('submissions.context_id', $journal->id);
        } else {
            // Sections can have the same abbreviation.
            $articles->whereIn('publications.section_id', Section::query()->where('journal_id', $journal->id)->get()
                ->filter(fn (Section $section) => OaiSets::of($journal, $section) === $set)->modelKeys());
        }
    }

    /**
     * @param  Builder<Publication>  $articles
     * @param  list<string>  $relations
     * @return Collection<int, OaiRecord>
     */
    private function read(Builder $articles, array $relations): Collection
    {
        $found = $articles
            ->select('publications.*')->selectRaw(self::CHANGED.' as changed')
            ->with(['submission', 'section', ...$relations])->get()
            ->each(fn (Publication $article) => $article->submission->setRelation('journal', $this->journals()[$article->submission->context_id]));
        $open = DriverSet::among($found->modelKeys(), $this->journals());

        return $found->toBase()->map(fn (Publication $article) => OaiRecord::live($article, isOpen: in_array($article->id, $open, true)));
    }

    private function toDatabase(CarbonImmutable $time): string
    {
        return $time->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }
}
