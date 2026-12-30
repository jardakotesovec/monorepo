<?php

namespace App\Queries;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Support\SearchPhrase;

/** The issues of a journal for a list, with the number of their articles. */
final readonly class IssueList
{
    public function __construct(private Articles $articles) {}

    /**
     * @param  bool|null  $published  back issues, future issues, or both if null
     * @param  array{volume?: int, number?: string, year?: int}  $where
     * @return Builder<Issue>
     */
    public function of(Journal $journal, ?bool $published, array $where = [], ?string $search = null): Builder
    {
        return $journal->issues()->getQuery()
            ->when($published !== null, fn (Builder $query) => $query->where('published', $published))
            ->where($where)
            ->when($search, fn (Builder $query) => $this->search($query, $search))
            ->addSelect(['article_count' => $this->articles->inIssues()
                ->whereColumn('publications.issue_id', 'issues.issue_id')
                ->selectRaw('count(*)')
                ->toBase()])
            ->when(
                $published === false,
                // The next one first. The length puts number 9 before number 10.
                fn (Builder $query) => $query
                    ->orderByRaw('issues.year is null, issues.year')
                    ->orderByRaw('issues.volume is null, issues.volume')
                    ->orderByRaw('issues.number is null, length(issues.number), issues.number')
                    ->orderBy('issue_id'),
                fn (Builder $query) => $query->orderBy('published')->ordered(),
            );
    }

    /**
     * Every word is in the title or is the volume, number or year, so "Vol. 1 No. 2 (2014)" finds the issue.
     *
     * @param  Builder<Issue>  $query
     */
    public static function search(Builder $query, string $search): void
    {
        $labels = array_map(mb_strtolower(...), [__('issue.vol'), __('issue.no')]);

        foreach (preg_split('/[\s():,]+/u', $search, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (in_array(mb_strtolower($word), $labels, true)) {
                continue;
            }

            $query->where(fn (Builder $query) => $query
                ->where('number', $word)
                ->when(ctype_digit($word) && $word <= 32767, fn (Builder $query) => $query->orWhere('volume', (int) $word)->orWhere('year', (int) $word))
                ->orWhereHas('settingRows', fn ($rows) => $rows
                    ->where('setting_name', 'title')
                    ->whereLike('setting_value', SearchPhrase::containing($word))));
        }
    }
}
