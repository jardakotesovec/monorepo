<?php

namespace App\Queries;

use App\Identifiers\KindsOfJournals;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Enums\DoiFilter;
use Pkp\Core\Support\SearchPhrase;

/** Issues that have a DOI or can get one. For articles there is the DoiList of the core. */
final readonly class IssueDois
{
    /** @param list<int> $issueIds only these; all if empty */
    public function __construct(private DoiSettings $settings, private ?DoiFilter $filter, private array $issueIds, private ?string $search) {}

    /** @return LengthAwarePaginator<int, Issue> */
    public function paginate(int $perPage): LengthAwarePaginator
    {
        $pattern = SearchPhrase::containing(trim((string) $this->search));
        $status = $this->filter?->status();

        return Issue::query()
            ->where('journal_id', $this->settings->context->id)
            ->when($this->filter === DoiFilter::NotAccepted, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when(! $this->settings->has(KindsOfJournals::ISSUE), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($this->issueIds, fn (Builder $query) => $query->whereKey($this->issueIds))
            ->when($this->filter === DoiFilter::NeedsDoi, fn (Builder $query) => $query->whereNull('doi_id'))
            ->when($this->filter === DoiFilter::HasDoi, fn (Builder $query) => $query->whereNotNull('doi_id'))
            ->when($this->filter === DoiFilter::Published, fn (Builder $query) => $query->published())
            ->when($this->filter === DoiFilter::Unpublished, fn (Builder $query) => $query->where('published', false))
            ->when($this->filter === DoiFilter::Unregistered, fn (Builder $query) => $query->published())
            ->when($status, fn (Builder $query) => $query->whereRelation('doi', 'status', $status))
            ->when(filled($this->search), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereHas('settingRows', fn (Builder $rows) => $rows->where('setting_name', 'title')->whereLike('setting_value', $pattern))
                ->orWhereHas('doi', fn (Builder $doi) => $doi->whereLike('doi', $pattern))
                ->orWhereLike('number', $pattern)
                ->when(ctype_digit((string) $this->search) && strlen($this->search) < 6, fn (Builder $query) => $query
                    ->orWhere('volume', (int) $this->search)->orWhere('year', (int) $this->search))))
            ->with('doi')
            ->orderByDesc('date_published')
            ->orderByDesc('issue_id')
            ->paginate($perPage);
    }
}
