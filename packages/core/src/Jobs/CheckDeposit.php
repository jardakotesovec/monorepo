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
use Pkp\Core\Extensions\Contracts\ChecksDeposits;
use Pkp\Core\Models\Context;
use Pkp\Core\Support\CurrentContext;
use Throwable;

/** Ask the registration agency what became of a deposit that it had not finished. */
final class CheckDeposit implements ShouldQueue
{
    use Queueable;

    /** Minutes to wait before each time. */
    private const array WAIT = [5, 30, 120, 720, 1440, 2880];

    /** @param list<int> $doiIds */
    public function __construct(
        public readonly int $contextId,
        public readonly int|string $subjectType,
        public readonly int $subjectId,
        public readonly array $doiIds,
        public readonly string $reference,
        public readonly int $turn = 0,
    ) {}

    /** @param list<int> $doiIds */
    public static function later(int $contextId, int|string $subjectType, int $subjectId, array $doiIds, string $reference, int $turn = 0): void
    {
        self::dispatch($contextId, $subjectType, $subjectId, $doiIds, $reference, $turn)
            ->delay(now()->addMinutes(self::WAIT[$turn]))
            ->afterCommit();
    }

    public function handle(CurrentContext $current, RegistrationAgencies $agencies, DepositLog $log): void
    {
        $deposit = DoiDeposit::underWay($this->contextId, $this->subjectType, $this->subjectId, $this->doiIds);

        // Another deposit went out in the meantime. It is asked for on its own.
        if ($deposit === null || $deposit->dois->contains(fn ($doi) => $doi->registration_reference !== $this->reference)) {
            return;
        }

        try {
            $receipt = $current->run($deposit->context, function () use ($agencies, $deposit) {
                $agency = $agencies->ofOrFail($deposit->context);

                return $agency instanceof ChecksDeposits ? $agency->check($deposit, $this->reference) : null;
            });
        } catch (DepositRefused $refusal) {
            $log->failed($this->doiIds, $deposit->context, $refusal);

            return;
        } catch (ConnectionException|RequestException $exception) {
            if (! $this->goOn()) {
                $log->failed($this->doiIds, $deposit->context, $exception);
            }

            return;
        }

        if ($receipt?->isRegistered) {
            $log->answered($this->doiIds, $receipt);
        } elseif (! $this->goOn()) {
            $log->failed($this->doiIds, $deposit->context, new DepositRefused(__('doi.error.noAnswer', ['reference' => $this->reference])));
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(DepositLog::class)->failed($this->doiIds, Context::find($this->contextId), $exception);
    }

    private function goOn(): bool
    {
        $isLast = $this->turn + 1 >= count(self::WAIT);

        if (! $isLast) {
            self::later($this->contextId, $this->subjectType, $this->subjectId, $this->doiIds, $this->reference, $this->turn + 1);
        }

        return ! $isLast;
    }
}
