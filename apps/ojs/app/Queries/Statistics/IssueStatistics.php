<?php

namespace App\Queries\Statistics;

use App\Models\Issue;
use App\Models\IssueMetric;
use App\Queries\IssueList;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Usage\Period;

/** How often tables of contents and files of whole issues were opened. */
final readonly class IssueStatistics
{
    /** @param list<int> $issueIds all if empty */
    public function __construct(private Journal $journal, private array $issueIds = [], private ?string $search = null) {}

    public function earliestDay(): ?string
    {
        return Issue::query()->published()->toBase()->where('journal_id', $this->journal->id)->min('date_published');
    }

    /** @return Builder<IssueMetric> */
    public function ranking(Period $period, bool $leastFirst = false): Builder
    {
        return $this->metrics($period)
            ->select('issue_id')
            ->selectRaw('sum(metric) as total')
            ->selectRaw('sum(case when issue_galley_id is null then metric else 0 end) as contents_views')
            ->selectRaw('sum(case when issue_galley_id is null then 0 else metric end) as galley_views')
            ->groupBy('issue_id')
            ->orderBy('total', $leastFirst ? 'asc' : 'desc')->orderBy('issue_id')
            ->with('issue.context');
    }

    /** @return array<string, int> views by day */
    public function byDay(Period $period, bool $ofGalleys): array
    {
        return $this->metrics($period)->toBase()
            ->whereNull('issue_galley_id', not: $ofGalleys)
            ->groupBy('date')->selectRaw('date, sum(metric) as views')->pluck('views', 'date')
            ->mapWithKeys(fn (int|string $views, string $date) => [substr($date, 0, 10) => (int) $views])->all();
    }

    /** @return Builder<IssueMetric> */
    private function metrics(Period $period): Builder
    {
        return IssueMetric::query()
            ->where('context_id', $this->journal->id)
            ->during($period->from, $period->to)
            ->whereIn('issue_id', Issue::query()->published()
                ->where('journal_id', $this->journal->id)
                ->when($this->issueIds, fn (Builder $query) => $query->whereKey($this->issueIds))
                ->when(filled($this->search), fn (Builder $query) => IssueList::search($query, $this->search))
                ->toBase()->select('issues.issue_id'));
    }
}
