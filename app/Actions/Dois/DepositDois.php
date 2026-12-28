<?php

namespace App\Actions\Dois;

use App\Dois\DoiDeposit;
use App\Dois\DoiInventory;
use App\Dois\DoiSettings;
use App\Dois\RegistrationAgencies;
use App\Enums\DoiStatus;
use App\Exceptions\StateConflict;
use App\Jobs\DepositDoi;
use App\Models\Doi;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Support\Facades\DB;

/** Send the DOIs of a submission or issue to the registration agency, in the queue. */
final readonly class DepositDois
{
    public function __construct(private RegistrationAgencies $agencies) {}

    /** @param bool $again also what the agency has already */
    public function handle(Journal $journal, Submission|Issue $subject, bool $again = false): void
    {
        if (config('ojs.sandbox')) {
            throw new StateConflict('sandbox', __('common.sandbox'));
        }

        $agency = $this->agencies->ofOrFail($journal);
        $dois = $this->prepare($journal, $subject, $again)->dois;

        DB::transaction(function () use ($journal, $subject, $dois, $agency) {
            $dois->each(fn (Doi $doi) => $doi->forceFill([
                'status' => DoiStatus::Submitted, 'registration_agency' => $agency->name(),
                'registration_message' => null, 'registration_reference' => null,
            ])->save());

            DepositDoi::dispatch($journal->id, $subject->getMorphClass(), $subject->id, $dois->pluck('doi_id')->all())->afterCommit();
        });
    }

    /** @throws StateConflict if there is nothing to deposit */
    public function prepare(Journal $journal, Submission|Issue $subject, bool $again = false): DoiDeposit
    {
        $inventory = new DoiInventory(new DoiSettings($journal)->ensureEnabled());
        $types = $this->agencies->ofOrFail($journal)->types();
        $dois = $inventory->published($subject, $types);

        if ($dois->isEmpty()) {
            throw new StateConflict('nothing_to_deposit', __('doi.error.nothingToDeposit'));
        }

        $open = $dois->filter(fn (Doi $doi) => $again || in_array($doi->status, DoiStatus::depositable(), true))->values();

        return $open->isEmpty()
            ? throw new StateConflict('already_deposited', __('doi.error.alreadyDeposited'))
            : new DoiDeposit($journal, $subject, $open);
    }
}
