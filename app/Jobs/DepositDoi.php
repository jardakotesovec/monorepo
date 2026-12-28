<?php

namespace App\Jobs;

use App\Dois\DepositLog;
use App\Dois\DepositRefused;
use App\Dois\DoiDeposit;
use App\Dois\RegistrationAgencies;
use App\Models\Journal;
use App\Support\CurrentJournal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Throwable;

/** Send one submission or issue to the registration agency and note the answer. */
final class DepositDoi implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    /** @param list<int> $doiIds */
    public function __construct(
        public readonly int $journalId,
        public readonly int|string $subjectType,
        public readonly int $subjectId,
        public readonly array $doiIds,
    ) {}

    public function handle(CurrentJournal $current, RegistrationAgencies $agencies, DepositLog $log): void
    {
        $deposit = DoiDeposit::underWay($this->journalId, $this->subjectType, $this->subjectId, $this->doiIds);

        if ($deposit === null) {
            return;
        }

        try {
            $receipt = $current->run($deposit->journal, fn () => $agencies->ofOrFail($deposit->journal)->deposit($deposit));
        } catch (DepositRefused $refusal) {
            // It is nothing for the list of failed jobs: who can correct it reads it with the DOI.
            $log->failed($this->doiIds, $deposit->journal, $refusal);

            return;
        } catch (ConnectionException|RequestException $exception) {
            if ($this->attempts() < $this->tries) {
                throw $exception;
            }

            // Neither is a service that stays away: a deposit is sent again from the list of DOIs.
            $log->failed($this->doiIds, $deposit->journal, $exception);

            return;
        }

        $log->answered($this->doiIds, $receipt);

        if (! $receipt->isRegistered && $receipt->reference !== null) {
            CheckDeposit::later($this->journalId, $this->subjectType, $this->subjectId, $this->doiIds, $receipt->reference);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(DepositLog::class)->failed($this->doiIds, Journal::find($this->journalId), $exception);
    }
}
