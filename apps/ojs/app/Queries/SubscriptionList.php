<?php

namespace App\Queries;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Support\SearchPhrase;

/** Subscriptions of a journal, those that end last first. */
final readonly class SubscriptionList
{
    private const array NAMES = ['givenName', 'familyName', 'preferredPublicName', 'affiliation'];

    /**
     * @param  bool|null  $institutional  of institutions, or of readers; null for both
     * @param  list<int>  $typeIds
     * @param  string|null  $search  every word has to occur in the names, addresses, networks, numbers or notes
     */
    public function __construct(
        private Journal $journal,
        private ?bool $institutional = null,
        private array $typeIds = [],
        private ?SubscriptionStatus $status = null,
        private ?string $search = null,
    ) {}

    /** @return Builder<Subscription> */
    public function query(): Builder
    {
        $query = Subscription::query()
            ->where('journal_id', $this->journal->id)
            ->when($this->institutional === true, fn (Builder $query) => $query->institutional())
            ->when($this->institutional === false, fn (Builder $query) => $query->individual())
            ->when($this->typeIds, fn (Builder $query) => $query->whereIn('type_id', $this->typeIds))
            ->when($this->status, fn (Builder $query) => $query->where('status', $this->status))
            ->with(['type', 'user', 'institutionalSubscription.institution.ipRanges']);

        foreach (SearchPhrase::words($this->search) as $word) {
            $query->where(fn (Builder $query) => $this->addWord($query, SearchPhrase::containing($word)));
        }

        // Those without an end come first in both databases.
        return $query->orderByRaw('case when date_end is null then 0 else 1 end')->orderByDesc('date_end')->orderByDesc('subscription_id');
    }

    /** @param Builder<Subscription> $query */
    private function addWord(Builder $query, string $pattern): void
    {
        $query
            ->whereLike('membership', $pattern)
            ->orWhereLike('reference_number', $pattern)
            ->orWhereLike('notes', $pattern)
            ->orWhereHas('user', fn (Builder $users) => $users->where(fn (Builder $query) => $query
                ->whereLike('username', $pattern)
                ->orWhereLike('email', $pattern)
                ->orWhereHas('settingRows', fn (Builder $rows) => $rows->whereIn('setting_name', self::NAMES)->whereLike('setting_value', $pattern))))
            ->orWhereHas('institutionalSubscription', fn (Builder $institutional) => $institutional->where(fn (Builder $query) => $query
                ->whereLike('domain', $pattern)
                ->orWhereLike('mailing_address', $pattern)
                ->orWhereHas('institution.ipRanges', fn (Builder $ranges) => $ranges->whereLike('ip_string', $pattern))
                ->orWhereHas('institution.settingRows', fn (Builder $rows) => $rows->where('setting_name', 'name')->whereLike('setting_value', $pattern))));
    }
}
