<?php

namespace App\Dois;

use App\Enums\DoiStatus;
use App\Models\Doi;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Support\Collection;

/** A submission or an issue together with its DOIs, as it goes to a registration agency. */
final readonly class DoiDeposit
{
    /** @param Collection<int, Doi> $dois those that are to be registered */
    public function __construct(public Journal $journal, public Submission|Issue $subject, public Collection $dois) {}

    /**
     * One that is under way, as it is now. Null if there is nothing left of it:
     * something was deleted, or somebody has changed the DOIs since.
     *
     * @param  list<int>  $doiIds
     */
    public static function underWay(int $journalId, int|string $subjectType, int $subjectId, array $doiIds): ?self
    {
        $journal = Journal::find($journalId);
        $subject = $subjectType === new Issue()->getMorphClass() ? Issue::find($subjectId) : Submission::find($subjectId);
        $dois = Doi::query()->whereKey($doiIds)->where('status', DoiStatus::Submitted)->get()->toBase();

        return $journal === null || $subject === null || $dois->isEmpty() ? null : new self($journal, $subject, $dois);
    }
}
