<?php

namespace Pkp\Core\Actions\Dois;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Dois\DoiDeposit;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Dois\RegistrationAgencies;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Jobs\DepositDoi;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;

/** Send the DOIs of a submission, or of something that belongs to none, to the registration agency, in the queue. */
final readonly class DepositDois
{
    public function __construct(private RegistrationAgencies $agencies) {}

    /** @param bool $again also what the agency has already */
    public function handle(Context $context, Model $subject, bool $again = false): void
    {
        if (config('pkp.sandbox')) {
            throw new StateConflict('sandbox', __('common.sandbox'));
        }

        $agency = $this->agencies->ofOrFail($context);
        $dois = $this->prepare($context, $subject, $again)->dois;

        DB::transaction(function () use ($context, $subject, $dois, $agency) {
            $dois->each(fn (Doi $doi) => $doi->forceFill([
                'status' => DoiStatus::Submitted, 'registration_agency' => $agency->name(),
                'registration_message' => null, 'registration_reference' => null,
            ])->save());

            DepositDoi::dispatch($context->id, $subject->getMorphClass(), $subject->getKey(), $dois->pluck('doi_id')->all())->afterCommit();
        });
    }

    /** @throws StateConflict if there is nothing to deposit */
    public function prepare(Context $context, Model $subject, bool $again = false): DoiDeposit
    {
        $inventory = new DoiInventory(new DoiSettings($context)->ensureEnabled());
        $types = $this->agencies->ofOrFail($context)->types();
        $dois = $inventory->published($subject, $types);

        if ($dois->isEmpty()) {
            throw new StateConflict('nothing_to_deposit', __('doi.error.nothingToDeposit'));
        }

        $open = $dois->filter(fn (Doi $doi) => $again || in_array($doi->status, DoiStatus::depositable(), true))->values();

        return $open->isEmpty()
            ? throw new StateConflict('already_deposited', __('doi.error.alreadyDeposited'))
            : new DoiDeposit($context, $subject, $open);
    }
}
