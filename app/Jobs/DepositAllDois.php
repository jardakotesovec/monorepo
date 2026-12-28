<?php

namespace App\Jobs;

use App\Actions\Dois\DepositDois;
use App\Dois\DoiInventory;
use App\Dois\DoiSettings;
use App\Exceptions\StateConflict;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use App\Queries\DoiList;
use App\Support\CurrentJournal;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Queue a deposit for everything in a journal that its registration agency has to be told about. */
final class DepositAllDois implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $journalId) {}

    public function uniqueId(): string
    {
        return (string) $this->journalId;
    }

    public function handle(CurrentJournal $current, DepositDois $deposit): void
    {
        $journal = Journal::find($this->journalId);

        if ($journal === null) {
            return;
        }

        $current->run($journal, function () use ($journal, $deposit) {
            $list = new DoiList(new DoiSettings($journal));
            $queue = function (Submission|Issue $subject) use ($journal, $deposit) {
                try {
                    $deposit->handle($journal, $subject);
                } catch (StateConflict) {
                    // Changed by somebody in the meantime, or of a type the agency does not take.
                }
            };

            $list->submissionsToDeposit()->with(DoiInventory::RELATIONS)->chunkById(100, fn ($submissions) => $submissions->each($queue));
            $list->issuesToDeposit()->with('doi')->chunkById(100, fn ($issues) => $issues->each($queue));
        });
    }
}
