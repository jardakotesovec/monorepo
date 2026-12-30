<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Pkp\Core\Dois\DepositLog;
use Pkp\Core\Dois\DepositRefused;
use Pkp\Core\Dois\DoiDeposit;
use Pkp\Core\Dois\RegistrationAgencies;
use Pkp\Core\Models\Context;
use Pkp\Core\Support\CurrentContext;
use Throwable;

/** Send one submission, or something that belongs to none, to the registration agency and note the answer. */
final class DepositDoi implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    /** @param list<int> $doiIds */
    public function __construct(
        public readonly int $contextId,
        public readonly int|string $subjectType,
        public readonly int $subjectId,
        public readonly array $doiIds,
    ) {}

    public function handle(CurrentContext $current, RegistrationAgencies $agencies, DepositLog $log): void
    {
        $deposit = DoiDeposit::underWay($this->contextId, $this->subjectType, $this->subjectId, $this->doiIds);

        if ($deposit === null) {
            return;
        }

        try {
            $receipt = $current->run($deposit->context, fn () => $agencies->ofOrFail($deposit->context)->deposit($deposit));
        } catch (DepositRefused $refusal) {
            // It is nothing for the list of failed jobs: who can correct it reads it with the DOI.
            $log->failed($this->doiIds, $deposit->context, $refusal);

            return;
        } catch (ConnectionException|RequestException $exception) {
            if ($this->attempts() < $this->tries) {
                throw $exception;
            }

            // Neither is a service that stays away: a deposit is sent again from the list of DOIs.
            $log->failed($this->doiIds, $deposit->context, $exception);

            return;
        }

        $log->answered($this->doiIds, $receipt);

        if (! $receipt->isRegistered && $receipt->reference !== null) {
            CheckDeposit::later($this->contextId, $this->subjectType, $this->subjectId, $this->doiIds, $receipt->reference);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(DepositLog::class)->failed($this->doiIds, Context::find($this->contextId), $exception);
    }
}
