<?php

namespace App\Jobs;

use App\Dois\DepositLog;
use App\Dois\DepositRefused;
use App\Dois\DoiDeposit;
use App\Dois\RegistrationAgencies;
use App\Extensions\Contracts\ChecksDeposits;
use App\Models\Journal;
use App\Support\CurrentJournal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Throwable;

/** Ask the registration agency what became of a deposit that it had not finished. */
final class CheckDeposit implements ShouldQueue
{
    use Queueable;

    /** Minutes to wait before each time. */
    private const array WAIT = [5, 30, 120, 720, 1440, 2880];

    /** @param list<int> $doiIds */
    public function __construct(
        public readonly int $journalId,
        public readonly int|string $subjectType,
        public readonly int $subjectId,
        public readonly array $doiIds,
        public readonly string $reference,
        public readonly int $turn = 0,
    ) {}

    /** @param list<int> $doiIds */
    public static function later(int $journalId, int|string $subjectType, int $subjectId, array $doiIds, string $reference, int $turn = 0): void
    {
        self::dispatch($journalId, $subjectType, $subjectId, $doiIds, $reference, $turn)
            ->delay(now()->addMinutes(self::WAIT[$turn]))
            ->afterCommit();
    }

    public function handle(CurrentJournal $current, RegistrationAgencies $agencies, DepositLog $log): void
    {
        $deposit = DoiDeposit::underWay($this->journalId, $this->subjectType, $this->subjectId, $this->doiIds);

        // Another deposit went out in the meantime. It is asked for on its own.
        if ($deposit === null || $deposit->dois->contains(fn ($doi) => $doi->registration_reference !== $this->reference)) {
            return;
        }

        try {
            $receipt = $current->run($deposit->journal, function () use ($agencies, $deposit) {
                $agency = $agencies->ofOrFail($deposit->journal);

                return $agency instanceof ChecksDeposits ? $agency->check($deposit, $this->reference) : null;
            });
        } catch (DepositRefused $refusal) {
            $log->failed($this->doiIds, $deposit->journal, $refusal);

            return;
        } catch (ConnectionException|RequestException $exception) {
            if (! $this->goOn()) {
                $log->failed($this->doiIds, $deposit->journal, $exception);
            }

            return;
        }

        if ($receipt?->isRegistered) {
            $log->answered($this->doiIds, $receipt);
        } elseif (! $this->goOn()) {
            $log->failed($this->doiIds, $deposit->journal, new DepositRefused(__('doi.error.noAnswer', ['reference' => $this->reference])));
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(DepositLog::class)->failed($this->doiIds, Journal::find($this->journalId), $exception);
    }

    private function goOn(): bool
    {
        $isLast = $this->turn + 1 >= count(self::WAIT);

        if (! $isLast) {
            self::later($this->journalId, $this->subjectType, $this->subjectId, $this->doiIds, $this->reference, $this->turn + 1);
        }

        return ! $isLast;
    }
}
