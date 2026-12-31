<?php

namespace Pkp\Core\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Extensions\Contracts\SearchEngine;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFulltext;
use Pkp\Core\Models\TermRow;
use Pkp\Core\Models\User;
use Pkp\Core\Review\CitableReviews;
use Pkp\Core\Support\SearchPhrase;

/** Searches with the full-text indexes of PostgreSQL and MySQL. */
final class DatabaseEngine implements SearchEngine
{
    private const array COLUMNS = ['title', 'abstract', 'body', 'authors'];

    public function name(): string
    {
        return 'database';
    }

    public function index(SearchDocument $document): void
    {
        DB::transaction(function () use ($document) {
            $this->remove($document->submissionId);

            foreach ($document->texts as $locale => $texts) {
                SubmissionFulltext::query()->insert([
                    'submission_id' => $document->submissionId, 'publication_id' => $document->publicationId, 'locale' => $locale, ...$texts,
                ]);
            }
        });
    }

    public function remove(int $submissionId): void
    {
        SubmissionFulltext::query()->where('submission_id', $submissionId)->delete();
    }

    public function search(SearchQuery $query, int $page, int $perPage): LengthAwarePaginator
    {
        $submissions = $this->visible($query);

        foreach (['title' => $query->title, 'abstract' => $query->abstract, 'body' => $query->body, 'authors' => $query->author] as $column => $text) {
            if (filled($text)) {
                $submissions->whereIn('submissions.submission_id', $this->found([$column], $text));
            }
        }

        if (filled($query->text)) {
            $submissions->whereIn('submissions.submission_id', $this->found(self::COLUMNS, $query->text));
        }

        $this->filter($submissions, $query);
        $total = $submissions->clone()->toBase()->getCountForPagination();
        $ids = $this->sort($submissions, $query)->forPage($page, $perPage)->pluck('submissions.submission_id');

        return new LengthAwarePaginator($ids, $total, $perPage, $page);
    }

    /** @return Builder<Submission> of works that are online. Who may search in one context is not asked here. */
    private function visible(SearchQuery $query): Builder
    {
        return Submission::query()
            ->join('publications', 'publications.publication_id', 'submissions.current_publication_id')
            ->where('publications.status', PublicationStatus::Published)
            ->when($query->context, fn (Builder $submissions) => $submissions->where('submissions.context_id', $query->context->id))
            ->when($query->context === null, fn (Builder $submissions) => $submissions->whereHas('context', fn (Builder $contexts) => $contexts->openToEverybody()));
    }

    /** @param Builder<Submission> $submissions */
    private function filter(Builder $submissions, SearchQuery $query): void
    {
        $submissions
            ->when($query->from, fn (Builder $submissions) => $submissions->where('publications.date_published', '>=', $query->from->toDateString()))
            ->when($query->to, fn (Builder $submissions) => $submissions->where('publications.date_published', '<', $query->to->addDay()->toDateString()))
            ->when($query->sectionIds, fn (Builder $submissions) => $submissions->whereIn('publications.'.Section::keyName(), $query->sectionIds))
            ->when($query->categoryIds, fn (Builder $submissions) => $submissions->whereIn('publications.publication_id', DB::table('publication_categories')
                ->whereIn('category_id', $query->categoryIds)->select('publication_id')))
            ->when($query->keywords, fn (Builder $submissions) => $submissions->whereIn('publications.publication_id', $this->withTerm(VocabularyType::Keywords, $query->keywords)))
            ->when($query->subjects, fn (Builder $submissions) => $submissions->whereIn('publications.publication_id', $this->withTerm(VocabularyType::Subjects, $query->subjects)))
            ->when($query->funders, fn (Builder $submissions) => $submissions->whereHas('funders', fn (Builder $funders) => $funders
                ->where(fn (Builder $funder) => $funder
                    ->whereHas('settingRows', fn (Builder $rows) => $rows->where('setting_name', 'name')->whereIn('setting_value', $query->funders))
                    ->orWhereHas('organization.settingRows', fn (Builder $rows) => $rows->where('setting_name', 'name')->whereIn('setting_value', $query->funders)))))
            // Only of those who agreed to be named.
            ->when($query->reviewers, fn (Builder $submissions) => $submissions->whereIn('submissions.submission_id', CitableReviews::query()
                ->where('review_method', ReviewMethod::Open)
                ->whereHas('reviewer', fn (Builder $reviewer) => $this->withName($reviewer, $query->reviewers))
                ->select('submission_id')));
    }

    /**
     * Every word has to be in one of the names of the person.
     *
     * @param  Builder<User>  $people
     * @param  list<string>  $names
     */
    private function withName(Builder $people, array $names): void
    {
        $people->where(function (Builder $people) use ($names) {
            foreach ($names as $name) {
                $people->orWhere(function (Builder $person) use ($name) {
                    foreach (SearchPhrase::words($name) as $word) {
                        $person->whereHas('settingRows', fn (Builder $rows) => $rows
                            ->whereIn('setting_name', ['givenName', 'familyName', 'preferredPublicName'])
                            ->whereLike('setting_value', SearchPhrase::containing($word)));
                    }
                });
            }
        });
    }

    /** @param list<string> $names */
    private function withTerm(VocabularyType $type, array $names): QueryBuilder
    {
        return TermRow::ofPublications(new Publication()->getMorphClass())->toBase()
            ->reorder()
            ->where('controlled_vocabs.symbolic', $type)
            ->where('controlled_vocab_entry_settings.setting_name', 'name')
            ->whereIn('controlled_vocab_entry_settings.setting_value', $names)
            ->select('controlled_vocabs.assoc_id');
    }

    /**
     * Their ids. Without "distinct" PostgreSQL can take one work after the other and make words of its text, which takes seconds
     * for thousands. With it, it asks the index first.
     *
     * @param  list<string>  $columns
     * @return Builder<SubmissionFulltext>
     */
    private function found(array $columns, string $text): Builder
    {
        return $this->matching($columns, $text)->distinct()->select('submission_id');
    }

    /**
     * @param  list<string>  $columns
     * @return Builder<SubmissionFulltext>
     */
    private function matching(array $columns, string $text): Builder
    {
        $rows = SubmissionFulltext::query();

        if (DB::getDriverName() === 'pgsql') {
            return $rows->whereFullText($columns, $this->forPostgres($text), ['mode' => 'websearch']);
        }

        $words = BooleanQuery::from($text);

        return $words === '' ? $rows->whereRaw('1 = 0') : $rows->whereFullText($columns, $words, ['mode' => 'boolean']);
    }

    /** PostgreSQL finds "sea-level" and "sea.level" only where the text joins the words in the same way. MySQL always has them apart. */
    private function forPostgres(string $text): string
    {
        $apart = preg_replace('/(?<=\p{L})[-.\/](?=\p{L})/u', ' ', $text);
        [$text, $apart] = [$this->withoutOr($text), $this->withoutOr($apart)];

        return $apart === $text || str_contains($text, '"') ? $text : "$text or $apart";
    }

    /** For PostgreSQL "whales or dolphins" asks for one of the two. Readers get what has all words, as for "whales and dolphins". */
    private function withoutOr(string $text): string
    {
        return preg_replace('/"[^"]*(?:"|$)(*SKIP)(*FAIL)|(?<![\p{L}\p{N}_-])or(?![\p{L}\p{N}_-])/iu', ' ', $text);
    }

    /** @param Builder<Submission> $submissions */
    private function sort(Builder $submissions, SearchQuery $query): QueryBuilder
    {
        $direction = str_starts_with($query->sort, '-') ? 'desc' : 'asc';
        $by = ltrim($query->sort, '-');

        if ($by === 'title') {
            $submissions->orderBy(DB::table('publication_settings')
                ->whereColumn('publication_settings.publication_id', 'publications.publication_id')
                ->whereColumn('publication_settings.locale', 'submissions.locale')
                ->where('setting_name', 'title')->selectRaw('min(setting_value)'), $direction);
        } elseif ($by === 'publicationDate') {
            $submissions->orderBy('publications.date_published', $direction);
        } else {
            if (filled($query->text)) {
                $submissions
                    ->leftJoinSub($this->relevance($query->text), 'relevance', 'relevance.submission_id', 'submissions.submission_id')
                    ->orderByDesc('relevance.score');
            }

            $submissions->orderByDesc('publications.date_published');
        }

        return $submissions->toBase()->orderByDesc('submissions.submission_id')->select('submissions.submission_id');
    }

    /** Words in the title or the name of an author say more than those in the text. */
    private function relevance(string $text): QueryBuilder
    {
        $rows = $this->matching(self::COLUMNS, $text)->toBase()->groupBy('submission_id')->select('submission_id');

        if (DB::getDriverName() === 'pgsql') {
            // Not the full text: it would have to be read again for every result.
            $texts = "setweight(to_tsvector('english', authors), 'A') || setweight(to_tsvector('english', title), 'B') || setweight(to_tsvector('english', abstract), 'C')";

            return $rows->selectRaw("max(ts_rank('{0.1, 0.6, 0.8, 1.0}', $texts, websearch_to_tsquery('english', ?))) as score", [$this->forPostgres($text)]);
        }

        $score = fn (string $column) => "match ($column) against (? in boolean mode)";
        $words = BooleanQuery::from($text);

        // The scores of different columns cannot be compared, so only the one of the full text counts as a number.
        return $rows->selectRaw("max(4 * ({$score('authors')} > 0) + 3 * ({$score('title')} > 0) + 2 * ({$score('abstract')} > 0) + {$score('body')} / (1 + {$score('body')})) as score", array_fill(0, 5, $words));
    }
}
